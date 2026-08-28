<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $fillable = ['name', 'label_ar'];

    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'role_permissions');
    }

    public function adminUsers()
    {
        return $this->belongsToMany(AdminUser::class, 'admin_user_roles');
    }
}