<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BoundaryDirection;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveAdministrativeUnitRequest;
use App\Http\Requests\Admin\UpdateVillageBoundariesRequest;
use App\Models\AdministrativeUnit;
use App\Models\VillageBoundary;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegionController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    public function index(): View
    {
        $units = AdministrativeUnit::query()
            ->with('parent')
            ->orderByRaw("CASE unit_type WHEN 'DUSUN' THEN 1 WHEN 'RW' THEN 2 WHEN 'RT' THEN 3 ELSE 4 END")
            ->orderBy('sort_order')
            ->paginate(20);

        $parentOptions = AdministrativeUnit::query()
            ->whereIn('unit_type', ['DUSUN', 'RW'])
            ->where('is_active', true)
            ->orderBy('unit_type')
            ->orderBy('sort_order')
            ->get();

        $boundaries = VillageBoundary::query()->get()->keyBy(fn (VillageBoundary $b) => $b->direction->value);

        return view('admin.wilayah.index', compact('units', 'parentOptions', 'boundaries'));
    }

    public function storeUnit(SaveAdministrativeUnitRequest $request): RedirectResponse
    {
        $unit = AdministrativeUnit::query()->create([
            'parent_id' => $request->validated('parent_id'),
            'unit_type' => $request->validated('unit_type'),
            'unit_code' => strtoupper(trim($request->validated('unit_code'))),
            'unit_name' => $request->validated('unit_name'),
            'head_name' => $request->validated('head_name'),
            'head_name_public' => $request->boolean('head_name_public'),
            'sort_order' => $request->validated('sort_order'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->audit->record(
            action: 'create',
            entityType: 'administrative_units',
            entityId: $unit->id,
            summary: "Menambahkan unit wilayah: {$unit->unit_name} ({$unit->unit_code})",
        );

        return redirect()
            ->route('admin.wilayah.index')
            ->with('success', 'Unit wilayah administratif berhasil ditambahkan.');
    }

    public function updateUnit(SaveAdministrativeUnitRequest $request, AdministrativeUnit $unit): RedirectResponse
    {
        $unit->update([
            'parent_id' => $request->validated('parent_id'),
            'unit_type' => $request->validated('unit_type'),
            'unit_code' => strtoupper(trim($request->validated('unit_code'))),
            'unit_name' => $request->validated('unit_name'),
            'head_name' => $request->validated('head_name'),
            'head_name_public' => $request->boolean('head_name_public'),
            'sort_order' => $request->validated('sort_order'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->audit->record(
            action: 'update',
            entityType: 'administrative_units',
            entityId: $unit->id,
            summary: "Memperbarui unit wilayah: {$unit->unit_name}",
        );

        return redirect()
            ->route('admin.wilayah.index')
            ->with('success', 'Unit wilayah administratif berhasil diperbarui.');
    }

    public function updateBoundaries(UpdateVillageBoundariesRequest $request): RedirectResponse
    {
        foreach (BoundaryDirection::cases() as $direction) {
            $input = $request->input("boundaries.{$direction->value}", []);
            $neighborName = trim((string) ($input['neighbor_name'] ?? ''));

            if ($neighborName === '') {
                VillageBoundary::query()->where('direction', $direction->value)->delete();

                continue;
            }

            VillageBoundary::query()->updateOrCreate(
                ['direction' => $direction->value],
                [
                    'neighbor_name' => $neighborName,
                    'neighbor_subdistrict' => trim((string) ($input['neighbor_subdistrict'] ?? '')) ?: null,
                    'source_note' => trim((string) ($input['source_note'] ?? '')) ?: null,
                ]
            );
        }

        $this->audit->record(
            action: 'update',
            entityType: 'village_boundaries',
            entityId: null,
            summary: 'Memperbarui data batas wilayah desa',
        );

        return redirect()
            ->route('admin.wilayah.index')
            ->with('success', 'Batas wilayah desa berhasil disimpan.');
    }
}
