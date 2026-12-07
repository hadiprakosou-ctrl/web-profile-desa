<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewContentRequest;
use App\Http\Requests\Admin\SaveHistoryMilestoneRequest;
use App\Http\Requests\Admin\SaveVillageGreetingRequest;
use App\Http\Requests\Admin\SaveVillageVisionRequest;
use App\Http\Requests\Admin\UpdateVillageHistoryRequest;
use App\Http\Requests\Admin\UpdateVillageProfileRequest;
use App\Models\AdminUser;
use App\Models\HistoryMilestone;
use App\Models\SiteSetting;
use App\Models\VillageGreeting;
use App\Models\VillageHistory;
use App\Models\VillageMission;
use App\Models\VillageOfficial;
use App\Models\VillageProfile;
use App\Models\VillageVision;
use App\Services\AuditLogService;
use App\Services\ContentWorkflowService;
use App\Services\HtmlSanitizerService;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProfileManagementController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly HtmlSanitizerService $sanitizer,
        private readonly MediaStorageService $mediaStorage,
        private readonly ContentWorkflowService $workflow,
    ) {}

    public function editProfile(): View
    {
        $profile = VillageProfile::query()->with(['logoMedia', 'heroMedia'])->firstOrFail();
        $contactFormEnabled = SiteSetting::isEnabled('module_contact_form_enabled', false)
            && (bool) config('services.turnstile.configured');

        return view('admin.profil.edit', compact('profile', 'contactFormEnabled'));
    }

    public function updateProfile(UpdateVillageProfileRequest $request): RedirectResponse
    {
        $profile = VillageProfile::query()->firstOrFail();
        $oldValues = $profile->only([
            'village_name', 'official_name', 'subdistrict_name', 'regency_name',
            'province_name', 'address', 'phone', 'email', 'whatsapp',
            'latitude', 'longitude', 'area_km2',
        ]);

        $data = $request->safe()->only([
            'village_name', 'official_name', 'subdistrict_name', 'regency_name',
            'province_name', 'address', 'postal_code', 'phone', 'email',
            'whatsapp', 'latitude', 'longitude', 'area_km2',
        ]);

        $hoursLines = preg_split('/\r\n|\r|\n/', (string) $request->input('operational_hours_text', '')) ?: [];
        $operationalHours = collect($hoursLines)
            ->map(fn (string $line): string => trim($line))
            ->filter()
            ->values()
            ->all();

        $data['operational_hours_json'] = $operationalHours !== [] ? $operationalHours : null;
        $data['social_links_json'] = array_filter([
            'instagram' => $request->input('social_instagram'),
            'facebook' => $request->input('social_facebook'),
            'youtube' => $request->input('social_youtube'),
        ]) ?: null;
        $data['updated_by'] = Auth::guard('admin')->id();

        DB::transaction(function () use ($request, $profile, $data): void {
            $adminId = Auth::guard('admin')->id();

            if ($request->hasFile('logo')) {
                $logoAsset = $this->mediaStorage->uploadPublicImage(
                    file: $request->file('logo'),
                    altText: 'Logo '.$data['official_name'],
                    uploadedBy: $adminId,
                );
                $data['logo_media_id'] = $logoAsset->id;
            }

            if ($request->hasFile('hero_image')) {
                $heroAsset = $this->mediaStorage->uploadPublicImage(
                    file: $request->file('hero_image'),
                    altText: 'Pemandangan '.$data['village_name'],
                    caption: $request->input('hero_caption'),
                    uploadedBy: $adminId,
                );
                $data['hero_media_id'] = $heroAsset->id;
            } elseif ($profile->heroMedia && $request->filled('hero_caption')) {
                $profile->heroMedia->update([
                    'caption' => mb_substr(trim((string) $request->input('hero_caption')), 0, 255),
                ]);
            }

            $profile->update($data);

            SiteSetting::query()->updateOrCreate(
                ['setting_key' => 'module_contact_form_enabled'],
                [
                    'setting_value' => $request->boolean('module_contact_form_enabled') ? '1' : '0',
                    'value_type' => 'boolean',
                    'is_public' => true,
                    'updated_by' => $adminId,
                ]
            );
        });

        $this->audit->record(
            action: 'update',
            entityType: 'village_profile',
            entityId: $profile->id,
            summary: 'Memperbarui identitas & profil Pemerintah Desa',
            oldValues: $oldValues,
            newValues: $profile->fresh()->only(array_keys($oldValues)),
        );

        return redirect()
            ->route('admin.profil.edit')
            ->with('success', 'Profil Pemerintah Desa berhasil diperbarui.');
    }

    public function greetingsIndex(): View
    {
        $greetings = VillageGreeting::query()
            ->with(['official.position', 'creator', 'reviewer', 'photoMedia'])
            ->latest('updated_at')
            ->paginate(10);

        return view('admin.sambutan.index', compact('greetings'));
    }

    public function createGreeting(): View
    {
        $greeting = new VillageGreeting(['status' => ContentStatus::Draft]);
        $officials = VillageOfficial::query()->with('position')->where('is_active', true)->orderBy('display_order')->get();

        return view('admin.sambutan.form', compact('greeting', 'officials'));
    }

    public function storeGreeting(SaveVillageGreetingRequest $request): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $targetStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'greetings.publish'
        );

        $greeting = DB::transaction(function () use ($request, $actor, $targetStatus): VillageGreeting {
            $photoId = null;
            if ($request->hasFile('photo')) {
                $photoId = $this->mediaStorage->uploadPublicImage(
                    file: $request->file('photo'),
                    altText: $request->input('photo_alt') ?: 'Foto '.$request->validated('speaker_name'),
                    uploadedBy: $actor->id,
                )->id;
            }

            return VillageGreeting::query()->create([
                'village_official_id' => $request->validated('village_official_id'),
                'speaker_name' => $request->validated('speaker_name'),
                'speaker_title' => $request->validated('speaker_title'),
                'term_label' => $request->validated('term_label'),
                'headline' => $request->validated('headline'),
                'excerpt' => $request->validated('excerpt'),
                'body' => $this->sanitizer->clean($request->validated('body')),
                'photo_media_id' => $photoId,
                'status' => $targetStatus->value,
                'published_at' => $targetStatus === ContentStatus::Published ? now() : null,
                'created_by' => $actor->id,
                'reviewed_by' => $targetStatus === ContentStatus::Published ? $actor->id : null,
                'reviewed_at' => $targetStatus === ContentStatus::Published ? now() : null,
            ]);
        });

        $this->audit->record(
            action: 'create',
            entityType: 'village_greetings',
            entityId: $greeting->id,
            summary: "Membuat sambutan: {$greeting->headline} ({$targetStatus->label()})",
            newValues: ['status' => $greeting->status->value, 'headline' => $greeting->headline],
        );

        return redirect()
            ->route('admin.sambutan.index')
            ->with('success', 'Sambutan Kepala Desa berhasil disimpan.');
    }

    public function editGreeting(VillageGreeting $greeting): View
    {
        $officials = VillageOfficial::query()->with('position')->where('is_active', true)->orderBy('display_order')->get();

        return view('admin.sambutan.form', compact('greeting', 'officials'));
    }

    public function updateGreeting(SaveVillageGreetingRequest $request, VillageGreeting $greeting): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $oldStatus = $greeting->status->value;
        $targetStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'greetings.publish'
        );

        DB::transaction(function () use ($request, $greeting, $actor, $targetStatus): void {
            $data = [
                'village_official_id' => $request->validated('village_official_id'),
                'speaker_name' => $request->validated('speaker_name'),
                'speaker_title' => $request->validated('speaker_title'),
                'term_label' => $request->validated('term_label'),
                'headline' => $request->validated('headline'),
                'excerpt' => $request->validated('excerpt'),
                'body' => $this->sanitizer->clean($request->validated('body')),
                'status' => $targetStatus->value,
                'rejection_note' => $targetStatus === ContentStatus::Rejected ? $greeting->rejection_note : null,
            ];

            if ($targetStatus === ContentStatus::Published) {
                $data['published_at'] = $greeting->published_at ?? now();
                $data['reviewed_by'] = $actor->id;
                $data['reviewed_at'] = now();
            }

            if ($request->hasFile('photo')) {
                $data['photo_media_id'] = $this->mediaStorage->uploadPublicImage(
                    file: $request->file('photo'),
                    altText: $request->input('photo_alt') ?: 'Foto '.$request->validated('speaker_name'),
                    uploadedBy: $actor->id,
                )->id;
            }

            $greeting->update($data);
        });

        $this->audit->record(
            action: 'update',
            entityType: 'village_greetings',
            entityId: $greeting->id,
            summary: "Memperbarui sambutan: {$greeting->headline}",
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $targetStatus->value],
        );

        return redirect()
            ->route('admin.sambutan.index')
            ->with('success', 'Sambutan Kepala Desa berhasil diperbarui.');
    }

    public function reviewGreeting(ReviewContentRequest $request, VillageGreeting $greeting): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $oldStatus = $greeting->status->value;
        $nextStatus = $this->workflow->resolveReviewAction(
            $request->validated('decision'),
            $actor,
            'greetings.manage',
            'greetings.publish'
        );

        $greeting->update([
            'status' => $nextStatus->value,
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
            'rejection_note' => $nextStatus === ContentStatus::Rejected ? $request->validated('rejection_note') : null,
            'published_at' => $nextStatus === ContentStatus::Published ? ($greeting->published_at ?? now()) : $greeting->published_at,
        ]);

        $this->audit->record(
            action: 'review',
            entityType: 'village_greetings',
            entityId: $greeting->id,
            summary: "Review sambutan ({$nextStatus->label()}): {$greeting->headline}",
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $nextStatus->value, 'rejection_note' => $greeting->rejection_note],
        );

        return redirect()
            ->route('admin.sambutan.index')
            ->with('success', 'Status sambutan berhasil diperbarui.');
    }

    public function editHistory(): View
    {
        $history = VillageHistory::query()->with(['coverMedia', 'milestones'])->first()
            ?? new VillageHistory(['title' => 'Sejarah Desa Satria Mekar', 'status' => ContentStatus::Draft]);

        return view('admin.sejarah.edit', compact('history'));
    }

    public function updateHistory(UpdateVillageHistoryRequest $request): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $history = VillageHistory::query()->first();

        $coverId = $history?->cover_media_id;
        if ($request->hasFile('cover_image')) {
            $coverId = $this->mediaStorage->uploadPublicImage(
                file: $request->file('cover_image'),
                altText: $request->validated('title'),
                caption: $request->input('cover_caption'),
                uploadedBy: $actor->id,
            )->id;
        }

        $payload = [
            'title' => $request->validated('title'),
            'content' => $this->sanitizer->clean($request->validated('content')),
            'source_note' => $request->validated('source_note'),
            'status' => $request->validated('status'),
            'cover_media_id' => $coverId,
            'updated_by' => $actor->id,
        ];

        $history = $history
            ? tap($history)->update($payload)
            : VillageHistory::query()->create($payload);

        $this->audit->record(
            action: 'update',
            entityType: 'village_history',
            entityId: $history->id,
            summary: "Memperbarui narasi sejarah desa ({$history->status->label()})",
        );

        return redirect()
            ->route('admin.sejarah.edit')
            ->with('success', 'Narasi sejarah desa berhasil disimpan.');
    }

    public function storeMilestone(SaveHistoryMilestoneRequest $request): RedirectResponse
    {
        $history = VillageHistory::query()->first();
        if (! $history) {
            return redirect()
                ->route('admin.sejarah.edit')
                ->withErrors(['history' => 'Simpan narasi utama sejarah desa terlebih dahulu sebelum menambahkan tonggak sejarah.']);
        }

        $milestone = $history->milestones()->create($request->validated());

        $this->audit->record(
            action: 'create',
            entityType: 'history_milestones',
            entityId: $milestone->id,
            summary: "Menambahkan tonggak sejarah: {$milestone->year_label} ({$milestone->event_title})",
        );

        return redirect()
            ->route('admin.sejarah.edit')
            ->with('success', 'Tonggak sejarah berhasil ditambahkan.');
    }

    public function destroyMilestone(HistoryMilestone $milestone): RedirectResponse
    {
        $label = "{$milestone->year_label} ({$milestone->event_title})";
        $id = $milestone->id;
        $milestone->delete();

        $this->audit->record(
            action: 'delete',
            entityType: 'history_milestones',
            entityId: $id,
            summary: "Menghapus tonggak sejarah: {$label}",
        );

        return redirect()
            ->route('admin.sejarah.edit')
            ->with('success', 'Tonggak sejarah berhasil dihapus.');
    }

    public function visionsIndex(): View
    {
        $visions = VillageVision::query()
            ->with('missions')
            ->orderByDesc('is_current')
            ->latest('period_end')
            ->get();

        return view('admin.visi-misi.index', compact('visions'));
    }

    public function storeVision(SaveVillageVisionRequest $request): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $isCurrent = $request->boolean('is_current');

        $vision = DB::transaction(function () use ($request, $actor, $isCurrent): VillageVision {
            if ($isCurrent) {
                VillageVision::query()->where('is_current', true)->update(['is_current' => false]);
            }

            $vision = VillageVision::query()->create([
                'vision_text' => strip_tags(trim($request->validated('vision_text'))),
                'period_start' => $request->validated('period_start'),
                'period_end' => $request->validated('period_end'),
                'source_note' => $request->validated('source_note'),
                'is_current' => $isCurrent,
                'status' => $request->validated('status'),
                'created_by' => $actor->id,
            ]);

            $missions = collect($request->input('missions', []))
                ->map(fn ($item) => trim(strip_tags((string) $item)))
                ->filter()
                ->values();

            foreach ($missions as $index => $text) {
                $vision->missions()->create([
                    'mission_text' => $text,
                    'sort_order' => $index + 1,
                    'status' => $request->validated('status'),
                ]);
            }

            return $vision;
        });

        $this->audit->record(
            action: 'create',
            entityType: 'village_visions',
            entityId: $vision->id,
            summary: "Menambahkan Visi & Misi periode {$vision->period_start}-{$vision->period_end}",
        );

        return redirect()
            ->route('admin.visi-misi.index')
            ->with('success', 'Visi & Misi desa berhasil disimpan.');
    }

    public function updateVision(SaveVillageVisionRequest $request, VillageVision $vision): RedirectResponse
    {
        $isCurrent = $request->boolean('is_current');

        DB::transaction(function () use ($request, $vision, $isCurrent): void {
            if ($isCurrent) {
                VillageVision::query()->where('id', '!=', $vision->id)->where('is_current', true)->update(['is_current' => false]);
            }

            $vision->update([
                'vision_text' => strip_tags(trim($request->validated('vision_text'))),
                'period_start' => $request->validated('period_start'),
                'period_end' => $request->validated('period_end'),
                'source_note' => $request->validated('source_note'),
                'is_current' => $isCurrent,
                'status' => $request->validated('status'),
            ]);

            $vision->missions()->delete();

            $missions = collect($request->input('missions', []))
                ->map(fn ($item) => trim(strip_tags((string) $item)))
                ->filter()
                ->values();

            foreach ($missions as $index => $text) {
                VillageMission::query()->create([
                    'vision_id' => $vision->id,
                    'mission_text' => $text,
                    'sort_order' => $index + 1,
                    'status' => $request->validated('status'),
                ]);
            }
        });

        $this->audit->record(
            action: 'update',
            entityType: 'village_visions',
            entityId: $vision->id,
            summary: "Memperbarui Visi & Misi periode {$vision->period_start}-{$vision->period_end}",
        );

        return redirect()
            ->route('admin.visi-misi.index')
            ->with('success', 'Visi & Misi desa berhasil diperbarui.');
    }
}
