<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\Jembatan;
use Illuminate\Http\Request;

class JembatanViewerController extends Controller
{
    /**
     * GET /api/viewer/jembatan
     * Query:
     *  - s            : keyword (nama atau kode)
     *  - kondisi      : baik/sedang/rusak
     *  - kecamatan_id : int
     *  - kelurahan_id : int
     *  - with_wilayah : 1 = include relasi nama kec/kel
     *  - with_geom    : 1 = sertakan geometry (GeoJSON) per item (default: tidak)
     *  - as           : "featurecollection" => kembalikan GeoJSON FeatureCollection (data halaman aktif)
     */
    public function index(Request $req)
    {
        $q = Jembatan::query()->select(
            'id','kode','nama','kondisi',
            'kecamatan_id','kelurahan_id',
            'panjang_m','lebar_m'
        );

        // filter existing
        if ($req->filled('kondisi'))      $q->where('kondisi', $req->kondisi);
        if ($req->filled('kecamatan_id')) $q->where('kecamatan_id', $req->kecamatan_id);
        if ($req->filled('kelurahan_id')) $q->where('kelurahan_id', $req->kelurahan_id);

        // 🔎 cari di nama atau kode
        if ($req->filled('s')) {
            $s = trim($req->s);
            $q->where(function ($qq) use ($s) {
                $qq->where('nama','like','%'.$s.'%')
                   ->orWhere('kode','like','%'.$s.'%');
            });
        }

        // include nama wilayah (opsional)
        if ($req->boolean('with_wilayah')) {
            $q->with([
                'kecamatan:id,nama',
                'kelurahan:id,nama',
            ]);
        }

        // info ketersediaan geometri
        $q->selectRaw('IF(geom IS NULL, 0, 1) as has_geom');

        // apabila diminta dengan geometry, ambil via ST_AsGeoJSON
        $withGeom = $req->boolean('with_geom');
        if ($withGeom) {
            $q->selectRaw('ST_AsGeoJSON(geom) AS geom_json');
        }

        // paginate
        $page = $q->orderBy('nama')->paginate(20);

        // jika minta FeatureCollection
        if ($req->get('as') === 'featurecollection') {
            // rakit features dari item halaman aktif
            $features = [];
            foreach ($page->items() as $r) {
                $geom = null;
                if ($withGeom && !empty($r->geom_json)) {
                    $geom = json_decode($r->geom_json, true);
                }
                $features[] = [
                    'type' => 'Feature',
                    'properties' => [
                        'id'           => (int) $r->id,
                        'kode'         => $r->kode,
                        'nama'         => $r->nama,
                        'kondisi'      => $r->kondisi,
                        'kecamatan_id' => $r->kecamatan_id,
                        'kelurahan_id' => $r->kelurahan_id,
                        'panjang_m'    => $r->panjang_m,
                        'lebar_m'      => $r->lebar_m,
                        'has_geom'     => (int) $r->has_geom,
                        // jika with_wilayah=1, ikutkan nama
                        'kecamatan'    => $r->relationLoaded('kecamatan') ? ($r->kecamatan->nama ?? null) : null,
                        'kelurahan'    => $r->relationLoaded('kelurahan') ? ($r->kelurahan->nama ?? null) : null,
                    ],
                    'geometry' => $geom,
                ];
            }

            // ikutkan meta paginasi ringan
            return response()->json([
                'type'     => 'FeatureCollection',
                'features' => $features,
                'meta'     => [
                    'current_page' => $page->currentPage(),
                    'per_page'     => $page->perPage(),
                    'total'        => $page->total(),
                    'last_page'    => $page->lastPage(),
                ],
            ], 200, [], JSON_UNESCAPED_UNICODE);
        }

        // default: bentuk lama, tetapi jika with_geom=1, sertakan geom ter-decode
        if ($withGeom) {
            $page->getCollection()->transform(function ($r) {
                $r->geom = $r->geom_json ? json_decode($r->geom_json, true) : null;
                unset($r->geom_json);
                return $r;
            });
        }

        return response()->json($page, 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * GET /api/viewer/jembatan/{id}
     * Query:
     *  - as=feature  => responkan 1 Feature GeoJSON (properties+geometry)
     *  - with_wilayah=1 => include nama kec/kel
     */
    public function show($id, Request $req)
    {
        $q = Jembatan::query()
            ->select(
                'id','kode','nama','kondisi','tipe','material',
                'tahun_bangun','sungai','kecamatan_id','kelurahan_id'
            )
            ->selectRaw('ST_AsGeoJSON(geom) AS geom_json');

        if ($req->boolean('with_wilayah')) {
            $q->with(['kecamatan:id,nama','kelurahan:id,nama']);
        }

        $j = $q->findOrFail($id);

        $geom = $j->geom_json ? json_decode($j->geom_json, true) : null;

        if ($req->get('as') === 'feature') {
            return response()->json([
                'type' => 'Feature',
                'properties' => [
                    'id'            => $j->id,
                    'kode'          => $j->kode,
                    'nama'          => $j->nama,
                    'kondisi'       => $j->kondisi,
                    'tipe'          => $j->tipe,
                    'material'      => $j->material,
                    'tahun_bangun'  => $j->tahun_bangun,
                    'sungai'        => $j->sungai,
                    'kecamatan_id'  => $j->kecamatan_id,
                    'kelurahan_id'  => $j->kelurahan_id,
                    'kecamatan'     => $j->relationLoaded('kecamatan') ? ($j->kecamatan->nama ?? null) : null,
                    'kelurahan'     => $j->relationLoaded('kelurahan') ? ($j->kelurahan->nama ?? null) : null,
                ],
                'geometry' => $geom,
            ], 200, [], JSON_UNESCAPED_UNICODE);
        }

        // mode objek biasa (kompatibel lama) + tambah geom
        $obj = [
            'id'            => $j->id,
            'kode'          => $j->kode,
            'nama'          => $j->nama,
            'kondisi'       => $j->kondisi,
            'tipe'          => $j->tipe,
            'material'      => $j->material,
            'tahun_bangun'  => $j->tahun_bangun,
            'sungai'        => $j->sungai,
            'kecamatan_id'  => $j->kecamatan_id,
            'kelurahan_id'  => $j->kelurahan_id,
            'geom'          => $geom,
        ];

        if ($req->boolean('with_wilayah')) {
            $obj['kecamatan'] = $j->kecamatan?->nama;
            $obj['kelurahan'] = $j->kelurahan?->nama;
        }

        return response()->json($obj, 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * GET /api/viewer/jembatan/{id}/geo
     * return: GeoJSON Feature (properties ringkas + geometry)
     */
    public function geo($id)
    {
        $j = Jembatan::query()
            ->select('id','kode','nama','kondisi','kecamatan_id','kelurahan_id')
            ->selectRaw('ST_AsGeoJSON(geom) AS geom_json')
            ->findOrFail($id);

        return response()->json([
            'type' => 'Feature',
            'properties' => [
                'id'           => $j->id,
                'kode'         => $j->kode,
                'nama'         => $j->nama,
                'kondisi'      => $j->kondisi,
                'kecamatan_id' => $j->kecamatan_id,
                'kelurahan_id' => $j->kelurahan_id,
            ],
            'geometry' => $j->geom_json ? json_decode($j->geom_json, true) : null,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * GET /api/viewer/jembatan/{id}/extent
     * return: { bbox:[minLng,minLat,maxLng,maxLat], center:[lat,lng], has_geom:bool }
     */
    public function extent($id)
    {
        $j = Jembatan::query()
            ->select('id')
            ->selectRaw('ST_AsGeoJSON(geom) AS geom_json')
            ->findOrFail($id);

        $g = $j->geom_json ? json_decode($j->geom_json, true) : null;

        if (!$g || empty($g['type']) || empty($g['coordinates'])) {
            return response()->json([
                'has_geom' => false,
                'bbox' => null,
                'center' => null,
            ], 200, [], JSON_UNESCAPED_UNICODE);
        }

        // hitung bbox sederhana dari coordinates (LineString/Point yang umum)
        $coords = $g['type'] === 'LineString' ? $g['coordinates']
                 : ($g['type'] === 'Point' ? [$g['coordinates']] : []);

        $minLng = $minLat =  +INF;
        $maxLng = $maxLat =  -INF;
        foreach ($coords as $c) {
            if (!is_array($c) || count($c) < 2) continue;
            $lng = (float)$c[0];
            $lat = (float)$c[1];
            if ($lng < $minLng) $minLng = $lng;
            if ($lng > $maxLng) $maxLng = $lng;
            if ($lat < $minLat) $minLat = $lat;
            if ($lat > $maxLat) $maxLat = $lat;
        }

        if (!is_finite($minLng)) {
            return response()->json([
                'has_geom' => false,
                'bbox' => null,
                'center' => null,
            ], 200, [], JSON_UNESCAPED_UNICODE);
        }

        $centerLat = ($minLat + $maxLat) / 2;
        $centerLng = ($minLng + $maxLng) / 2;

        return response()->json([
            'has_geom' => true,
            'bbox'     => [$minLng, $minLat, $maxLng, $maxLat], // [minLng,minLat,maxLng,maxLat]
            'center'   => [$centerLat, $centerLng],             // [lat,lng]
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }
}
