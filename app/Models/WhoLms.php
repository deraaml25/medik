<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhoLms extends Model
{
    protected $table = 'who_lms';

    protected $fillable = [
        'indikator',
        'jenis_kelamin',
        'usia_atau_panjang',
        'L',
        'M',
        'S',
        'sd3neg',
        'sd2neg',
        'sd1neg',
        'sd0',
        'sd1',
        'sd2',
        'sd3',
    ];

    protected function casts(): array
    {
        return [
            'usia_atau_panjang' => 'float',
            'L' => 'float',
            'M' => 'float',
            'S' => 'float',
            'sd3neg' => 'float',
            'sd2neg' => 'float',
            'sd1neg' => 'float',
            'sd0' => 'float',
            'sd1' => 'float',
            'sd2' => 'float',
            'sd3' => 'float',
        ];
    }
}
