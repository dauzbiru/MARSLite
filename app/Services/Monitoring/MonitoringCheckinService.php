<?php

namespace App\Services\Monitoring;

use App\Models\Gerai;
use App\Models\MonitoringReport;
use App\Models\Result;
use App\Models\SemesterPeriod;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menangani pemilihan gerai, form check-in, transaksi check-in, dan inisialisasi hasil penilaian.
 */
class MonitoringCheckinService
{
    public function __construct(
        private readonly MonitoringAccessService $access,
        private readonly MonitoringCatalogService $catalog,
    ) {}

    public function selectGerai(ReportTypeConfig $config)
    {
        $pending = $this->access->pendingReport($config);
        if ($pending) {
            $pendingUrl = $config->type === 'evaluasi'
                ? "/{$config->prefix}/{$pending->id}"
                : "/{$config->prefix}/{$pending->id}/assessment";

            return redirect($pendingUrl)
                ->with('warning', 'Anda masih memiliki laporan yang belum diselesaikan. Selesaikan dulu.');
        }

        $gerais = Gerai::active()
            ->when($config->type === 'monitoring', fn ($q) => $q
                ->where('opening_at', '<=', now()->subMonths(5)->subDays(15))
            )
            ->orderBy('kode_gerai')
            ->get();

        $isAdmin = (bool) Auth::user()?->isAdmin();
        $modelClass = $config->modelClass;
        if ($config->type === 'evaluasi') {
            $query = $modelClass::whereNull('tanggal');
        } else {
            $query = $modelClass::withoutGlobalScope('no_pairing')
                ->whereNotNull('checkin_at')
                ->whereNull('submit_at');
        }
        if (! $isAdmin) {
            $query->where('user_id', '!=', Auth::id());
        }
        $pendingByOthers = $query->with('user')->get()->pluck('user.name', 'gerai_id')->toArray();

        return view('monitoring.select-gerai', compact('gerais', 'pendingByOthers') + ['prefix' => $config->prefix]);
    }

    public function checkinForm(ReportTypeConfig $config, Gerai $gerai)
    {
        $this->access->authorizeWrite();
        $pending = $this->access->pendingReport($config);
        if ($pending && $config->checkinFormHasPairingCheck) {
            return redirect("/{$config->prefix}/{$pending->id}/assessment")
                ->with('warning', 'Anda masih memiliki laporan yang belum diselesaikan. Selesaikan dulu.');
        }

        $periods = $config->checkinHasSemesterPeriods
            ? SemesterPeriod::where('year', now()->year)->orderBy('start_month')->get()
            : collect();

        $existingPeriods = $config->checkinHasSemesterPeriods
            ? MonitoringReport::where('gerai_id', $gerai->id)
                ->where(function ($q) use ($config) {
                    $q->where('type', 'import')
                        ->orWhere(function ($q2) use ($config) {
                            $q2->where('type', $config->type)->whereNotNull('submit_at');
                        });
                })
                ->whereNotNull('periode_label')
                ->pluck('periode_label')
                ->merge(
                    Schema::hasTable('synced_monitoring_periods')
                        ? DB::table('synced_monitoring_periods')
                            ->where('gerai_id', $gerai->id)
                            ->pluck('periode_label')
                        : collect()
                )
                ->unique()
                ->values()
                ->toArray()
            : [];

        return view('monitoring.checkin', compact('gerai', 'periods', 'existingPeriods') + [
            'prefix' => $config->prefix,
            'tomtomKey' => (string) (Setting::getApiKey('tomtom_api_key', 'services.tomtom.key') ?? ''),
        ]);
    }

    public function doCheckin(ReportTypeConfig $config, Request $request, Gerai $gerai, array $data)
    {
        $pending = $this->access->pendingReport($config);
        if ($pending) {
            return redirect("/{$config->prefix}/{$pending->id}/assessment")
                ->with('warning', 'Anda masih memiliki laporan yang belum diselesaikan.');
        }

        $tzOffset = (int) $request->input('tz_offset', 420);
        if (! in_array($tzOffset, [420, 480, 540], true)) {
            $tzOffset = 420;
        }
        $localNow = now()->utcOffset($tzOffset);

        if (! empty($data['checkin_at']) && Carbon::parse($data['checkin_at'])->gt($localNow)) {
            if ($request->expectsJson()) {
                return response()->json(['warning' => 'Tanggal check-in tidak boleh di masa depan.'], 422);
            }

            return redirect("/{$config->prefix}/checkin/{$gerai->id}")
                ->with('warning', 'Tanggal check-in tidak boleh di masa depan.');
        }

        $extraData = $this->buildExtraCheckinData($config, $request, $data);

        $outcome = DB::transaction(function () use ($config, $gerai, $data, $localNow, $tzOffset, $extraData) {
            DB::table('users')->where('id', Auth::id())->lockForUpdate()->first();
            $pending = $this->access->pendingReport($config);
            if ($pending) {
                return ['pending' => $pending->id];
            }

            $modelClass = $config->modelClass;
            if ($config->checksDuplicate) {
                $duplicate = $modelClass::where('gerai_id', $gerai->id)
                    ->where('periode_label', $data['periode_label'])
                    ->whereNotNull('submit_at')
                    ->lockForUpdate()
                    ->exists();

                if (! $duplicate && $config->type === 'monitoring' && Schema::hasTable('synced_monitoring_periods')) {
                    $duplicate = DB::table('synced_monitoring_periods')
                        ->where('gerai_id', $gerai->id)
                        ->where('periode_label', $data['periode_label'])
                        ->exists();
                }

                if ($duplicate) {
                    return ['duplicate' => true];
                }
            }

            $createData = array_merge([
                'gerai_id' => $gerai->id,
                'user_id' => Auth::id(),
                'location' => $data['location'],
                'checkin_at' => $data['checkin_at'].' '.$localNow->format('H:i:s'),
                'tz_offset' => $tzOffset,
            ], $extraData);

            $report = $modelClass::create($createData);
            $this->createInitialResults($report);

            return ['report' => $report];
        });

        if (isset($outcome['pending'])) {
            if ($request->expectsJson()) {
                return response()->json([
                    'redirect' => "/{$config->prefix}/{$outcome['pending']}/assessment",
                    'warning' => 'Anda masih memiliki laporan yang belum diselesaikan.',
                ], 422);
            }

            return redirect("/{$config->prefix}/{$outcome['pending']}/assessment")
                ->with('warning', 'Anda masih memiliki laporan yang belum diselesaikan.');
        }

        if (isset($outcome['duplicate'])) {
            if ($request->expectsJson()) {
                return response()->json(['warning' => 'Nilai untuk gerai dan periode ini sudah ada. Hapus data yang ada terlebih dahulu jika ingin mengganti.'], 422);
            }

            return redirect("/{$config->prefix}/checkin/{$gerai->id}")
                ->with('warning', 'Nilai untuk gerai dan periode ini sudah ada. Hapus data yang ada terlebih dahulu jika ingin mengganti.');
        }

        Cache::forget('notification.pending.all');
        Cache::forget('notification.pending.user.'.Auth::id());

        return redirect("/{$config->prefix}/{$outcome['report']->id}/assessment");
    }

    private function buildExtraCheckinData(ReportTypeConfig $config, Request $request, array $validated): array
    {
        $extra = [];
        if ($config->requiresPeriodeLabel && isset($validated['periode_label'])) {
            $extra['periode_label'] = $validated['periode_label'];
        }
        if ($config->savesPairingOnCheckin) {
            $extra['is_pairing'] = $request->input('pairing') === '1';
        }

        return $extra;
    }

    private function createInitialResults(Model $report): void
    {
        $data = [];
        $reportType = get_class($report);
        $userId = $report->user_id;
        foreach ($this->catalog->getAllCategories() as $cat) {
            foreach ($cat->items as $item) {
                if ($item->criteria->isNotEmpty()) {
                    $data[] = [
                        'item_id' => $item->id,
                        'user_id' => $userId,
                        'reportable_type' => $reportType,
                        'reportable_id' => $report->id,
                        'criterion_id' => $item->criteria->first()->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }
        }
        if ($data) {
            Result::insert($data);
        }
    }
}
