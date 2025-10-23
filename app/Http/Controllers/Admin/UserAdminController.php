<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserAdminController extends Controller
{
    public function index(Request $r)
    {
        return User::with('roles:id,name')
            ->when($r->s, fn($q)=>$q->where('name','like','%'.$r->s.'%')->orWhere('email','like','%'.$r->s.'%'))
            ->orderBy('id','desc')->paginate(20);
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'name'  => 'required|string|max:150',
            'email' => 'required|email|unique:users,email',
            'password'=> 'required|min:6',
            'role'  => 'required|in:admin,operator,pegawai'
        ]);
        $u = User::create([
            'name' => $data['name'],
            'email'=> $data['email'],
            'password_hash' => Hash::make($data['password']),
            'is_active' => 1
        ]);
        $role = Role::where('name', $data['role'])->firstOrFail();
        $u->roles()->sync([$role->id]);
        return response()->json($u->load('roles:id,name'), 201);
    }

    public function update($id, Request $r)
    {
        $u = User::findOrFail($id);
        $data = $r->validate([
            'name'  => 'sometimes|string|max:150',
            'email' => 'sometimes|email|unique:users,email,'.$u->id,
            'password'=> 'sometimes|nullable|min:6',
            'is_active'=> 'sometimes|boolean'
        ]);
        if (isset($data['password'])) {
            $data['password_hash'] = Hash::make($data['password']);
            unset($data['password']);
        }
        $u->update($data);
        return $u->load('roles:id,name');
    }

    public function destroy($id)
    {
        $u = User::findOrFail($id);
        $u->delete();
        return response()->json(['deleted'=>true]);
    }

    public function syncRoles($id, Request $r)
    {
        $r->validate(['roles'=>'required|array|min:1']);
        $ids = Role::whereIn('name', $r->roles)->pluck('id')->all();
        $u = User::findOrFail($id);
        $u->roles()->sync($ids);
        return $u->load('roles:id,name');
    }
}
