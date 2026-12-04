<?php

namespace App\Services\Monitoring;

use App\Models\EvaluasiReport;
use App\Models\MonitoringReport;
use App\Models\PraMonitoringReport;
use App\Models\ReMonitoringReport;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * Konfigurasi immutable per tipe laporan Monitoring agar service dan FormRequest
 * bekerja seragam tanpa pewarisan controller atau inspeksi controller route.
 */
final class ReportTypeConfig
{
    private function __construct(
        public readonly string $type,
        public readonly string $prefix,
        public readonly string $modelClass,
        public readonly string $typeDisplay,
        public readonly string $reportListRoute,
        public readonly bool $hasPenjelasanFormulir2,
        public readonly bool $isPairingCapable,
        public readonly bool $checkinFormHasPairingCheck,
        public readonly bool $checkinHasSemesterPeriods,
        public readonly bool $requiresPeriodeLabel,
        public readonly bool $checksDuplicate,
        public readonly bool $savesPairingOnCheckin,
        public readonly bool $hasTds,
        public readonly bool $usesExcelPdf,
    ) {}

    public static function for(string $type): self
    {
        return match ($type) {
            'monitoring' => new self(
                type: 'monitoring',
                prefix: 'monitoring',
                modelClass: MonitoringReport::class,
                typeDisplay: 'Monitoring',
                reportListRoute: '/report/monitoring',
                hasPenjelasanFormulir2: true,
                isPairingCapable: true,
                checkinFormHasPairingCheck: true,
                checkinHasSemesterPeriods: true,
                requiresPeriodeLabel: true,
                checksDuplicate: true,
                savesPairingOnCheckin: true,
                hasTds: true,
                usesExcelPdf: false,
            ),
            'pra-monitoring' => new self(
                type: 'pra-monitoring',
                prefix: 'pra-monitoring',
                modelClass: PraMonitoringReport::class,
                typeDisplay: 'Pramonitoring',
                reportListRoute: '/report/pra-monitoring',
                hasPenjelasanFormulir2: false,
                isPairingCapable: true,
                checkinFormHasPairingCheck: true,
                checkinHasSemesterPeriods: false,
                requiresPeriodeLabel: false,
                checksDuplicate: false,
                savesPairingOnCheckin: true,
                hasTds: false,
                usesExcelPdf: true,
            ),
            're-monitoring' => new self(
                type: 're-monitoring',
                prefix: 're-monitoring',
                modelClass: ReMonitoringReport::class,
                typeDisplay: 'Remonitoring',
                reportListRoute: '/report/re-monitoring',
                hasPenjelasanFormulir2: true,
                isPairingCapable: false,
                checkinFormHasPairingCheck: false,
                checkinHasSemesterPeriods: false,
                requiresPeriodeLabel: false,
                checksDuplicate: false,
                savesPairingOnCheckin: false,
                hasTds: true,
                usesExcelPdf: true,
            ),
            'evaluasi' => new self(
                type: 'evaluasi',
                prefix: 'evaluasi',
                modelClass: EvaluasiReport::class,
                typeDisplay: 'Evaluasi',
                reportListRoute: '/report/evaluasi',
                hasPenjelasanFormulir2: true,
                isPairingCapable: false,
                checkinFormHasPairingCheck: false,
                checkinHasSemesterPeriods: false,
                requiresPeriodeLabel: false,
                checksDuplicate: false,
                savesPairingOnCheckin: false,
                hasTds: true,
                usesExcelPdf: true,
            ),
            default => throw new InvalidArgumentException("Tipe laporan tidak dikenal: {$type}"),
        };
    }

    public static function fromRequest(Request $request): self
    {
        $segment = $request->segment(1);
        if (in_array($segment, ['monitoring', 'pra-monitoring', 're-monitoring', 'evaluasi'], true)) {
            return self::for($segment);
        }

        return self::for('monitoring');
    }
}
