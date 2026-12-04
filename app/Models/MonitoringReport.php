<?php

namespace App\Models;

use App\Models\Concerns\Reportable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MonitoringReport extends Model
{
    use Reportable;

    protected $fillable = [
        'sync_uuid',
        'gerai_id', 'user_id', 'petugas_name', 'type', 'location', 'nilai', 'grade', 'periode_label',
        'checkin_at', 'submit_at', 'is_pairing', 'wa_sent_at', 'tz_offset',
        'editing_user_id', 'editing_at', 'editing_snapshot',
        'major', 'minor', 'peringatan_awal',
        'ttd_petugas', 'ttd_pimpinan',
        'penjelasan_isi', 'penjelasan_isi_3',
        'pengawas', 'rata_rata_aj', 'tds', 'mesin_ozon', 'note',
        'kondisi_cat', 'kondisi_awning', 'kondisi_vinyl', 'kondisi_stiker_kaca',
        'sync_uuid', 'synced_at', 'primary_report_id', 'sync_error',
    ];
    protected $casts = [
        'checkin_at' => 'datetime',
        'submit_at' => 'datetime',
        'editing_at' => 'datetime',
        'synced_at' => 'datetime',
        'editing_snapshot' => 'array',
        'is_pairing' => 'boolean',
        'penjelasan_isi' => 'array',
        'penjelasan_isi_3' => 'array',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('no_pairing', function (Builder $query) {
            $query->where('is_pairing', false);
        });
    }

    public static function findWithPairing($id)
    {
        return static::withoutGlobalScope('no_pairing')->find($id);
    }
}
