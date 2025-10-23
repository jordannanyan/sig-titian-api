<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExportJob extends Model
{
    protected $table = 'export_jobs';
    public $timestamps = true;

    protected $fillable = [
        'user_id','tipe','format','filter_json','fields_checklist','status','file_path'
    ];

    protected $casts = [
        'filter_json'     => 'array',
        'fields_checklist'=> 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
