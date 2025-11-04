<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Announcements extends Model
{
    use HasFactory;
    protected $table = 'announcements';

    protected $fillable = [
        'user_id',
        'title',
        'content',
        
        'uuid',
        'created_by',
        'updated_by',
        'is_active',
        'is_deleted',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function comments()
    {
        return $this->hasMany(Comments::class, 'announcement_id');
    }

    public function likes()
    {
        return $this->hasMany(Likes::class, 'announcement_id');
    }
}
