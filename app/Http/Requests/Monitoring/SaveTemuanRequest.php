<?php

namespace App\Http\Requests\Monitoring;

use App\Services\Monitoring\MonitoringAccessService;
use App\Services\Monitoring\ReportTypeConfig;
use Illuminate\Foundation\Http\FormRequest;

class SaveTemuanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $config = ReportTypeConfig::fromRequest($this);
        app(MonitoringAccessService::class)->authorizeReportAndWrite($config, $this->route('report'));

        return true;
    }

    public function rules(): array
    {
        $config = ReportTypeConfig::fromRequest($this);
        $rules = [
            'major' => 'nullable|string|max:10000',
            'minor' => 'nullable|string|max:10000',
            'peringatan_awal' => 'nullable|string|max:10000',
            'pengawas' => 'nullable|string|max:1000',
            'rata_rata_aj' => 'nullable|string|max:255',
            'tds' => 'nullable|string|max:255',
            'mesin_ozon' => 'nullable|string|max:255',
            'note' => 'nullable|string|max:10000',
            'kondisi_cat' => 'nullable|string|max:1000',
            'kondisi_awning' => 'nullable|string|max:1000',
            'kondisi_vinyl' => 'nullable|string|max:1000',
            'kondisi_stiker_kaca' => 'nullable|string|max:1000',
            'ttd_petugas' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'ttd_pimpinan' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'penjelasan_isi_3' => 'nullable|array',
            'penjelasan_isi_3.*' => 'nullable|string|max:5000',
        ];

        if ($config->hasPenjelasanFormulir2) {
            $rules['penjelasan_isi'] = 'nullable|array';
            $rules['penjelasan_isi.*'] = 'nullable|string|max:5000';
        }

        return $rules;
    }
}
