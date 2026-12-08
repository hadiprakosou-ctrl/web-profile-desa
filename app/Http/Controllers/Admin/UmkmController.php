<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewContentRequest;
use App\Http\Requests\Admin\SaveBusinessProductRequest;
use App\Http\Requests\Admin\SaveBusinessProfileRequest;
use App\Models\AdministrativeUnit;
use App\Models\AdminUser;
use App\Models\BusinessCategory;
use App\Models\BusinessProduct;
use App\Models\BusinessProfile;
use App\Services\AuditLogService;
use App\Services\ContentWorkflowService;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UmkmController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly MediaStorageService $mediaStorage,
        private readonly ContentWorkflowService $workflow,
    ) {}

    public function index(): View
    {
        $businesses = BusinessProfile::query()
            ->with(['category', 'administrativeUnit', 'coverMedia'])
            ->withCount('products')
            ->latest('updated_at')
            ->paginate(12);

        return view('admin.umkm.index', compact('businesses'));
    }

    public function create(): View
    {
        $business = new BusinessProfile(['status' => ContentStatus::Draft, 'is_active' => true]);
        $categories = BusinessCategory::query()->where('is_active', true)->orderBy('name')->get();
        $units = AdministrativeUnit::query()
            ->where('is_active', true)
            ->orderByRaw("CASE unit_type WHEN 'DUSUN' THEN 1 WHEN 'RW' THEN 2 ELSE 3 END")
            ->orderBy('sort_order')
            ->get();

        return view('admin.umkm.form', compact('business', 'categories', 'units'));
    }

    public function store(SaveBusinessProfileRequest $request): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $targetStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'umkm.publish'
        );

        $consent = $request->boolean('public_contact_consent');
        $slug = $request->filled('slug')
            ? $request->validated('slug')
            : BusinessProfile::generateUniqueSlug($request->validated('business_name'));

        $business = DB::transaction(function () use ($request, $actor, $targetStatus, $consent, $slug): BusinessProfile {
            $coverId = null;
            if ($request->hasFile('cover')) {
                $coverId = $this->mediaStorage->uploadPublicImage(
                    file: $request->file('cover'),
                    altText: $request->validated('business_name'),
                    uploadedBy: $actor->id,
                )->id;
            }

            return BusinessProfile::query()->create([
                'category_id' => $request->validated('category_id'),
                'business_code' => $request->validated('business_code'),
                'business_name' => $request->validated('business_name'),
                'slug' => $slug,
                'description' => $request->validated('description') ? strip_tags($request->validated('description')) : null,
                'owner_display_name' => $request->validated('owner_display_name'),
                'administrative_unit_id' => $request->validated('administrative_unit_id'),
                'public_phone' => $consent ? $request->validated('public_phone') : null,
                'public_contact_consent' => $consent,
                'consent_note' => $consent ? $request->validated('consent_note') : null,
                'cover_media_id' => $coverId,
                'is_featured' => $request->boolean('is_featured'),
                'is_active' => $request->boolean('is_active', true),
                'status' => $targetStatus->value,
                'published_at' => $targetStatus === ContentStatus::Published ? now() : null,
            ]);
        });

        $this->audit->record(
            action: 'create',
            entityType: 'business_profiles',
            entityId: $business->id,
            summary: "Menambahkan UMKM: {$business->business_name} ({$targetStatus->label()})",
        );

        return redirect()
            ->route('admin.umkm.edit', $business)
            ->with('success', 'Profil UMKM berhasil disimpan.');
    }

    public function edit(BusinessProfile $umkm): View
    {
        $umkm->load(['products.mediaAsset']);
        $categories = BusinessCategory::query()->where('is_active', true)->orderBy('name')->get();
        $units = AdministrativeUnit::query()
            ->where('is_active', true)
            ->orderByRaw("CASE unit_type WHEN 'DUSUN' THEN 1 WHEN 'RW' THEN 2 ELSE 3 END")
            ->orderBy('sort_order')
            ->get();

        return view('admin.umkm.form', [
            'business' => $umkm,
            'categories' => $categories,
            'units' => $units,
        ]);
    }

    public function update(SaveBusinessProfileRequest $request, BusinessProfile $umkm): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $targetStatus = $this->workflow->resolveTargetStatus(
            $request->validated('workflow_action'),
            $actor,
            'umkm.publish'
        );

        $consent = $request->boolean('public_contact_consent');
        $slug = $request->filled('slug')
            ? $request->validated('slug')
            : BusinessProfile::generateUniqueSlug($request->validated('business_name'), $umkm->id);

        DB::transaction(function () use ($request, $umkm, $actor, $targetStatus, $consent, $slug): void {
            $data = [
                'category_id' => $request->validated('category_id'),
                'business_code' => $request->validated('business_code'),
                'business_name' => $request->validated('business_name'),
                'slug' => $slug,
                'description' => $request->validated('description') ? strip_tags($request->validated('description')) : null,
                'owner_display_name' => $request->validated('owner_display_name'),
                'administrative_unit_id' => $request->validated('administrative_unit_id'),
                'public_phone' => $consent ? $request->validated('public_phone') : null,
                'public_contact_consent' => $consent,
                'consent_note' => $consent ? $request->validated('consent_note') : null,
                'is_featured' => $request->boolean('is_featured'),
                'is_active' => $request->boolean('is_active', true),
                'status' => $targetStatus->value,
                'published_at' => $targetStatus === ContentStatus::Published ? ($umkm->published_at ?? now()) : $umkm->published_at,
            ];

            if ($request->hasFile('cover')) {
                $data['cover_media_id'] = $this->mediaStorage->uploadPublicImage(
                    file: $request->file('cover'),
                    altText: $request->validated('business_name'),
                    uploadedBy: $actor->id,
                )->id;
            }

            $umkm->update($data);
        });

        $this->audit->record(
            action: 'update',
            entityType: 'business_profiles',
            entityId: $umkm->id,
            summary: "Memperbarui profil UMKM: {$umkm->business_name}",
        );

        return redirect()
            ->route('admin.umkm.edit', $umkm)
            ->with('success', 'Profil UMKM berhasil diperbarui.');
    }

    public function review(ReviewContentRequest $request, BusinessProfile $umkm): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        $nextStatus = $this->workflow->resolveReviewAction(
            $request->validated('decision'),
            $actor,
            'umkm.manage',
            'umkm.publish'
        );

        $umkm->update([
            'status' => $nextStatus->value,
            'published_at' => $nextStatus === ContentStatus::Published ? ($umkm->published_at ?? now()) : $umkm->published_at,
        ]);

        $this->audit->record(
            action: 'review',
            entityType: 'business_profiles',
            entityId: $umkm->id,
            summary: "Status UMKM {$umkm->business_name} diubah menjadi {$nextStatus->label()}",
        );

        return redirect()
            ->route('admin.umkm.index')
            ->with('success', "Status UMKM diperbarui menjadi {$nextStatus->label()}.");
    }

    public function storeProduct(SaveBusinessProductRequest $request, BusinessProfile $umkm): RedirectResponse
    {
        /** @var AdminUser $actor */
        $actor = Auth::guard('admin')->user();
        if ($umkm->status === ContentStatus::Published && ! $actor->can('umkm.publish')) {
            abort(403, 'Produk pada UMKM yang sudah terbit hanya dapat ditambahkan oleh Editor atau Super Admin.');
        }

        $requestedStatus = $request->validated('status') === 'published'
            ? 'publish'
            : $request->validated('status');
        $targetProductStatus = $this->workflow->resolveTargetStatus($requestedStatus, $actor, 'umkm.publish');
        $imageId = null;

        if ($request->hasFile('image')) {
            $imageId = $this->mediaStorage->uploadPublicImage(
                file: $request->file('image'),
                altText: $request->validated('product_name'),
                uploadedBy: $actor->id,
            )->id;
        }

        $product = BusinessProduct::query()->create([
            'business_id' => $umkm->id,
            'product_name' => $request->validated('product_name'),
            'slug' => BusinessProduct::generateUniqueSlug($umkm->id.'-'.$request->validated('product_name')),
            'description' => $request->validated('description') ? strip_tags($request->validated('description')) : null,
            'packaging_info' => $request->validated('packaging_info'),
            'certification_note' => $request->validated('certification_note'),
            'price_label' => $request->validated('price_label'),
            'price_updated_at' => $request->validated('price_updated_at') ?: ($request->filled('price_label') ? now()->toDateString() : null),
            'media_asset_id' => $imageId,
            'is_featured' => $request->boolean('is_featured'),
            'status' => $targetProductStatus->value,
        ]);

        $this->audit->record(
            action: 'create',
            entityType: 'business_products',
            entityId: $product->id,
            summary: "Menambahkan produk '{$product->product_name}' ({$targetProductStatus->label()}) pada UMKM {$umkm->business_name}",
        );

        return redirect()
            ->route('admin.umkm.edit', $umkm)
            ->with('success', 'Produk UMKM berhasil ditambahkan.');
    }

    public function destroyProduct(BusinessProfile $umkm, BusinessProduct $product): RedirectResponse
    {
        if ($product->business_id !== $umkm->id) {
            abort(404);
        }

        /** @var AdminUser|null $actor */
        $actor = Auth::guard('admin')->user();
        if ($umkm->status === ContentStatus::Published && (! $actor || ! $actor->can('umkm.publish'))) {
            abort(403, 'Produk pada UMKM yang sudah terbit hanya dapat dihapus oleh Editor atau Super Admin.');
        }

        $name = $product->product_name;
        $id = $product->id;
        $product->delete();

        $this->audit->record(
            action: 'delete',
            entityType: 'business_products',
            entityId: $id,
            summary: "Menghapus produk '{$name}' dari UMKM {$umkm->business_name}",
        );

        return redirect()
            ->route('admin.umkm.edit', $umkm)
            ->with('success', 'Produk UMKM berhasil dihapus.');
    }
}
