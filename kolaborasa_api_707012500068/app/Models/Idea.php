<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Idea extends Model
{
    protected $fillable = [
        'user_id', 'judul', 'kategori', 'ringkasan', 'gambar', 'dokumen', 'status',
    ];

    // path asli file disembunyikan, yang ditampilkan hanya URL endpoint
    protected $hidden = ['gambar', 'dokumen'];

    protected $appends = ['gambar_url', 'dokumen_url'];

    public function getGambarUrlAttribute()
    {
        return $this->gambar ? url("/api/ideas/{$this->id}/gambar") : null;
    }

    public function getDokumenUrlAttribute()
    {
        return $this->dokumen ? url("/api/ideas/{$this->id}/dokumen") : null;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }
}