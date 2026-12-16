<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSiteSettingsRequest;
use App\Models\AdminUser;
use App\Models\AuditLog;
use App\Models\SiteSetting;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SettingAndAuditController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    public function editSettings(): View
    {
        $settings = [
            'module_contact_form_enabled' => SiteSetting::isEnabled('module_contact_form_enabled', false),
            'module_map_enabled' => SiteSetting::isEnabled('module_map_enabled', true),
            'module_search_enabled' => SiteSetting::isEnabled('module_search_enabled', true),
            'module_development_enabled' => SiteSetting::isEnabled('module_development_enabled', false),
            'module_apbdes_enabled' => SiteSetting::isEnabled('module_apbdes_enabled', false),
            'module_service_guide_enabled' => SiteSetting::isEnabled('module_service_guide_enabled', false),
            'module_letter_submission_enabled' => SiteSetting::isEnabled('module_letter_submission_enabled', true),
            'module_complaints_enabled' => SiteSetting::isEnabled('module_complaints_enabled', true),
            'footer_copyright_year' => (int) SiteSetting::getValue('footer_copyright_year', 2026),
            'village_boundary_geojson' => (string) SiteSetting::getValue('village_boundary_geojson', ''),
        ];

        return view('admin.pengaturan.edit', compact('settings'));
    }

    public function updateSettings(UpdateSiteSettingsRequest $request): RedirectResponse
    {
        $adminId = Auth::guard('admin')->id();
        $rawGeoJson = trim((string) $request->input('village_boundary_geojson', ''));
        $payload = [
            'module_contact_form_enabled' => [$request->boolean('module_contact_form_enabled') ? '1' : '0', 'boolean'],
            'module_map_enabled' => [$request->boolean('module_map_enabled') ? '1' : '0', 'boolean'],
            'module_search_enabled' => [$request->boolean('module_search_enabled') ? '1' : '0', 'boolean'],
            'module_development_enabled' => [$request->boolean('module_development_enabled') ? '1' : '0', 'boolean'],
            'module_apbdes_enabled' => [$request->boolean('module_apbdes_enabled') ? '1' : '0', 'boolean'],
            'module_service_guide_enabled' => [$request->boolean('module_service_guide_enabled') ? '1' : '0', 'boolean'],
            'module_letter_submission_enabled' => [$request->boolean('module_letter_submission_enabled') ? '1' : '0', 'boolean'],
            'module_complaints_enabled' => [$request->boolean('module_complaints_enabled') ? '1' : '0', 'boolean'],
            'footer_copyright_year' => [(string) $request->validated('footer_copyright_year'), 'integer'],
            'village_boundary_geojson' => [$rawGeoJson, 'json'],
        ];

        foreach ($payload as $key => [$val, $type]) {
            SiteSetting::query()->updateOrCreate(
                ['setting_key' => $key],
                [
                    'setting_value' => $val,
                    'value_type' => $type,
                    'is_public' => true,
                    'updated_by' => $adminId,
                ]
            );
        }

        $this->audit->record(
            action: 'update',
            entityType: 'site_settings',
            entityId: null,
            summary: 'Memperbarui pengaturan global website',
            newValues: array_map(fn ($v) => $v[0], $payload),
        );

        return redirect()
            ->route('admin.pengaturan.edit')
            ->with('success', 'Pengaturan website berhasil disimpan.');
    }

    public function auditLogs(Request $request): View
    {
        $userId = trim((string) $request->query('user_id', ''));
        $action = trim((string) $request->query('action', ''));
        $entityType = trim((string) $request->query('entity_type', ''));

        $logs = AuditLog::query()
            ->with('actor')
            ->when(ctype_digit($userId), fn ($q) => $q->where('admin_user_id', (int) $userId))
            ->when($action !== '', fn ($q) => $q->where('action', $action))
            ->when($entityType !== '', fn ($q) => $q->where('entity_type', $entityType))
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        $users = AdminUser::query()->orderBy('name')->get(['id', 'name', 'username']);
        $actions = AuditLog::query()->distinct()->orderBy('action')->pluck('action');

        return view('admin.audit-log.index', compact('logs', 'users', 'actions', 'userId', 'action', 'entityType'));
    }
}
