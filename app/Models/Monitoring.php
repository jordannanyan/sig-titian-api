<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Monitoring extends Model
{
    protected $table = 'monitoring';
    public $timestamps = true;

    protected $fillable = [
        'jembatan_id','tanggal','kondisi','catatan','petugas_id','lampiran_json'
    ];

    protected $casts = [
        'tanggal' => 'date',
        'lampiran_json' => 'array',
    ];

    public function jembatan()
    {
        return $this->belongsTo(Jembatan::class, 'jembatan_id');
    }

    public function petugas()
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }
}
