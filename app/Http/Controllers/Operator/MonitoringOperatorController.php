<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Monitoring;
use Illuminate\Http\Request;

class MonitoringOperatorController extends Controller
{
    public function store(Request $r)
    {
        $data = $r->validate([
            'jembatan_id' => 'required|integer|exists:jembatan,id',
            'tanggal'     => 'required|date',
            'kondisi'     => 'required|in:baik,sedang,rusak',
            'catatan'     => 'nullable|string',
            'lampiran_json'=> 'nullable|array',
        ]);
        $data['petugas_id'] = $r->user()->id;

        $m = Monitoring::create($data);
        return response()->json($m, 201);
    }

    public function update($id, Request $r)
    {
        $m = Monitoring::findOrFail($id);
        $data = $r->validate([
            'tanggal'     => 'sometimes|date',
            'kondisi'     => 'sometimes|in:baik,sedang,rusak',
            'catatan'     => 'nullable|string',
            'lampiran_json'=> 'nullable|array',
        ]);
        $m->update($data);
        return $m;
    }

    public function destroy($id)
    {
        $m = Monitoring::findOrFail($id);
        $m->delete();
        return response()->json(['deleted'=>true]);
    }
}
