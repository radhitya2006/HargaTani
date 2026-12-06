<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeamMember extends Model
{
    protected $fillable = ['slot', 'name', 'nim', 'role', 'photo_path'];
}
