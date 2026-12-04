<?php

namespace App\Models;

use App\Models\Concerns\HasPhoneNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Gerai extends Model
{
    use HasPhoneNumber, SoftDeletes;

    protected $fillable = ['kode_gerai', 'nama_gerai', 'franchisee', 'user_franchisee', 'kategori_gerai', 'jumlah_karyawan', 'alamat', 'email', 'no_telepon', 'opening_at', 'nama_kota', 'area', 'lokasi', 'google_maps_url', 'latitude', 'longitude', 'is_active', 'closed_at'];

    protected $hidden = ['public_token'];

    protected function casts(): array
    {
        return [
            'opening_at' => 'date:Y-m-d',
            'closed_at' => 'date:Y-m-d',
            'jumlah_karyawan' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function setKodeGeraiAttribute($value): void
    {
        $this->attributes['kode_gerai'] = strtoupper(trim((string) $value));
    }

    protected static function booted(): void
    {
        static::creating(function (Gerai $gerai) {
            if (! $gerai->public_token) {
                do {
                    $gerai->public_token = Str::random(48);
                } while (static::withTrashed()->where('public_token', $gerai->public_token)->exists());
            }
        });
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
