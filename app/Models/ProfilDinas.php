<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProfilDinas extends Model
{
    protected $table = 'profil_dinas';
    public $timestamps = false; // hanya updated_at
    protected $fillable = ['sambutan','tentang','layanan_json','kontak_json','foto_kabid_path','updated_by','updated_at'];

    protected $casts = [
        'layanan_json' => 'array',
        'kontak_json'  => 'array',
        'updated_at'   => 'datetime',
    ];

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
