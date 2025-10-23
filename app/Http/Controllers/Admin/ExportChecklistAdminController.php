<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExportChecklistAdminController extends Controller
{
    // whitelist kolom yang boleh diekspor
    private array $allowedJembatan = [
        'id','kode','nama','tipe','kondisi','panjang_m','lebar_m','material',
        'tahun_bangun','sungai','kecamatan_id','kelurahan_id','created_at','updated_at'
        // NB: 'geom' sengaja tidak diekspor default
    ];

    private array $allowedMonitoring = [
        'id','jembatan_id','tanggal','kondisi','catatan','petugas_id',
        'created_at','updated_at'
        // 'lampiran_json' biasanya tidak diekspor ke XLS/PDF
    ];

    public function getPolicy()
    {
        $row = DB::table('export_policy')->where('id',1)->first();

        $defaultJ = ['kode','nama','tipe','kondisi','panjang_m','tahun_bangun','kecamatan_id','kelurahan_id'];
        $defaultM = ['jembatan_id','tanggal','kondisi','catatan','petugas_id'];

        return response()->json([
            'jembatan_fields'   => $row ? json_decode($row->jembatan_fields, true)   : $defaultJ,
            'monitoring_fields' => $row ? json_decode($row->monitoring_fields, true) : $defaultM,
            'allowed' => [
                'jembatan'   => $this->allowedJembatan,
                'monitoring' => $this->allowedMonitoring,
            ]
        ]);
    }

    public function setPolicy(Request $r)
    {
        $data = $r->validate([
            'jembatan_fields'   => 'required|array',
            'monitoring_fields' => 'required|array',
        ]);

        // sanitasi terhadap whitelist
        $jf = array_values(array_intersect($data['jembatan_fields'],   $this->allowedJembatan));
        $mf = array_values(array_intersect($data['monitoring_fields'], $this->allowedMonitoring));

        DB::table('export_policy')->updateOrInsert(
            ['id' => 1],
            [
                'jembatan_fields'   => json_encode($jf, JSON_UNESCAPED_UNICODE),
                'monitoring_fields' => json_encode($mf, JSON_UNESCAPED_UNICODE),
                'updated_at'        => now(),
            ]
        );

        return response()->json(['ok'=>true, 'jembatan_fields'=>$jf, 'monitoring_fields'=>$mf]);
    }
}
