<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Likes extends Model
{
    use HasFactory;
    protected $table = 'likes';

    protected $fillable = [
        'user_id',
        'announcement_id',
        'comment_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function comment()
    {
        return $this->belongsTo(Comments::class, 'comment_id');
    }
    
    public function announcement()
    {
        return $this->belongsTo(Announcements::class, 'announcement_id');
    }
}
