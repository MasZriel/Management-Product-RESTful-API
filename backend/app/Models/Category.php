<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory; // Added
use App\Models\Product; // Added

class Category extends Model
{
    use HasFactory; // Added

    protected $fillable = ['name']; // Added


    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
