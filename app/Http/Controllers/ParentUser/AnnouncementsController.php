<?php

namespace App\Http\Controllers\ParentUser;

use App\Http\Controllers\Controller;
use App\Models\Announcements;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AnnouncementsController extends Controller
{
    protected $DATA;

    public function __construct()
    {
        $this->DATA = [
            "remarks" => "failed",
            "message" => "No data found.",
            "data" => [],
        ];
    }

    public function announcementMinData(Request $request)
    {
        $this->DATA["data"]["items"] = Announcements::where('is_deleted', 0)
            ->where('is_active', 1) // Parents should only see active announcements
            ->select('id as _uuid', 'title', 'is_active')
            ->get();

        if ($this->DATA["data"]["items"]->isNotEmpty()) {
            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Data found successfully!";
        }

        return response()->json($this->DATA);
    }

    public function loadAnnouncements(Request $request)
    {
        try {
            $user = Auth::user();

            $announcements = Announcements::where('is_deleted', 0)
                ->where('is_active', 1) // Only active announcements for parents
                ->with(['user:id,uuid,username'])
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
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function($announcement) use ($user) {
                    $announcement->user_has_liked = $user && $announcement->likes->isNotEmpty();
                    unset($announcement->likes); 
                    return $announcement;
                });

            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Data found successfully!";
            $this->DATA["data"]["announcements"] = $announcements;

        } catch (\Exception $e) {
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = $e->getMessage();
        }

        return response()->json($this->DATA);
    }

    public function loadAnnouncement(Request $request)
    {
        if (!$request->has('id')) {
            return response()->json($this->DATA);
        }

        try {
            $user = Auth::user();
            
            $announcement = Announcements::where('uuid', $request->id)
                ->where('is_deleted', 0)
                ->where('is_active', 1) // Only active announcements
                ->with([
                    'user:id,uuid,username',
                    'comments' => function ($query) {
                        $query->where('is_deleted', 0)
                            ->where('is_active', 1)
                            ->with(['user:id,uuid,username'])
                            ->withCount('likes as likes_count');
                    }
                ])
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
                ->first();

            if (!$announcement) {
                $this->DATA["remarks"] = "error";
                $this->DATA["message"] = "Announcement not found.";
                return response()->json($this->DATA, 404);
            }

            $announcement->user_has_liked = $user && $announcement->likes->isNotEmpty();
            unset($announcement->likes);

            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Data found successfully!";
            $this->DATA["data"]["announcement"] = $announcement;

        } catch (\Exception $e) {
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = $e->getMessage();
        }

        return response()->json($this->DATA);
    }
}