<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditAdminController extends Controller
{
    /**
     * List Audit Log + filter komplit (siap FE)
     *
     * Query params (opsional):
     * - aksi, entitas, entitas_id, user_id, ip
     * - date_from (YYYY-MM-DD), date_to (YYYY-MM-DD)
     * - search (cari di aksi/entitas/ip)
     * - sort=newest|oldest (default newest)
     * - per_page=1..100 (default 30)
     * - include=before,after (kembalikan before_json/after_json)
     */
    public function index(Request $r)
    {
        $data = $r->validate([
            'aksi'        => 'sometimes|string|max:100',
            'entitas'     => 'sometimes|string|max:100',
            'entitas_id'  => 'sometimes|integer',
            'user_id'     => 'sometimes|integer|exists:users,id',
            'ip'          => 'sometimes|string|max:45',
            'date_from'   => 'sometimes|date',
            'date_to'     => 'sometimes|date',
            'search'      => 'sometimes|string|max:200',
            'sort'        => 'sometimes|in:newest,oldest',
            'per_page'    => 'sometimes|integer|min:1|max:100',
            'include'     => 'sometimes|string' // "before,after"
        ]);

        $q = AuditLog::query()
            ->with('user:id,name,email');

        // Filter dasar
        if (!empty($data['aksi']))        $q->where('aksi', $data['aksi']);
        if (!empty($data['entitas']))     $q->where('entitas', $data['entitas']);
        if (!empty($data['entitas_id']))  $q->where('entitas_id', $data['entitas_id']);
        if (!empty($data['user_id']))     $q->where('user_id', $data['user_id']);
        if (!empty($data['ip']))          $q->where('ip_addr', $data['ip']);

        // Rentang tanggal
        if (!empty($data['date_from']))   $q->where('created_at', '>=', $data['date_from'].' 00:00:00');
        if (!empty($data['date_to']))     $q->where('created_at', '<=', $data['date_to'].' 23:59:59');

        // Pencarian bebas
        if (!empty($data['search'])) {
            $term = '%'.$data['search'].'%';
            $q->where(function ($w) use ($term) {
                $w->where('aksi', 'like', $term)
                  ->orWhere('entitas', 'like', $term)
                  ->orWhere('ip_addr', 'like', $term);
            });
        }

        // Sortir
        $q->orderBy('created_at', ($data['sort'] ?? 'newest') === 'oldest' ? 'asc' : 'desc');

        // Kolom yang dikembalikan (include before/after hanya jika diminta)
        $select = ['id','user_id','aksi','entitas','entitas_id','ip_addr','created_at'];
        $includes = array_filter(array_map('trim', explode(',', $data['include'] ?? '')));
        if (in_array('before', $includes)) $select[] = 'before_json';
        if (in_array('after',  $includes)) $select[] = 'after_json';

        $q->select($select);

        $perPage = $data['per_page'] ?? 30;

        return $q->paginate($perPage)->appends($data);
    }
}
