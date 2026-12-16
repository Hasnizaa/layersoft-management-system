<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'reg_no',
        'address',
        'contact_person',
        'email',
        'phone',
    ];

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }
}
