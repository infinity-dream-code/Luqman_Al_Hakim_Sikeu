<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class mst_tagihan extends Model
{
    protected $connection = "DATA_MYSQL";

    protected $table = "mst_tagihan";

    protected $primaryKey = "urut";

    public $timestamps = false;

    public $incrementing = false;

    protected $fillable = [
        "tagihan",
    ];

    /** Urutan aman tanpa kolom `kode` (tidak ada di schema Luqman Al Hakim). */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('urut');
    }
}
