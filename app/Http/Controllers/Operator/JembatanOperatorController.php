<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Jembatan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class JembatanOperatorController extends Controller
{
    public function store(Request $r)
    {
        $v = Validator::make($r->all(), [
            'kode'          => 'required|string|max:50|unique:jembatan,kode',
            'nama'          => 'required|string|max:200',
            'tipe'          => 'required|in:gantung,gelagar,pelengkung,box,lain',
            'kondisi'       => 'required|in:baik,sedang,rusak',

            // tambahan field (opsional)
            'panjang_m'     => 'nullable|numeric',
            'lebar_m'       => 'nullable|numeric',
            'material'      => 'nullable|string|max:120',
            'tahun_bangun'  => 'nullable|integer',
            'sungai'        => 'nullable|string|max:150',

            // lokasi (opsional)
            'kecamatan_id'  => 'nullable|integer|exists:kecamatan,id',
            'kelurahan_id'  => 'nullable|integer|exists:kelurahan,id',
        ]);
        if ($v->fails()) {
            return response()->json(['errors' => $v->errors()], 422);
        }

        $data = $v->validated();

        // placeholder geometry (hindari NOT NULL & index masalah)
        $placeholder = DB::raw("ST_GeomFromText('LINESTRING(0 0, 0 0)', 4326)");

        $j = new Jembatan($data);
        $j->geom = $placeholder;
        $j->save();

        // hanya kirim kolom yang diminta
        $out = $j->only([
            'id','kode','nama','tipe','kondisi',
            'panjang_m','lebar_m','material','tahun_bangun','sungai',
        ]);

        return response()->json($out, 201);
    }

    public function update($id, Request $r)
    {
        $j = Jembatan::findOrFail($id);

        $v = Validator::make($r->all(), [
            'kode'          => 'sometimes|string|max:50|unique:jembatan,kode,' . $id,
            'nama'          => 'sometimes|string|max:200',
            'tipe'          => 'sometimes|in:gantung,gelagar,pelengkung,box,lain',
            'kondisi'       => 'sometimes|in:baik,sedang,rusak',

            // tambahan field (opsional)
            'panjang_m'     => 'sometimes|nullable|numeric',
            'lebar_m'       => 'sometimes|nullable|numeric',
            'material'      => 'sometimes|nullable|string|max:120',
            'tahun_bangun'  => 'sometimes|nullable|integer',
            'sungai'        => 'sometimes|nullable|string|max:150',

            // lokasi (opsional)
            'kecamatan_id'  => 'sometimes|nullable|integer|exists:kecamatan,id',
            'kelurahan_id'  => 'sometimes|nullable|integer|exists:kelurahan,id',
        ]);
        if ($v->fails()) {
            return response()->json(['errors' => $v->errors()], 422);
        }

        $data = $v->validated();

        // isi & simpan (jangan sentuh geom di sini)
        $j->fill($data);
        $j->save();

        // hanya kirim kolom yang diminta
        $out = $j->only([
            'id','kode','nama','tipe','kondisi',
            'panjang_m','lebar_m','material','tahun_bangun','sungai',
        ]);

        return response()->json($out);
    }

    public function destroy($id)
    {
        $j = Jembatan::findOrFail($id);
        $j->delete();
        return response()->json(['deleted' => true]);
    }

    // Set geometri dari WKT LINESTRING (SRID 4326)
    public function setGeomWkt($id, Request $r)
    {
        $r->validate(['wkt' => 'required|string']); // 'LINESTRING(lng lat, lng lat, ...)'
        $j = Jembatan::findOrFail($id);
        $j->setGeomFromWkt($r->wkt, 4326);
        return response()->json(['ok' => true]);
    }

    // Set geometri dari array koordinat [ [lat,lng], [lat,lng], ... ]
    public function setGeomCoords($id, Request $r)
    {
        $r->validate(['coords' => 'required|array|min:2']);
        $pairs = array_map(function ($p) {
            if (!is_array($p) || count($p) < 2) return null;
            [$lat, $lng] = [$p[0], $p[1]];
            return $lng.' '.$lat; // WKT = lng lat
        }, $r->coords);
        $pairs = array_filter($pairs);
        if (count($pairs) < 2) {
            return response()->json(['message' => 'Min 2 titik'], 422);
        }

        $wkt = 'LINESTRING('.implode(',', $pairs).')';
        $j = Jembatan::findOrFail($id);
        $j->setGeomFromWkt($wkt, 4326);

        return response()->json(['ok' => true, 'wkt' => $wkt]);
    }
}
