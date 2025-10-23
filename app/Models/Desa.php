<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\HasGeometry;

class Desa extends Model
{
    use HasGeometry;

    protected $table = 'desa';
    public $timestamps = false;
    protected $fillable = ['kelurahan_id','nama'];

    public function kelurahan()
    {
        return $this->belongsTo(Kelurahan::class, 'kelurahan_id');
    }
}
