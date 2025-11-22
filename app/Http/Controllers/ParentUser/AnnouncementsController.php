<?php

namespace App\Http\Controllers\ParentUser;

use App\Http\Controllers\Controller;
use App\Models\Announcements;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AnnouncementsController extends Controller
{
    public $DATA;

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

    private function mapCommentsAndReplies($comments, $user)
    {
        return $comments->map(function($comment) use ($user) {
            $comment->user_has_liked = $user && $comment->likes->isNotEmpty();
            unset($comment->likes);

            // Set permissions
            $comment->is_owner = $comment->user_id == $user->id;
            $comment->is_admin = false; // Parents are not admins

            // Map user_name and text
            $comment->user_name = $comment->user ? $comment->user->username : 'N/A';
            $comment->text = $comment->comment_text;

            // Map replies to add user_has_liked flag and permissions
            if ($comment->replies) {
                $comment->replies->map(function($reply) use ($user) {
                    $reply->user_has_liked = $user && $reply->likes->isNotEmpty();
                    unset($reply->likes);

                    // Set permissions
                    $reply->is_owner = $reply->user_id == $user->id;
                    $reply->is_admin = false;

                    // Map user_name and text
                    $reply->user_name = $reply->user ? $reply->user->username : 'N/A';
                    $reply->text = $reply->comment_text;

                    return $reply;
                });
            }

            return $comment;
        });
    }

    public function loadAnnouncements(Request $request)
    {
        try {
            $user = Auth::user();

            $announcements = Announcements::where('is_deleted', 0)
                ->where('is_active', 1) // Only active announcements for parents
                ->with([
                    'user:id,uuid,username',
                    'comments' => function ($query) use ($user) {
                        $query->where('is_deleted', 0)
                            ->where('is_active', 1)
                            ->whereNull('reply_id')
                            ->with(['user:id,uuid,username'])
                            ->with(['replies' => function($replyQuery) use ($user) {
                                $replyQuery->where('is_deleted', 0)
                                    ->where('is_active', 1)
                                    ->with(['user:id,uuid,username'])
                                    ->withCount('likes as likes_count')
                                    ->when($user, function($q) use ($user) {
                                        $q->with(['likes' => function($likeQuery) use ($user) {
                                            $likeQuery->where('user_id', $user->id);
                                        }]);
                                    });
                            }])
                            ->withCount('likes as likes_count')
                            ->when($user, function($q) use ($user) {
                                $q->with(['likes' => function($likeQuery) use ($user) {
                                    $likeQuery->where('user_id', $user->id);
                                }]);
                            });
                    }
                ])
                ->withCount([
                    'comments as comments_count' => function($query) {
                        $query->where('is_deleted', 0)->where('is_active', 1);
                    },
                    'likes as likes_count'
                ])
                ->when($user, function($query) use ($user) {
                    // Eager load user's likes to avoid N+1
                    $query->with(['likes' => function($q) use ($user) {
                        $q->where('user_id', $user->id);
                    }]);
                })
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function($announcement) use ($user) {
                    $announcement->user_has_liked = $user && $announcement->likes->isNotEmpty();
                    unset($announcement->likes);

                    // Set author and date
                    $announcement->author = $announcement->user ? $announcement->user->username : 'Admin Office';
                    $announcement->date = $announcement->created_at->format('Y-m-d');

                    // Map comments to add user_has_liked flag and permissions
                    if ($announcement->comments) {
                        $announcement->comments = $this->mapCommentsAndReplies($announcement->comments, $user);
                    }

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
                    'comments' => function ($query) use ($user) {
                        $query->where('is_deleted', 0)
                            ->where('is_active', 1)
                            ->whereNull('reply_id')
                            ->with(['user:id,uuid,username'])
                            ->with(['replies' => function($replyQuery) use ($user) {
                                $replyQuery->where('is_deleted', 0)
                                    ->where('is_active', 1)
                                    ->with(['user:id,uuid,username'])
                                    ->withCount('likes as likes_count')
                                    ->when($user, function($q) use ($user) {
                                        $q->with(['likes' => function($likeQuery) use ($user) {
                                            $likeQuery->where('user_id', $user->id);
                                        }]);
                                    });
                            }])
                            ->withCount('likes as likes_count')
                            ->when($user, function($q) use ($user) {
                                $q->with(['likes' => function($likeQuery) use ($user) {
                                    $likeQuery->where('user_id', $user->id);
                                }]);
                            });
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

            // Map comments to add user_has_liked flag and permissions
            if ($announcement->comments) {
                $announcement->comments = $this->mapCommentsAndReplies($announcement->comments, $user);
            }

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