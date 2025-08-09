<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    protected $fillable = ['publication_id', 'user_id', 'body'];

    /**
     * Relación con la publicación
     */
    public function publication()
    {
        return $this->belongsTo(Publication::class);
    }

    /**
     * Relación con el usuario
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
