<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TemuanGeraiBlock extends Model
{
    protected $fillable = [
        'reportable_type', 'reportable_id', 'user_id',
        'keterangan', 'sort_order',
    ];

    public function reportable()
    {
        return $this->morphTo();
    }

    public function photos()
    {
        return $this->hasMany(TemuanGeraiPhoto::class, 'block_id')->orderBy('sort_order')->orderBy('id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function deleteFiles(): void
    {
        foreach ($this->photos as $photo) {
            $photo->deleteFile();
        }
    }

    protected static function booted(): void
    {
        static::deleting(function (TemuanGeraiBlock $block) {
            $block->load('photos');
            $paths = $block->photos->pluck('foto')->filter()->values()->all();
            if ($paths) {
                DB::afterCommit(fn () => Storage::delete($paths));
            }
        });
    }
}
