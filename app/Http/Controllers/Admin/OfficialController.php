<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveOrganizationalPositionRequest;
use App\Http\Requests\Admin\SaveVillageOfficialRequest;
use App\Models\OrganizationalPosition;
use App\Models\VillageOfficial;
use App\Services\AuditLogService;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OfficialController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly MediaStorageService $mediaStorage,
    ) {}

    public function index(): View
    {
        $positions = OrganizationalPosition::query()
            ->with('parent')
            ->orderBy('sort_order')
            ->get();

        $officials = VillageOfficial::query()
            ->with(['position', 'photoMedia'])
            ->orderBy('display_order')
            ->paginate(15);

        return view('admin.perangkat.index', compact('positions', 'officials'));
    }

    public function storePosition(SaveOrganizationalPositionRequest $request): RedirectResponse
    {
        $position = OrganizationalPosition::query()->create([
            'parent_position_id' => $request->validated('parent_position_id'),
            'position_code' => strtoupper(trim($request->validated('position_code'))),
            'position_name' => $request->validated('position_name'),
            'unit_name' => $request->validated('unit_name'),
            'sort_order' => $request->validated('sort_order'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->audit->record(
            action: 'create',
            entityType: 'organizational_positions',
            entityId: $position->id,
            summary: "Menambahkan jabatan organisasi: {$position->position_name}",
        );

        return redirect()
            ->route('admin.perangkat.index')
            ->with('success', 'Jabatan organisasi berhasil ditambahkan.');
    }

    public function storeOfficial(SaveVillageOfficialRequest $request): RedirectResponse
    {
        $photoId = null;
        if ($request->hasFile('photo')) {
            $photoId = $this->mediaStorage->uploadPublicImage(
                file: $request->file('photo'),
                altText: 'Foto '.$request->validated('name'),
                uploadedBy: Auth::guard('admin')->id(),
            )->id;
        }

        $official = VillageOfficial::query()->create([
            'position_id' => $request->validated('position_id'),
            'name' => $request->validated('name'),
            'bio' => $request->validated('bio'),
            'photo_media_id' => $photoId,
            'term_start' => $request->validated('term_start'),
            'term_end' => $request->validated('term_end'),
            'display_order' => $request->validated('display_order'),
            'is_active' => $request->boolean('is_active', true),
            'status' => $request->validated('status'),
        ]);

        $this->audit->record(
            action: 'create',
            entityType: 'village_officials',
            entityId: $official->id,
            summary: "Menambahkan perangkat desa: {$official->name}",
        );

        return redirect()
            ->route('admin.perangkat.index')
            ->with('success', 'Data perangkat desa berhasil ditambahkan.');
    }

    public function updateOfficial(SaveVillageOfficialRequest $request, VillageOfficial $official): RedirectResponse
    {
        $data = [
            'position_id' => $request->validated('position_id'),
            'name' => $request->validated('name'),
            'bio' => $request->validated('bio'),
            'term_start' => $request->validated('term_start'),
            'term_end' => $request->validated('term_end'),
            'display_order' => $request->validated('display_order'),
            'is_active' => $request->boolean('is_active', true),
            'status' => $request->validated('status'),
        ];

        if ($request->hasFile('photo')) {
            $data['photo_media_id'] = $this->mediaStorage->uploadPublicImage(
                file: $request->file('photo'),
                altText: 'Foto '.$request->validated('name'),
                uploadedBy: Auth::guard('admin')->id(),
            )->id;
        }

        $official->update($data);

        $this->audit->record(
            action: 'update',
            entityType: 'village_officials',
            entityId: $official->id,
            summary: "Memperbarui perangkat desa: {$official->name}",
        );

        return redirect()
            ->route('admin.perangkat.index')
            ->with('success', 'Data perangkat desa berhasil diperbarui.');
    }
}
