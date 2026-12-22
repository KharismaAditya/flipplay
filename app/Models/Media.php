<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Media extends Model
{
    /** @use HasFactory<\Database\Factories\MediaFactory> */
    use HasFactory;
    protected $fillable = ['user_id', 'title', 'type', 'genre', 'description', 'thumbnail_path'];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)-> withTimestamps();
    }
}
