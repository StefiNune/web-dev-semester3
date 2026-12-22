<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Article extends Model
{
    use HasFactory;

    public const IMAGE_PAIRS = [
        'preview.jpg' => 'full.jpeg',
        'preview_2.jpg' => 'full_2.jpeg',
    ];

    protected $fillable = [
        'name',
        'date',
        'preview_image',
        'full_image',
        'short_desc',
        'description',
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
    ];

    public function approvedComments(): HasMany
    {
        return $this->comments()->where('is_approved', true);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->latest('id');
    }
}
