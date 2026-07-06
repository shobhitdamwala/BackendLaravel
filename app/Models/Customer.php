<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'status'];

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
