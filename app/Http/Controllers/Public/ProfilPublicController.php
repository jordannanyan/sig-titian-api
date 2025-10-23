<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ProfilDinas;

class ProfilPublicController extends Controller
{
    public function show()
    {
        return ProfilDinas::query()
            ->orderByDesc('updated_at')
            ->first();
    }
}
