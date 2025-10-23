<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class DashboardOperatorController extends Controller
{
    public function stats()
    {
        return [
            'jembatan_total' => DB::table('jembatan')->count(),
            'monitoring_total' => DB::table('monitoring')->count(),
            'monitoring_30h_terakhir' => DB::table('monitoring')
                ->where('tanggal', '>=', now()->subDays(30)->toDateString())->count(),
        ];
    }
}
