<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardAdminController extends Controller
{
    /**
     * Statistik untuk kartu & grafik dashboard admin.
     *
     * Query params (opsional):
     * - days: int (default 30)  -> range hari terakhir untuk agregasi monitoring
     * - date_from, date_to: YYYY-MM-DD (override 'days' jika diisi keduanya)
     * - kecamatan_id, kelurahan_id: filter wilayah (mempengaruhi jembatan & monitoring)
     * - include: csv  -> "tipe,trend" untuk menambah blok opsional
     *
     * Response:
     * - users_total, roles_total, jembatan_total
     * - jembatan_by_cond: [{kondisi, total}]
     * - monitor_total_range
     * - monitor_by_day: [{tanggal, total}]  (jika 'trend' diminta atau default)
     * - top_uploaders: [{user_id, name, total}]
     * - (opsional) jembatan_by_tipe: [{tipe, total}] jika 'tipe' diminta
     */
    public function stats(Request $r)
    {
        $data = $r->validate([
            'days'         => 'sometimes|integer|min:1|max:365',
            'date_from'    => 'sometimes|date',
            'date_to'      => 'sometimes|date|after_or_equal:date_from',
            'kecamatan_id' => 'sometimes|integer|exists:kecamatan,id',
            'kelurahan_id' => 'sometimes|integer|exists:kelurahan,id',
            'include'      => 'sometimes|string',
        ]);

        // Range waktu
        if (!empty($data['date_from']) && !empty($data['date_to'])) {
            $from = $data['date_from'].' 00:00:00';
            $to   = $data['date_to'].' 23:59:59';
        } else {
            $days = $data['days'] ?? 30;
            $from = now()->subDays($days)->startOfDay();
            $to   = now()->endOfDay();
        }

        // Filter wilayah (join monitoring -> jembatan jika ada filter wilayah)
        $wilayahFilter = function ($q) use ($data) {
            if (!empty($data['kecamatan_id'])) {
                $q->where('j.kecamatan_id', $data['kecamatan_id']);
            }
            if (!empty($data['kelurahan_id'])) {
                $q->where('j.kelurahan_id', $data['kelurahan_id']);
            }
        };

        $includes = collect(explode(',', $data['include'] ?? 'trend'))
            ->map(fn($s)=>trim($s))->filter()->values();

        // ====== Kartu ringkas
        $usersTotal    = DB::table('users')->count();
        $rolesTotal    = DB::table('roles')->count();

        $jembatanCountQ = DB::table('jembatan');
        if (!empty($data['kecamatan_id'])) $jembatanCountQ->where('kecamatan_id', $data['kecamatan_id']);
        if (!empty($data['kelurahan_id'])) $jembatanCountQ->where('kelurahan_id', $data['kelurahan_id']);
        $jembatanTotal = $jembatanCountQ->count();

        // ====== Distribusi kondisi jembatan
        $jembatanByCond = DB::table('jembatan')
            ->when(!empty($data['kecamatan_id']), fn($q)=>$q->where('kecamatan_id', $data['kecamatan_id']))
            ->when(!empty($data['kelurahan_id']), fn($q)=>$q->where('kelurahan_id', $data['kelurahan_id']))
            ->select('kondisi', DB::raw('COUNT(*) AS total'))
            ->groupBy('kondisi')
            ->orderBy('kondisi')
            ->get();

        // ====== Monitoring total & trend per hari
        $monitorBase = DB::table('monitoring AS m')
            ->join('jembatan AS j', 'j.id', '=', 'm.jembatan_id')
            ->whereBetween('m.tanggal', [substr($from,0,10), substr($to,0,10)]);

        $monitorTotalRange = (clone $monitorBase)
            ->tap($wilayahFilter)
            ->count();

        $monitorByDay = [];
        if ($includes->contains('trend')) {
            $monitorByDay = (clone $monitorBase)
                ->tap($wilayahFilter)
                ->select(DB::raw('m.tanggal AS tanggal'), DB::raw('COUNT(*) AS total'))
                ->groupBy('m.tanggal')
                ->orderBy('m.tanggal')
                ->get();
        }

        // ====== Top uploader dokumen
        $topUploaders = DB::table('dokumen AS d')
            ->join('users AS u', 'u.id', '=', 'd.uploaded_by')
            ->select('d.uploaded_by AS user_id', 'u.name', DB::raw('COUNT(*) AS total'))
            ->groupBy('d.uploaded_by','u.name')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        // ====== Opsional: distribusi tipe jembatan
        $jembatanByTipe = [];
        if ($includes->contains('tipe')) {
            $jembatanByTipe = DB::table('jembatan')
                ->when(!empty($data['kecamatan_id']), fn($q)=>$q->where('kecamatan_id', $data['kecamatan_id']))
                ->when(!empty($data['kelurahan_id']), fn($q)=>$q->where('kelurahan_id', $data['kelurahan_id']))
                ->select('tipe', DB::raw('COUNT(*) AS total'))
                ->groupBy('tipe')
                ->orderBy('tipe')
                ->get();
        }

        return response()->json([
            'users_total'        => $usersTotal,
            'roles_total'        => $rolesTotal,
            'jembatan_total'     => $jembatanTotal,
            'jembatan_by_cond'   => $jembatanByCond,
            'monitor_total_range'=> $monitorTotalRange,
            'monitor_by_day'     => $monitorByDay,   // bisa kosong jika tidak diminta
            'top_uploaders'      => $topUploaders,
            'jembatan_by_tipe'   => $jembatanByTipe, // bisa kosong jika tidak diminta
            'range' => [
                'from' => (string) $from,
                'to'   => (string) $to,
            ],
            'filters' => [
                'kecamatan_id' => $data['kecamatan_id'] ?? null,
                'kelurahan_id' => $data['kelurahan_id'] ?? null,
            ],
        ]);
    }
}
