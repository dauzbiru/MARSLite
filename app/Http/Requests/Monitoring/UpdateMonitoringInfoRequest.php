<?php

namespace App\Http\Requests\Monitoring;

use App\Services\Monitoring\MonitoringAccessService;
use App\Services\Monitoring\ReportTypeConfig;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMonitoringInfoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $config = ReportTypeConfig::fromRequest($this);
        app(MonitoringAccessService::class)->authorizeUpdateInfo($config, $this->route('report'));

        return true;
    }

    public function rules(): array
    {
        $config = ReportTypeConfig::fromRequest($this);
        $rules = [
            'checkin_at' => 'required|date',
            'submit_at' => 'nullable|date',
        ];

        if ($config->isPairingCapable) {
            $rules['is_pairing'] = 'required|boolean';
        }

        return $rules;
    }
}
