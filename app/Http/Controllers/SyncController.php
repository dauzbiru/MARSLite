<?php

namespace App\Http\Controllers;

use App\Services\Sync\PrimarySyncClient;
use App\Services\Sync\SyncReportListService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SyncController extends Controller
{
    public function index(Request $request, PrimarySyncClient $client, SyncReportListService $list): View
    {
        $type = array_key_exists($request->query('type'), SyncReportListService::TYPES) ? $request->query('type') : 'all';
        $status = array_key_exists($request->query('status'), SyncReportListService::STATUSES) ? $request->query('status') : 'all';

        $data = $list->build($request->user(), $type, $status);

        return view('sync.index', $data + [
            'isConfigured' => $client->isConfigured(),
            'primaryUrl' => $client->baseUrl(),
            'types' => SyncReportListService::TYPES,
            'statuses' => SyncReportListService::STATUSES,
            'filterType' => $type,
            'filterStatus' => $status,
        ]);
    }

    public function ping(PrimarySyncClient $client): RedirectResponse
    {
        try {
            $res = $client->ping();

            return back()->with('success', 'Koneksi ke server utama berhasil ('.($res['app'] ?? 'MARS').').');
        } catch (\Throwable $e) {
            return back()->with('error', 'Server utama belum bisa dihubungi: '.$e->getMessage());
        }
    }

    public function pullMaster(PrimarySyncClient $client): RedirectResponse
    {
        try {
            $counts = $client->pullMaster();

            return back()->with('success', 'Master data diperbarui: '.($counts['gerais'] ?? 0).' gerai, '.($counts['users'] ?? 0).' user.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menarik master data: '.$e->getMessage());
        }
    }

    public function pushReports(Request $request, PrimarySyncClient $client): RedirectResponse
    {
        try {
            $onlyUserId = $request->user()?->isAdmin() ? null : $request->user()?->id;
            $result = $client->pushPendingReports($onlyUserId);
            if ($result['failed'] > 0) {
                return back()->with('warning', "Terkirim: {$result['synced']}, gagal: {$result['failed']}.\n".implode("\n", $result['errors']));
            }

            return back()->with('success', "{$result['synced']} laporan terkirim ke server utama.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal mengirim laporan: '.$e->getMessage());
        }
    }
}
