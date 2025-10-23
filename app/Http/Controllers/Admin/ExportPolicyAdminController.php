<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ExportPolicyAdminController extends Controller
{
    private const CACHE_KEY = 'export_policy';
    private const CACHE_TTL_DAYS = 7;

    /** Whitelist format ekspor yang diizinkan */
    private array $allowedFormats = ['xlsx','pdf'];

    /** Default policy bila cache kosong */
    private function defaultPolicy(): array
    {
        // Coba ambil default checklist dari DB export_policy (id=1) jika ada
        $defaultChecklist = ['kode','nama','kondisi','panjang_m','lebar_m'];
        try {
            if (DB::getSchemaBuilder()->hasTable('export_policy')) {
                $row = DB::table('export_policy')->where('id', 1)->first();
                if ($row) {
                    $jembatan = json_decode($row->jembatan_fields ?? '[]', true) ?: [];
                    // pakai jembatan_fields utk default_checklist jika ada
                    if (!empty($jembatan)) {
                        $defaultChecklist = $jembatan;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Diamkan saja: fallback ke defaultChecklist statis
        }

        return [
            'max_rows'            => 20000,
            'allow_formats'       => ['xlsx','pdf'],
            'rate_limit_per_hour' => 20,
            'default_checklist'   => $defaultChecklist,
        ];
    }

    public function getPolicy()
    {
        return Cache::remember(self::CACHE_KEY, now()->addDays(self::CACHE_TTL_DAYS), function () {
            return $this->defaultPolicy();
        });
    }

    public function setPolicy(Request $r)
    {
        $data = $r->validate([
            'max_rows'            => 'sometimes|integer|min:1000|max:1000000',
            'allow_formats'       => 'sometimes|array|min:1',
            'allow_formats.*'     => 'in:xlsx,pdf',     // whitelist format
            'rate_limit_per_hour' => 'sometimes|integer|min:1|max:10000',
            'default_checklist'   => 'sometimes|array|min:1',
            'default_checklist.*' => 'string|max:100',
        ]);

        // Start dari policy yang ada (atau default), lalu override field yang dikirim
        $current = $this->getPolicy();
        $policy  = array_merge($current, $data);

        // Pastikan allow_formats tetap subset whitelist
        if (isset($policy['allow_formats'])) {
            $policy['allow_formats'] = array_values(array_intersect(
                $policy['allow_formats'],
                $this->allowedFormats
            ));
            if (empty($policy['allow_formats'])) {
                $policy['allow_formats'] = $this->allowedFormats;
            }
        }

        Cache::put(self::CACHE_KEY, $policy, now()->addDays(self::CACHE_TTL_DAYS));

        return response()->json($policy);
    }
}
