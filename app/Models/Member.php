<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name', 'address', 'phone'];

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }
}
