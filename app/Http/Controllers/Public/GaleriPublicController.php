<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Galeri;

class GaleriPublicController extends Controller
{
    public function index()
    {
        return Galeri::query()
            ->orderByDesc('published_at')
            ->limit(12)
            ->get(['id','judul','deskripsi','path','published_at']);
    }
}
