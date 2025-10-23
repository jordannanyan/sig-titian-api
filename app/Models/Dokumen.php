<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Dokumen extends Model
{
    protected $table = 'dokumen';
    public $timestamps = false; // pakai uploaded_at
    protected $fillable = ['objek_type','objek_id','nama_file','jenis','path','uploaded_by','uploaded_at'];

    // Helper relasi manual
    public function jembatan()
    {
        return $this->belongsTo(Jembatan::class, 'objek_id')->where('objek_type','jembatan');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
