<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Site extends Model
{
    protected $fillable = ['url', 'verification_token'];
    protected $casts = ['verified_at' => 'datetime'];
}
