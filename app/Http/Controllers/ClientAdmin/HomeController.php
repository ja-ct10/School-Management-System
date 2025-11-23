<?php

namespace App\Http\Controllers\ClientAdmin;

use App\Http\Controllers\Controller;

use App\Models\Announcements;
use App\Models\Comments;
use App\Models\Likes;
use App\Models\User;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class HomeController extends Controller
{  
    public function index()
    {
        $user = Auth::user();

        $announcements = Announcements::with(['comments.user:id,name', 'comments.replies.user:id,name', 'likes'])
            ->latest('created_at')
            ->get()
            ->map(function($announcement) use ($user) {
                $announcement->is_liked = $announcement->likes->contains('user_id', $user->id);
                $announcement->author = 'Admin Office';
                $announcement->date = $announcement->created_at;
                $announcement->comments->transform(function($comment) use ($user) {
                    $comment->is_owner = $comment->user_id === $user->id;
                    $comment->is_admin = $user->Super_Admin == 1;
                    $comment->user_name = $comment->user?->name ?? 'Deleted User';
                    $comment->is_liked = $comment->likes->contains('user_id', $user->id);
                    $comment->replies->transform(function($reply) use ($user) {
                        $reply->is_owner = $reply->user_id === $user->id;
                        $reply->is_admin = $user->Super_Admin == 1;
                        $reply->user_name = $reply->user?->name ?? 'Deleted User';
                        $reply->is_liked = $reply->likes->contains('user_id', $user->id);
                        return $reply;
                    });
                    return $comment;
                });
                return $announcement;
            });

        $data = [
            "title" => 'Home',
            "card_title" => "School Announcements",
            "announcements" => $announcements,
        ];

        return view('client-admin.home', $data);
    }
}