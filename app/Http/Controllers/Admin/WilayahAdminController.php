<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WilayahAdminController extends Controller
{
    /** GET /admin/wilayah/kecamatan?bbox=minLng,minLat,maxLng,maxLat&q=menteng */
    public function listKecamatan(Request $r)
    {
        $q = Kecamatan::query()
            ->select('id','nama')
            ->selectGeoJson()     // adds geojson + wkt
            ->orderBy('nama');

        if ($r->filled('q')) {
            $q->where('nama','like','%'.$r->q.'%');
        }

        if ($r->filled('bbox')) {
            [$minLng,$minLat,$maxLng,$maxLat] = $this->parseBbox($r->bbox);
            $q->whereRaw("ST_Intersects(geom, ST_GeomFromText(?, 4326))", [
                "POLYGON(($minLng $minLat, $maxLng $minLat, $maxLng $maxLat, $minLng $maxLat, $minLng $minLat))"
            ]);
        }

        return $q->get();
    }

    /** POST { nama } */
    public function storeKecamatan(Request $r)
    {
        $data = $r->validate(['nama'=>'required|string|max:150']);

        // Placeholder polygon (ring tertutup, 5 titik; kecil di dekat 0,0)
        $poly = "POLYGON((0 0, 0.0001 0, 0.0001 0.0001, 0 0.0001, 0 0))";

        $k = new Kecamatan($data);
        $k->geom = DB::raw("ST_GeomFromText('$poly', 4326)");
        $k->save();

        // Reload with projections so FE langsung dapat geojson/wkt
        $row = Kecamatan::query()
            ->select('id','nama')
            ->selectGeoJson()
            ->findOrFail($k->id);

        return response()->json($row, 201);
    }

    /** POST { wkt: "POLYGON(...)" } */
    public function setGeomKecamatanWkt($id, Request $r)
    {
        $wkt = $this->validatePolygonWkt($r);

        $k = Kecamatan::findOrFail($id);
        $k->setGeomFromWkt($wkt, 4326);

        return ['ok'=>true];
    }

    /** GET /admin/wilayah/kelurahan?kecamatan_id=1&bbox=...&q=... */
    public function listKelurahan(Request $r)
    {
        $q = Kelurahan::query()
            ->select('id','kecamatan_id','nama')
            ->selectGeoJson()
            ->orderBy('nama');

        if ($r->filled('kecamatan_id')) {
            // avoid Laravel 11-only integer() helper for max compat
            $q->where('kecamatan_id', (int) $r->input('kecamatan_id'));
        }
        if ($r->filled('q')) {
            $q->where('nama','like','%'.$r->q.'%');
        }
        if ($r->filled('bbox')) {
            [$minLng,$minLat,$maxLng,$maxLat] = $this->parseBbox($r->bbox);
            $q->whereRaw("ST_Intersects(geom, ST_GeomFromText(?, 4326))", [
                "POLYGON(($minLng $minLat, $maxLng $minLat, $maxLng $maxLat, $minLng $maxLat, $minLng $minLat))"
            ]);
        }

        return $q->get();
    }

    /** POST { kecamatan_id, nama } */
    public function storeKelurahan(Request $r)
    {
        $data = $r->validate([
            'kecamatan_id'=>'required|integer|exists:kecamatan,id',
            'nama'=>'required|string|max:150'
        ]);

        // Placeholder polygon (valid ring)
        $poly = "POLYGON((0 0, 0.0001 0, 0.0001 0.0001, 0 0.0001, 0 0))";

        $kel = new Kelurahan($data);
        $kel->geom = DB::raw("ST_GeomFromText('$poly', 4326)");
        $kel->save();

        $row = Kelurahan::query()
            ->select('id','kecamatan_id','nama')
            ->selectGeoJson()
            ->findOrFail($kel->id);

        return response()->json($row, 201);
    }

    /** POST { wkt: "POLYGON(...)" } */
    public function setGeomKelurahanWkt($id, Request $r)
    {
        $wkt = $this->validatePolygonWkt($r);
        $kel = Kelurahan::findOrFail($id);
        $kel->setGeomFromWkt($wkt, 4326);
        return ['ok'=>true];
    }

    /** -------- Helpers -------- */

    private function parseBbox(string $bbox): array
    {
        $parts = array_map('trim', explode(',', $bbox));
        if (count($parts) !== 4) {
            abort(422, 'bbox harus "minLng,minLat,maxLng,maxLat"');
        }
        [$minLng,$minLat,$maxLng,$maxLat] = $parts;
        return [floatval($minLng), floatval($minLat), floatval($maxLng), floatval($maxLat)];
    }

    private function validatePolygonWkt(Request $r): string
    {
        $data = $r->validate(['wkt'=>'required|string']);
        $wkt = trim($data['wkt']);

        if (stripos($wkt, 'POLYGON(') !== 0) {
            abort(422, 'WKT harus POLYGON(...)');
        }
        try {
            // Let the DB do full validation
            DB::selectOne("SELECT ST_AsText(ST_GeomFromText(?, 4326)) AS w", [$wkt]);
        } catch (\Throwable $e) {
            abort(422, 'WKT tidak valid / tidak dapat diparse: '.$e->getMessage());
        }
        return $wkt;
    }
}
