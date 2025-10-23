<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class GeometryValidationController extends Controller
{
    // POST /api/operator/validate/linestring
    public function validateLine(Request $r)
    {
        $r->validate(['coords' => 'required|array|min:2']);
        $errors = [];

        // angka & rentang lat/lng
        foreach ($r->coords as $i => $p) {
            if (!is_array($p) || count($p) < 2) { $errors[]="[$i] format salah"; continue; }
            [$lat,$lng] = $p;
            if (!is_numeric($lat) || !is_numeric($lng)) $errors[]="[$i] bukan angka";
            if ($lat < -90 || $lat > 90) $errors[]="[$i] lat out of range";
            if ($lng < -180 || $lng > 180) $errors[]="[$i] lng out of range";
        }

        // (opsional) batasi ke bbox Palangka Raya
        // $bbox = ['minLng'=>113.7,'minLat'=>-2.5,'maxLng'=>114.1,'maxLat'=>-2.1];
        // cek semua titik di dalam bbox…

        return $errors ? response()->json(['valid'=>false,'errors'=>$errors], 422)
                       : response()->json(['valid'=>true]);
    }
}
