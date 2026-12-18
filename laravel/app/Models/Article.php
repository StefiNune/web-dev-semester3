<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'date',
        'preview_image',
        'full_image',
        'short_desc',
        'description',
    ];

    protected $casts = [
        'date' => 'date',
    ];
}
