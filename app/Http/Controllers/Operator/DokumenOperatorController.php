<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class DokumenOperatorController extends Controller
{
    // POST /api/operator/jembatan/{id}/dokumen
    public function store($jembatanId, Request $r)
    {
        $r->validate([
            'file' => 'required|file|max:20480', // 20MB
            'jenis'=> 'nullable|string|max:100',
            'nama' => 'nullable|string|max:200',
        ]);

        $path = $r->file('file')->store('dokumen/jembatan','public');

        $id = DB::table('dokumen')->insertGetId([
            'objek_type'  => 'jembatan',
            'objek_id'    => $jembatanId,
            'nama_file'   => $r->input('nama') ?: basename($path),
            'jenis'       => $r->input('jenis'),
            'path'        => $path,
            'uploaded_by' => $r->user()->id,
            'uploaded_at' => now(),
        ]);

        return response()->json(['id'=>$id,'path'=>Storage::url($path)], 201);
    }

    // GET /api/operator/jembatan/{id}/dokumen
    public function index($jembatanId)
    {
        $rows = DB::table('dokumen')
            ->where('objek_type','jembatan')->where('objek_id',$jembatanId)
            ->orderByDesc('uploaded_at')->get();

        return response()->json($rows);
    }

    // DELETE /api/operator/dokumen/{id}
    public function destroy($id)
    {
        $doc = DB::table('dokumen')->where('id',$id)->first();
        if (!$doc) return response()->json(['message'=>'Not found'], 404);

        Storage::disk('public')->delete($doc->path);
        DB::table('dokumen')->where('id',$id)->delete();

        return response()->json(['deleted'=>true]);
    }
}
