<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use App\Models\Concerns\HasGeometry;

class Jembatan extends Model
{
    use HasGeometry;

    protected $table = 'jembatan';
    public $timestamps = true;

    /** 
     * Penting:
     * - Hapus 'geom' dari $fillable (assignment langsung $j->geom = DB::raw(...) tetap boleh)
     * - Sembunyikan kolom 'geom' agar tidak ikut di-JSON (menghindari Malformed UTF-8)
     */
    protected $fillable = [
        'kode','nama','tipe','kondisi','panjang_m','lebar_m','material',
        'tahun_bangun','sungai','kecamatan_id','kelurahan_id'
    ];

    protected $hidden = ['geom'];

    // ===== Relasi =====
    public function kecamatan()
    {
        return $this->belongsTo(Kecamatan::class, 'kecamatan_id');
    }

    public function kelurahan()
    {
        return $this->belongsTo(Kelurahan::class, 'kelurahan_id');
    }

    public function monitoring()
    {
        return $this->hasMany(Monitoring::class, 'jembatan_id');
    }

    public function dokumen()
    {
        return $this->hasMany(Dokumen::class, 'objek_id')->where('objek_type','jembatan');
    }

    // ===== Scopes =====
    public function scopeKondisi($q, string $kondisi)
    {
        return $q->where('kondisi', $kondisi);
    }

    public function scopeWilayah($q, ?int $kecamatanId = null, ?int $kelurahanId = null)
    {
        if ($kecamatanId) $q->where('kecamatan_id', $kecamatanId);
        if ($kelurahanId) $q->where('kelurahan_id', $kelurahanId);
        return $q;
    }

    /**
     * Tambahkan kolom GeoJSON (UTF-8 aman) saat perlu mengirim geometri.
     * Contoh pakai:
     *   Jembatan::select('id','kode','nama')->selectGeoJson()->get();
     *   Jembatan::select(...)->selectGeoJson()->paginate(20);
     */
    public function scopeSelectGeoJson($q)
    {
        return $q->addSelect(DB::raw('ST_AsGeoJSON(geom) as geom_json'));
    }
}
