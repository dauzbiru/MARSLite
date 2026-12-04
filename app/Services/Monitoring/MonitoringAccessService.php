<?php

namespace App\Services\Monitoring;

use App\Models\EvaluasiReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Menangani otorisasi akses laporan, validasi sesi kunci edit (edit lock 30 menit),
 * serta pencarian laporan tertunda (pending) untuk seluruh tipe Monitoring & Evaluasi.
 */
class MonitoringAccessService
{
    public function reportIsSubmitted(Model $report): bool
    {
        if ($report instanceof EvaluasiReport) {
            return $report->tanggal !== null;
        }

        return $report->submit_at !== null;
    }

    public function pendingReport(ReportTypeConfig $config): ?Model
    {
        if ($config->type === 'evaluasi') {
            if (Auth::user()?->isAdmin()) {
                return null;
            }

            return EvaluasiReport::where('user_id', Auth::id())
                ->whereNull('tanggal')
                ->first();
        }

        $modelClass = $config->modelClass;
        $pending = $modelClass::withoutGlobalScope('no_pairing')
            ->where('user_id', Auth::id())
            ->whereNotNull('checkin_at')
            ->whereNull('submit_at')
            ->orderByDesc('checkin_at')
            ->first();

        if ($pending) {
            return $pending;
        }

        return $modelClass::withoutGlobalScope('no_pairing')
            ->where('editing_user_id', Auth::id())
            ->whereNotNull('submit_at')
            ->where(function ($query) {
                $query->whereNull('editing_at')
                    ->orWhere('editing_at', '>=', now()->subMinutes(30));
            })
            ->orderByDesc('editing_at')
            ->first();
    }

    public function findReportOrFail(ReportTypeConfig $config, $id): Model
    {
        $modelClass = $config->modelClass;
        $report = $modelClass::withoutGlobalScope('no_pairing')->findOrFail($id);
        $this->authorizeReport($report);

        return $report;
    }

    public function authorizeReport(Model $report): void
    {
        $isOwner = $report->user_id === Auth::id();
        $isSuperAdmin = (bool) Auth::user()?->isSuperAdmin();

        if (! $isOwner && ! $isSuperAdmin && ! $this->reportIsSubmitted($report)) {
            abort(403, 'Laporan yang belum disubmit hanya dapat diselesaikan oleh petugas yang melakukan check-in.');
        }

        if (! $isOwner && ! Auth::user()?->isAdmin() && ! Auth::user()?->isReadOnly()) {
            abort(403, 'Anda tidak berhak mengakses laporan ini.');
        }
    }

    public function authorizeWrite(?Model $report = null, bool $requireActiveSession = true): void
    {
        if (Auth::user()?->isReadOnly()) {
            abort(403, 'Akses ditolak: role read-only tidak dapat mengubah data laporan.');
        }

        if ($report && $this->reportIsSubmitted($report)) {
            $isHolder = $report->editing_user_id
                && (int) $report->editing_user_id === (int) Auth::id();

            if ($isHolder) {
                $report->forceFill(['editing_at' => now()])->saveQuietly();
            }

            $lockExpired = $report->editing_user_id
                && $report->editing_at
                && $report->editing_at->lt(now()->subMinutes(30));
            $activeSession = $report->editing_snapshot
                && $report->editing_user_id
                && ! $lockExpired;

            if ($requireActiveSession && ! $activeSession) {
                abort(409, 'Sesi edit tidak aktif. Buka detail laporan lalu tekan tombol Edit untuk mengubah.');
            }

            if ($activeSession && ! $isHolder && ! Auth::user()?->isSuperAdmin()) {
                abort(409, 'Laporan sedang diedit oleh pengguna lain. Coba lagi nanti.');
            }
        }
    }

    public function gateSubmittedEditView(ReportTypeConfig $config, Model $report): ?RedirectResponse
    {
        if (! $this->reportIsSubmitted($report) || Auth::user()?->isReadOnly()) {
            return null;
        }

        if ($report->editing_user_id
            && $report->editing_at
            && $report->editing_at->lt(now()->subMinutes(30))) {
            $report->unlockEditing();
        }

        if ($report->editing_snapshot) {
            return null;
        }

        return redirect("/{$config->prefix}")
            ->with('warning', 'Laporan sudah disubmit. Untuk mengubah, buka detail laporan lalu tekan tombol Edit.');
    }

    public function authorizeUpdateInfo(ReportTypeConfig $config, $id): void
    {
        $this->authorizeWrite();
        $modelClass = $config->modelClass;
        $report = $modelClass::withoutGlobalScope('no_pairing')->findOrFail($id);
        $this->authorizeReport($report);
    }

    public function authorizeReportAndWrite(ReportTypeConfig $config, $id): void
    {
        $report = $this->findReportOrFail($config, $id);
        $this->authorizeWrite($report);
    }

    public function authorizeQueueWhatsApp(ReportTypeConfig $config, int $id, User $user): void
    {
        $this->authorizeWrite();
        $modelClass = $config->modelClass;
        $report = $modelClass::with('gerai', 'user')->findOrFail($id);
        $this->authorizeReport($report);
        abort_unless($report->user_id === $user->id || $user->isAdmin(), 403);
    }

    public function authorizeEvaluasiWrite($id): void
    {
        $report = EvaluasiReport::findOrFail($id);
        $this->authorizeReport($report);
        $this->authorizeWrite();
    }
}
