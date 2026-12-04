<?php

namespace App\Http\Requests\Monitoring;

use App\Services\Monitoring\MonitoringAccessService;
use App\Services\Monitoring\ReportTypeConfig;
use Illuminate\Foundation\Http\FormRequest;

class DoCheckinMonitoringRequest extends FormRequest
{
    public function authorize(): bool
    {
        app(MonitoringAccessService::class)->authorizeWrite();

        return true;
    }

    public function rules(): array
    {
        $config = ReportTypeConfig::fromRequest($this);
        if (app(MonitoringAccessService::class)->pendingReport($config) !== null) {
            return [];
        }

        $rules = [
            'location' => 'required|string|max:255',
            'checkin_at' => 'required|date',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ];

        if ($config->requiresPeriodeLabel) {
            $rules['periode_label'] = 'required|string|max:100';
        }

        return $rules;
    }
}
