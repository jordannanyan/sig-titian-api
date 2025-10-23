<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $table = 'audit_logs';
    public $timestamps = true;

    protected $fillable = [
        'user_id','aksi','entitas','entitas_id','before_json','after_json','ip_addr'
    ];

    protected $casts = [
        'before_json' => 'array',
        'after_json'  => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
