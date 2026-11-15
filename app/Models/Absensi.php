<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
    protected $fillable = [
        'driver_id',
        'tipe',
        'tanggal',
        'waktu',
        'foto',
        'latitude',
        'longitude',
        'keterangan',
    ];

    protected $casts = [
        'tanggal'   => 'date',
        'latitude'  => 'float',
        'longitude' => 'float',
    ];

    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }
}
