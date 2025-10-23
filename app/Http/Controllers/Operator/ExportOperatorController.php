<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\ExportJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;



class ExportOperatorController extends Controller
{
    public function queue(Request $r)
    {
        $data = $r->validate([
            'tipe' => 'required|in:jembatan,monitoring',
            'format' => 'required|in:xlsx,pdf',
            'filter_json' => 'nullable|array',
            'fields_checklist' => 'nullable|array'
        ]);

        $job = ExportJob::create([
            'user_id' => $r->user()->id,
            'tipe' => $data['tipe'],
            'format' => $data['format'],
            'filter_json' => $data['filter_json'] ?? null,
            'fields_checklist' => $data['fields_checklist'] ?? null,
            'status' => 'queued',
        ]);

        // TODO: dispatch job nyata
        return response()->json(['queued' => true, 'job_id' => $job->id], 202);
    }
    public function presets()
    {
        return response()->json([
            'tipe' => ['jembatan', 'monitoring'],
            'format' => ['xlsx', 'pdf'],
            'fields' => [
                'jembatan' => ['kode', 'nama', 'tipe', 'kondisi', 'panjang_m', 'lebar_m', 'material', 'tahun_bangun', 'sungai', 'kecamatan_id', 'kelurahan_id'],
                'monitoring' => ['jembatan_id', 'tanggal', 'kondisi', 'catatan', 'petugas_id'],
            ],
            'filter_keys' => ['kecamatan_id', 'kelurahan_id', 'kondisi', 'tipe', 'date_from', 'date_to'],
        ]);
    }

    public function myJobs(Request $r)
    {
        $rows = DB::table('export_jobs')
            ->where('user_id', $r->user()->id)
            ->orderByDesc('created_at')
            ->limit(50)->get();
        return response()->json($rows);
    }

    public function download($id)
    {
        $job = \DB::table('export_jobs')
            ->where('id', $id)
            ->where('user_id', request()->user()->id)
            ->first();

        if (!$job) {
            return response()->json(['message' => 'Not found'], 404);
        }
        if ($job->status !== 'done' || !$job->file_path) {
            return response()->json(['message' => 'Belum siap'], 409);
        }

        $disk = Storage::disk('public');
        $relativePath = $job->file_path;

        if (!$disk->exists($relativePath)) {
            return response()->json(['message' => 'File tidak ditemukan'], 404);
        }

        // Absolut path untuk response()->download()
        $absPath = $disk->path($relativePath);

        // (opsional) set Content-Type
        $headers = [];
        try {
            $headers['Content-Type'] = $disk->mimeType($relativePath);
        } catch (\Throwable $e) {
            // ignore jika gagal deteksi mime
        }

        return response()->download($absPath, basename($relativePath), $headers);
    }



}
