<?php

namespace App\Http\Controllers;

use App\Models\Gerai;
use App\Models\MonitoringReport;
use App\Models\PraMonitoringReport;
use App\Models\ReMonitoringReport;
use App\Models\User;
use App\Services\Sync\PrimarySyncClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SyncController extends Controller
{
    public function index(PrimarySyncClient $client): View
    {
        $reports = collect()
            ->merge($this->mapReports('monitoring', 'Monitoring', MonitoringReport::withoutGlobalScope('no_pairing')->with('gerai', 'user')->whereNotNull('submit_at')->latest('submit_at')->take(50)->get()))
            ->merge($this->mapReports('pra-monitoring', 'Pra-Monitoring', PraMonitoringReport::withoutGlobalScope('no_pairing')->with('gerai', 'user')->whereNotNull('submit_at')->latest('submit_at')->take(50)->get()))
            ->merge($this->mapReports('re-monitoring', 'Re-Monitoring', ReMonitoringReport::with('gerai', 'user')->whereNotNull('submit_at')->latest('submit_at')->take(50)->get()))
            ->sortByDesc('submit_at')
            ->values();

        return view('sync.index', [
            'isConfigured' => $client->isConfigured(),
            'primaryUrl' => $client->baseUrl(),
            'masterStats' => [
                'users' => User::count(),
                'gerais' => Gerai::count(),
            ],
            'pendingCount' => $reports->whereNull('synced_at')->count(),
            'syncedCount' => $reports->whereNotNull('synced_at')->count(),
            'reports' => $reports,
        ]);
    }

    public function ping(PrimarySyncClient $client): RedirectResponse
    {
        try {
            $res = $client->ping();

            return back()->with('success', 'Koneksi ke server utama berhasil ('.($res['app'] ?? 'MARS').').');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal terhubung ke server utama: '.$e->getMessage());
        }
    }

    public function pullMaster(PrimarySyncClient $client): RedirectResponse
    {
        try {
            $counts = $client->pullMaster();

            return back()->with('success', 'Master data berhasil ditarik: '.($counts['gerais'] ?? 0).' gerai, '.($counts['users'] ?? 0).' user.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menarik master data: '.$e->getMessage());
        }
    }

    public function pushReports(PrimarySyncClient $client): RedirectResponse
    {
        try {
            $result = $client->pushPendingReports();
            if ($result['failed'] > 0) {
                return back()->with('warning', "Terkirim: {$result['synced']}, Gagal: {$result['failed']}. ".implode(' | ', $result['errors']));
            }

            return back()->with('success', "Sinkronisasi selesai. {$result['synced']} laporan terkirim ke server utama.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal sinkronisasi laporan: '.$e->getMessage());
        }
    }

    private function mapReports(string $prefix, string $label, $collection)
    {
        return $collection->map(fn ($r) => (object) [
            'id' => $r->id,
            'prefix' => $prefix,
            'type_label' => $label,
            'gerai_name' => $r->gerai?->nama_gerai ?? '-',
            'petugas' => $r->petugas_display,
            'nilai' => $r->nilai,
            'grade' => $r->grade,
            'submit_at' => $r->submit_at,
            'synced_at' => $r->synced_at,
            'primary_report_id' => $r->primary_report_id,
            'sync_error' => $r->sync_error,
        ]);
    }
}
