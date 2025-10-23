<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReferenceAdminController extends Controller
{
    /** Default fallback bila tidak ada konfigurasi di DB */
    private array $defaults = [
        'jembatan_tipe'    => ['gantung','gelagar','pelengkung','box','lain'],
        'jembatan_kondisi' => ['baik','sedang','rusak'],
    ];

    public function all()
    {
        $cfg = null;
        try {
            if (DB::getSchemaBuilder()->hasTable('reference_config')) {
                $cfg = DB::table('reference_config')->where('id', 1)->first();
            }
        } catch (\Throwable $e) {
            // diamkan, fallback ke defaults
        }

        $overrideTipe    = $cfg? json_decode($cfg->tipe ?? '[]', true) : [];
        $overrideKondisi = $cfg? json_decode($cfg->kondisi ?? '[]', true) : [];

        return [
            'jembatan_tipe'    => !empty($overrideTipe)    ? array_values($overrideTipe)    : $this->defaults['jembatan_tipe'],
            'jembatan_kondisi' => !empty($overrideKondisi) ? array_values($overrideKondisi) : $this->defaults['jembatan_kondisi'],
            'source' => $cfg ? 'db' : 'default'
        ];
    }

    public function update(Request $r)
    {
        $data = $r->validate([
            'tipe'              => 'nullable|array|min:1',
            'tipe.*'            => 'string|max:50',
            'kondisi'           => 'nullable|array|min:1',
            'kondisi.*'         => 'string|max:50',
        ]);

        // Normalisasi & unique (case-insensitive)
        $tipe    = isset($data['tipe'])    ? $this->normalize($data['tipe'])    : [];
        $kondisi = isset($data['kondisi']) ? $this->normalize($data['kondisi']) : [];

        DB::table('reference_config')->updateOrInsert(
            ['id' => 1],
            [
                'tipe'       => json_encode($tipe, JSON_UNESCAPED_UNICODE),
                'kondisi'    => json_encode($kondisi, JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ]
        );

        return ['ok' => true, 'saved' => ['tipe'=>$tipe, 'kondisi'=>$kondisi]];
    }

    private function normalize(array $arr): array
    {
        // trim, huruf kecil, unik, buang string kosong
        $mapped = array_map(fn($s) => trim(mb_strtolower($s)), $arr);
        $mapped = array_filter($mapped, fn($s) => $s !== '');
        return array_values(array_unique($mapped));
    }
}
