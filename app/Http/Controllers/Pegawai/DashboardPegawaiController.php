<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class DashboardPegawaiController extends Controller
{
    public function stats()
    {
        $totalJembatan = DB::table('jembatan')->count();
        $byKondisi = DB::table('jembatan')
            ->select('kondisi', DB::raw('COUNT(*) as total'))
            ->groupBy('kondisi')->get();

        $monThisMonth = DB::table('monitoring')
            ->whereBetween('tanggal', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->count();

        return response()->json([
            'total_jembatan' => $totalJembatan,
            'jembatan_per_kondisi' => $byKondisi,
            'monitoring_bulan_ini' => $monThisMonth,
        ]);
    }
}
