<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens; // penting

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'users';
    protected $fillable = ['name','email','password_hash','is_active'];

    protected $hidden = ['password_hash'];

    // relasi ke roles lewat pivot model_has_roles (user_id, role_id)
    public function roles()
    {
        return $this->belongsToMany(Role::class, 'model_has_roles', 'user_id', 'role_id');
    }

    // override default password field (biar AuthController pakai password_hash)
    public function getAuthPassword()
    {
        return $this->password_hash;
    }
}
