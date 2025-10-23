<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class JembatanPublicController extends Controller
{
    // GeoJSON FeatureCollection untuk peta publik
    public function featureCollection()
    {
        $rows = DB::select("
            SELECT id, kode, nama, kondisi, ST_AsGeoJSON(geom) AS geom_json
            FROM jembatan
            WHERE geom IS NOT NULL
        ");

        $features = array_map(function($r){
            return [
                'type' => 'Feature',
                'properties' => [
                    'id' => (int)$r->id,
                    'kode' => $r->kode,
                    'nama' => $r->nama,
                    'kondisi' => $r->kondisi,
                ],
                'geometry' => json_decode($r->geom_json, true),
            ];
        }, $rows);

        return response()->json(['type'=>'FeatureCollection','features'=>$features]);
    }
}
