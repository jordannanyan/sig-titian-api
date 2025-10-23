<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\HasGeometry;

class Kelurahan extends Model
{
    use HasGeometry;

    protected $table = 'kelurahan';
    public $timestamps = true;
    protected $fillable = ['kecamatan_id','nama', 'geom'];

    public function kecamatan()
    {
        return $this->belongsTo(Kecamatan::class, 'kecamatan_id');
    }

    public function desa()
    {
        return $this->hasMany(Desa::class, 'kelurahan_id');
    }

    public function jembatan()
    {
        return $this->hasMany(Jembatan::class, 'kelurahan_id');
    }
}
