<?php

namespace App\Http\Controllers\ParentUser;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $announcements = \App\Models\Announcements::where('is_deleted', 0)
            ->where('is_active', 1) // Parents should only see active announcements
            ->with(['user:id,name'])
            ->withCount([
                'comments as comments_count' => function($query) {
                    $query->where('is_deleted', 0)->where('is_active', 1);
                },
                'likes as likes_count'
            ])
            ->when($user, function($query) use ($user) {
                $query->with(['likes' => function($q) use ($user) {
                    $q->where('user_id', $user->id);
                }]);
            })
            ->latest('created_at')
            ->get()
            ->map(function($announcement) use ($user) {
                $announcement->is_liked = $user && $announcement->likes->isNotEmpty();
                $announcement->author = $announcement->user ? $announcement->user->name : 'Admin Office';
                $announcement->date = $announcement->created_at->format('Y-m-d');
                unset($announcement->likes, $announcement->user);
                return $announcement;
            });

        $data = [
            "title" => 'Home',
            "card_title" => "School Announcements",
            "announcements" => $announcements,
        ];

        return view('parent.home', $data);
    }
}