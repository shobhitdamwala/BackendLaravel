<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    protected $fillable = ['name', 'slug', 'status'];

    public function stores(): HasMany
    {
        return $this->hasMany(Store::class);
    }
}
