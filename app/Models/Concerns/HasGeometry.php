<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\DB;

trait HasGeometry
{
    /**
     * Ambil GeoJSON geometry kolom `geom` (menghasilkan array associative).
     * Gunakan: $model->geom_geojson()
     */
    public function geom_geojson(): ?array
    {
        $row = DB::selectOne("SELECT ST_AsGeoJSON(geom) AS g FROM {$this->getTable()} WHERE id = ?", [$this->id]);
        return $row && $row->g ? json_decode($row->g, true) : null;
    }

    /**
     * Setter geometry dari WKT + SRID 4326. Contoh:
     * $model->setGeomFromWkt('LINESTRING(113.9 -2.2, 113.91 -2.205)');
     */
    public function setGeomFromWkt(string $wkt, int $srid = 4326): void
    {
        DB::statement("UPDATE {$this->getTable()} SET geom = ST_GeomFromText(?, ?) WHERE id = ?", [$wkt, $srid, $this->id]);
    }

    /**
     * Scope untuk memilih GeoJSON sebagai kolom virtual `geom_json`.
     * Gunakan: Model::select('*')->selectGeoJson()->get();
     */
    public function scopeSelectGeoJson($query, string $as = 'geom_json')
    {
        return $query->addSelect(DB::raw("ST_AsGeoJSON(geom) AS {$as}"));
    }
}
