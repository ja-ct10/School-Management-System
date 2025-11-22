<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Comments extends Model
{
    use HasFactory;
    protected $table = 'comments';

    protected $fillable = [
        'user_id',
        'announcement_id',
        'reply_id',
        'comment_text',
        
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

    public function announcement()
    {
        return $this->belongsTo(Announcements::class, 'announcement_id');
    }

    public function likes()
    {
        return $this->hasMany(Likes::class, 'comment_id');
    }

    public function replies()
    {
        return $this->hasMany(Comments::class, 'reply_id');
    }

    public function parentComment()
    {
        return $this->belongsTo(Comments::class, 'reply_id');
    }
}
