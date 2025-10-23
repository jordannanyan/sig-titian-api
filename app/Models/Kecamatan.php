<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\HasGeometry;

class Kecamatan extends Model
{
    use HasGeometry;

    protected $table = 'kecamatan';
    public $timestamps = true;
    protected $fillable = ['nama','geom'];

    public function kelurahan()
    {
        return $this->hasMany(Kelurahan::class, 'kecamatan_id');
    }

    public function jembatan()
    {
        return $this->hasMany(Jembatan::class, 'kecamatan_id');
    }
}
