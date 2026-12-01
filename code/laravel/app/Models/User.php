<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    public $timestamps = false;

    protected $fillable = [
        'name',
        'email',
        'password_hash',
    ];

    protected $hidden = ['password_hash'];

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'user_id');
    }
}
