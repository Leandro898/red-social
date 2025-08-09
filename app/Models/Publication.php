<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Publication extends Model
{
    protected $fillable = [
        'title',
        'description',
        'image',
        'user_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /* Relación con los "likes" */
    public function likes()
    {
        return $this->hasMany(Like::class);
    }

    /* Relación con los "comentarios" */
    public function comments()
    {
        return $this->hasMany(Comment::class)->latest();
    }
}
