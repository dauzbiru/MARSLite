<?php

namespace App\Models\Concerns;

use App\Models\Result;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

trait Reportable
{
    const GRADE_A_THRESHOLD = 990;
    const GRADE_B_THRESHOLD = 975;
    const GRADE_C_THRESHOLD = 925;
    const GRADE_D_THRESHOLD = 900;

    public static function gradeFromScore(float $score): string
    {
        $bulat = round($score);
        if ($bulat >= self::GRADE_A_THRESHOLD) return 'A';
        if ($bulat >= self::GRADE_B_THRESHOLD) return 'B';
        if ($bulat >= self::GRADE_C_THRESHOLD) return 'C';
        if ($bulat >= self::GRADE_D_THRESHOLD) return 'D';
        return 'E';
    }

    public static function gradeTextClass(?string $grade): string
    {
        return match ($grade) {
            'A' => 'text-green-600',
            'B' => 'text-blue-600',
            'C' => 'text-yellow-600',
            'D' => 'text-orange-500',
            'E' => 'text-red-600',
            default => '',
        };
    }

    public function routePrefix(string $default = 'monitoring'): string
    {
        return match (class_basename($this)) {
            'PraMonitoringReport' => 'pra-monitoring',
            'ReMonitoringReport' => 're-monitoring',
            'EvaluasiReport' => 'evaluasi',
            default => $default,
        };
    }

    protected static function bootReportable(): void
    {
        static::creating(function ($report) {
            if (empty($report->sync_uuid)) {
                $report->sync_uuid = (string) Str::uuid();
            }
            if (empty($report->petugas_name) && $report->user_id) {
                $report->petugas_name = $report->user?->name;
            }
        });

        static::deleting(function ($report) {
            $ttdPaths = array_filter([$report->ttd_petugas, $report->ttd_pimpinan]);
            if ($ttdPaths) {
                DB::afterCommit(fn () => Storage::disk('public')->delete(array_values($ttdPaths)));
            }

            foreach ($report->temuanGeraiBlocks as $block) {
                $block->delete();
            }

            \Illuminate\Support\Facades\Cache::forget('notification.pending.all');
            \Illuminate\Support\Facades\Cache::forget('notification.pending.user.' . $report->user_id);
            \Illuminate\Support\Facades\Cache::forget('notification.pending.user.' . Auth::id());
        });
    }

    public function results()
    {
        return $this->morphMany(Result::class, 'reportable');
    }

    public function temuanGeraiBlocks()
    {
        return $this->morphMany(\App\Models\TemuanGeraiBlock::class, 'reportable')->orderBy('sort_order')->orderBy('id');
    }

    public function gerai()
    {
        return $this->belongsTo(\App\Models\Gerai::class)->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function getPetugasDisplayAttribute(): string
    {
        return $this->petugas_name ?: ($this->user?->name ?? '-');
    }

    public function editingUser()
    {
        return $this->belongsTo(\App\Models\User::class, 'editing_user_id');
    }

    public function isLocked(): bool
    {
        if (!$this->editing_user_id) {
            return false;
        }
        if ($this->editing_user_id === Auth::id()) {
            return false;
        }
        // Kunci kedaluwarsa setelah 30 menit agar laporan tidak terkunci selamanya.
        if ($this->editing_at && $this->editing_at->lt(now()->subMinutes(30))) {
            return false;
        }
        return true;
    }

    public function lockForEditing(array $snapshot): void
    {
        $this->update([
            'editing_user_id' => Auth::id(),
            'editing_at' => now(),
            'editing_snapshot' => $snapshot,
        ]);
        $this->clearNotificationCache();
    }

    public function unlockEditing(): void
    {
        $this->update([
            'editing_user_id' => null,
            'editing_at' => null,
            'editing_snapshot' => null,
        ]);
        $this->clearNotificationCache();
    }

    protected function clearNotificationCache(): void
    {
        \Illuminate\Support\Facades\Cache::forget('notification.pending.all');
        \Illuminate\Support\Facades\Cache::forget('notification.pending.user.' . Auth::id());
    }
}
