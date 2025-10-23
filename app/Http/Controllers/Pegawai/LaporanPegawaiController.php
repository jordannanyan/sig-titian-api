<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanPegawaiController extends Controller
{
    // GET /api/viewer/laporan/monitoring
    // Params: jembatan_id?, kecamatan_id?, kelurahan_id?, kondisi?, date_from?, date_to?, format?=json|csv
    public function monitoring(Request $r)
    {
        $q = DB::table('monitoring as m')
            ->join('jembatan as j', 'j.id', '=', 'm.jembatan_id')
            ->leftJoin('users as u', 'u.id', '=', 'm.petugas_id')
            ->select([
                'm.id','m.jembatan_id','j.kode','j.nama as jembatan',
                'm.tanggal','m.kondisi','m.catatan',
                'u.name as petugas',
                'j.kecamatan_id','j.kelurahan_id'
            ]);

        // Filter
        if ($v = $r->query('jembatan_id')) $q->where('m.jembatan_id',$v);
        if ($v = $r->query('kecamatan_id')) $q->where('j.kecamatan_id',$v);
        if ($v = $r->query('kelurahan_id')) $q->where('j.kelurahan_id',$v);
        if ($v = $r->query('kondisi')) $q->where('m.kondisi',$v);

        $from = $r->query('date_from');
        $to   = $r->query('date_to');

        if ($from) $q->where('m.tanggal','>=',$from);
        if ($to)   $q->where('m.tanggal','<=',$to);

        $q->orderByDesc('m.tanggal')->orderByDesc('m.id');

        $format = strtolower($r->query('format','json'));

        if ($format === 'csv') {
            // Streaming CSV untuk unduh cepat tanpa queue
            $filename = 'laporan_monitoring_'.now()->format('Ymd_His').'.csv';
            $headers = [
                'Content-Type'        => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"$filename\"",
            ];

            $callback = function() use ($q) {
                $out = fopen('php://output', 'w');
                // BOM UTF-8
                fwrite($out, chr(0xEF).chr(0xBB).chr(0xBF));
                // Header
                fputcsv($out, ['ID','Jembatan ID','Kode','Jembatan','Tanggal','Kondisi','Catatan','Petugas','Kecamatan ID','Kelurahan ID']);
                // Rows
                $q->chunk(1000, function($rows) use ($out) {
                    foreach ($rows as $r) {
                        fputcsv($out, [
                            $r->id, $r->jembatan_id, $r->kode, $r->jembatan,
                            $r->tanggal, $r->kondisi, $r->catatan,
                            $r->petugas, $r->kecamatan_id, $r->kelurahan_id
                        ]);
                    }
                });
                fclose($out);
            };

            return new StreamedResponse($callback, 200, $headers);
        }

        // Default JSON (paginated sederhana)
        $limit = min(max((int)$r->query('limit', 100), 1), 1000);
        $data  = $q->limit($limit)->get();

        return response()->json([
            'limit' => $limit,
            'count' => $data->count(),
            'rows'  => $data,
            'generated_at' => now()->toISOString(),
        ]);
    }
}
