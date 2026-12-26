<?php

namespace Modules\Prescription\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Core\Http\Controllers\BaseController;
use Modules\Core\Models\Setting;
use Modules\Prescription\Http\Requests\SettingRequest;

class SettingController extends BaseController
{
    protected string $model = Setting::class;

    protected string $title = 'Prescription Settings';

    protected string $parameter = 'setting';

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Setting::class);

        $setting = Setting::where('group', 'prescription')->firstOrFail();

        $data = [
            'pageTitle' => $this->title,
            'setting' => $setting,
            'values' => $setting->publicValues(),
            'canUpdate' => Gate::forUser($request->user('web'))->allows('update', $setting),
            'generalSwitches' => [
                'general_enabled' => 'Enable General Prescription',
                'general_header_enabled' => 'Print Hospital Header',
                'general_measurements_enabled' => 'V/A, IOP, BP & RBS',
                'general_chief_complaints_enabled' => 'C/C (Chief Complaints)',
                'general_examination_enabled' => 'O/E (Ocular Findings)',
                'general_diagnosis_enabled' => 'Dx (Diagnosis)',
                'general_investigations_enabled' => 'Investigations / Tests',
                'general_advice_enabled' => 'Advice / পরামর্শ',
                'general_surgery_advice_enabled' => 'Surgery / OT Advice (Optional)',
                'general_follow_up_enabled' => 'Next Follow-up Date',
                'general_treatment_plan_enabled' => 'Treatment Plan (Title / Value)',
                'general_medicines_enabled' => 'Rx (Medicines)',
                'general_history_enabled' => 'History (older prescriptions)',
                'general_chambers_enabled' => 'Print Chamber Footer',
            ],
        ];

        return view('prescription::settings.index', $data);
    }

    public function store(SettingRequest $request): RedirectResponse
    {
        return $this->saveData($request);
    }
}
