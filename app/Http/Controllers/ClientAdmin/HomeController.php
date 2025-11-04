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
    protected $mainModel;
    protected $mainTbl;
    protected $title;
    protected $DATA;

    public function __construct()
    {
        $this->title = 'Home';
        $this->mainModel = 'App\\Models\\Announcements';
        $this->mainTbl = 'announcements';

        $this->DATA = [
            "remarks" => "failed",
            "message" => "No data found.",
            "data" => [],
        ];
    }
    
    public function index()
    {
        $data = [
            "title" => $this->title,
            "card_title" => "School Announcements",
        ];

        return view('home', $data);
    }

    /**
     * ==================== ANNOUNCEMENTS ====================
     */
    public function announcementMinData(Request $request)
    {
        $this->DATA["data"]["items"] = $this->mainModel::where('is_deleted', 0)
            ->select(
                $this->mainTbl . '.id as _uuid',
                $this->mainTbl . '.title',
                $this->mainTbl . '.is_active'
            )
            ->get();

        if (count($this->DATA["data"]["items"]) > 0) {
            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Data found successfully!";
        } 

        return response()->json($this->DATA);
    }

    public function loadAnnouncements(Request $request)
    {
        try {
            $announcements = Announcemets::where('is_deleted', 0)
                ->where('is_active', 1)
                ->with([
                    'user:id,uuid,username',
                    'comments' => function ($query) {
                        $query->where('is_deleted', 0)
                            ->where('is_active', 1)
                            ->whereNull('reply_id');
                    },
                    'likes'
                ])
                ->withCount([
                    'comments as comments_count' => function($query) {
                        $query->where('is_deleted', 0)->where('is_active', 1);
                    },
                    'likes as likes_count'
                ])
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function($announcement) {
                    $user = Auth::user();
                    $announcement->user_has_liked = $user ? 
                        $announcement->likes()->where('user_id', $user->id)->exists() : false;
                    return $announcement;
                });

            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Data found successfully!";
            $this->DATA["data"]["announcements"] = $announcements;

        } catch (\Exception $e) {
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] =  $e->getMessage();
        }

        return response()->json($this->DATA);
    }

    public function loadAnnouncement(Request $request)
    {
        if ($request->has('id')) {
            try {
                $announcement = Announcements::where('uuid', $request->id)
                    ->where('is_deleted', 0)
                    ->with([
                        'user:id,uuid,username',
                        'comments' => function ($query) {
                            $query->where('is_deleted', 0)
                                ->where('is_active', 1)
                                ->with(['user:id,uuid,username', 'likes'])
                                ->withCount('likes as likes_count');
                        },
                        'likes.user:id,uuid,username'
                    ])
                    ->withCount([
                        'comments as comments_count' => function($query) {
                            $query->where('is_deleted', 0)->where('is_active', 1);
                        },
                        'likes as likes_count'
                    ])
                    ->first();

                if (!$announcement) {
                    $this->DATA["remarks"] = "error";
                    $this->DATA["message"] = "Data not found.";
                    return response()->json($this->DATA, 404);
                }

                $user = Auth::user();
                $announcement->user_has_liked = $user ? 
                    $announcement->likes()->where('user_id', $user->id)->exists() : false;

                $this->DATA["remarks"] = "success";
                $this->DATA["message"] = "Data found successfully!";
                $this->DATA["data"]["announcement"] = $announcement;

            } catch (\Exception $e) {
                $this->DATA["remarks"] = "error";
                $this->DATA["message"] = $e->getMessage();
            }
        }

        return response()->json($this->DATA);
    }

    public function saveAnnouncement(Request $request)
    {
        $validator = \Validator::make($request->all(), $this->mainModel::rules($request), $this->mainModel::$messages);

        if ($validator->fails()) {
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "Please check fields.";
            $this->DATA["data"]["inputErr"] = $validator->errors();
            return response()->json($this->DATA);
        }

        DB::beginTransaction();
        try {
            $announcement = new Announcements([
                'uuid' => Str::uuid(),
                'user_id' => Auth::id(),
                'title' => $request->title,
                'content' => $request->content,
                'is_active' => $request->is_active ?? 1,
                'created_by' => Auth::id(),
            ]);
            $announcement->save();

            $announcement->load('user:id,uuid,username');

            DB::commit();

            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Announcement created successfully!";
            $this->DATA["data"]["announcement"] = $announcement;

        } catch (\Exception $e) {
            DB::rollBack();
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = $e->getMessage();
        }

        return response()->json($this->DATA);
    }

    public function updateAnnouncement(Request $request)
    {
        $validator = \Validator::make($request->all(), $this->mainModel::rules($request), $this->mainModel::$messages);

        if ($validator->fails()) {
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "Please check fields.";
            $this->DATA["data"]["inputErr"] = $validator->errors();
            return response()->json($this->DATA);
        }

        DB::beginTransaction();
        try {
            $announcement = Announcements::where('uuid', $request->id)
                ->where('is_deleted', 0)
                ->first();

            if (!$announcement) {
                $this->DATA["remarks"] = "error";
                $this->DATA["message"] = "Announcement not found.";
                return response()->json($this->DATA, 404);
            }

            // Check if user is owner or admin
            $user = Auth::user();
            if ($announcement->user_id !== $user->id && $user->Profile != 1) {
                $this->DATA["remarks"] = "error";
                $this->DATA["message"] = "Unauthorized to edit this announcement.";
                return response()->json($this->DATA, 403);
            }

            $announcement->update([
                'title' => $request->title,
                'content' => $request->content,
                'is_active' => $request->is_active ?? $announcement->is_active,
                'updated_by' => Auth::id(),
            ]);

            $announcement->load('user:id,uuid,username');

            DB::commit();

            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Announcement updated successfully!";
            $this->DATA["data"]["announcement"] = $announcement;

        } catch (\Exception $e) {
            DB::rollBack();
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] =  $e->getMessage();
        }

        return response()->json($this->DATA);
    }

    public function deleteAnnouncement(Request $request)
    {
        DB::beginTransaction();
        try {
            $announcement = Announcements::where('uuid', $request->id)
                ->where('is_deleted', 0)
                ->first();

            if (!$announcement) {
                $this->DATA["remarks"] = "error";
                $this->DATA["message"] = "Announcement not found.";
                return response()->json($this->DATA, 404);
            }

            // Check if user is owner or admin
            $user = Auth::user();
            if ($announcement->user_id !== $user->id && $user->Profile != 1) {
                $this->DATA["remarks"] = "error";
                $this->DATA["message"] = "Unauthorized to delete this announcement.";
                return response()->json($this->DATA, 403);
            }

            $announcement->update([
                'is_deleted' => 1,
                'updated_by' => Auth::id(),
            ]);

            DB::commit();

            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Data successfully tag deleted in database!";

        } catch (\Exception $e) {
            DB::rollBack();
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] =  $e->getMessage();
        }

        return response()->json($this->DATA);
    }

    /**
     * ==================== COMMENTS ====================
     */
    public function minCommentsData(Request $request)
    {
        $this->mainModel = Comments::class;
        $this->mainTbl = 'comments';

        $this->DATA["data"]["items"] = $this->mainModel::where('is_deleted', 0)
            ->select(
                $this->mainTbl . '.id as _uuid', 
                $this->mainTbl . '.comment_text', 
                $this->mainTbl . '.is_active'
            )
            ->get();

        if (count($this->DATA["data"]["items"]) > 0) {
            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Data found successfully!";
        }

        return response()->json($this->DATA);
    }

    public function loadComments(Request $request)
    {
        if ($request->has('announcement_id')) {
            try {
                $announcement = Announcements::where('uuid', $request->announcement_id)
                    ->where('is_deleted', 0)
                    ->first();

                if (!$announcement) {
                    $this->DATA["remarks"] = "error";
                    $this->DATA["message"] = "Announcement not found.";
                    return response()->json($this->DATA, 404);
                }

                $comments = Comments::where('announcement_id', $announcement->id)
                    ->where('is_deleted', 0)
                    ->where('is_active', 1)
                    ->whereNull('reply_id') 
                    ->with([
                        'user:id,uuid,username',
                        'replies' => function($query) {
                            $query->where('is_deleted', 0)
                                  ->where('is_active', 1)
                                  ->with(['user:id,uuid,username', 'likes'])
                                  ->withCount('likes as likes_count');
                        },
                        'likes'
                    ])
                    ->withCount('likes as likes_count')
                    ->orderBy('created_at', 'desc')
                    ->get()
                    ->map(function($comment) {
                        $user = Auth::user();
                        $comment->user_has_liked = $user ? 
                            $comment->likes()->where('user_id', $user->id)->exists() : false;
                        
                        // Check if user liked replies
                        if ($comment->replies) {
                            $comment->replies->map(function($reply) use ($user) {
                                $reply->user_has_liked = $user ? 
                                    $reply->likes()->where('user_id', $user->id)->exists() : false;
                                return $reply;
                            });
                        }
                        
                        return $comment;
                    });

                $this->DATA["remarks"] = "success";
                $this->DATA["message"] = "Comments loaded successfully!";
                $this->DATA["data"]["comments"] = $comments;

            } catch (\Exception $e) {
                $this->DATA["remarks"] = "error";
                $this->DATA["message"] = $e->getMessage();
            }
        }

        return response()->json($this->DATA);
    }

    public function loadComment(Request $request)
    {
        if ($request->has('id')) {
            try {
                $comment = Comments::where('uuid', $request->id)
                    ->where('is_deleted', 0)
                    ->where('is_active', 1)
                    ->with([
                        'user:id,uuid,username',
                        'replies' => function ($query) {
                            $query->where('is_deleted', 0)
                                ->where('is_active', 1)
                                ->with(['user:id,uuid,username', 'likes'])
                                ->withCount('likes as likes_count');
                        },
                        'likes'
                    ])
                    ->withCount('likes as likes_count')
                    ->first();

                if (!$comment) {
                    $this->DATA["remarks"] = "error";
                    $this->DATA["message"] = "Comment not found.";
                    return response()->json($this->DATA, 404);
                }

                $user = Auth::user();
                $comment->user_has_liked = $user
                    ? $comment->likes()->where('user_id', $user->id)->exists()
                    : false;

                // Check if user liked replies
                if ($comment->replies) {
                    $comment->replies->map(function ($reply) use ($user) {
                        $reply->user_has_liked = $user
                            ? $reply->likes()->where('user_id', $user->id)->exists()
                            : false;
                        return $reply;
                    });
                }

                $this->DATA["remarks"] = "success";
                $this->DATA["message"] = "Comment loaded successfully!";
                $this->DATA["data"]["comment"] = $comment;

            } catch (\Exception $e) {
                $this->DATA["remarks"] = "error";
                $this->DATA["message"] = $e->getMessage();
            }
        } 

        return response()->json($this->DATA);
    }

    public function saveComment(Request $request)
    {
        $validator = \Validator::make($request->all(), Comments::rules($request), Comments::$messages);

        if ($validator->fails()) {
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "Please check fields.";
            $this->DATA["data"]["inputErr"] = $validator->errors();
            return response()->json($this->DATA);
        }

        DB::beginTransaction();
        try {
            $announcement = Announcements::where('uuid', $request->announcement_uuid)
                ->where('is_deleted', 0)
                ->firstOrFail();

            $comment = new Comments([
                'uuid' => Str::uuid(),
                'user_id' => Auth::id(),
                'announcement_id' => $announcement->id,
                'reply_id' => $request->reply_id,
                'comment_text' => $request->comment_text,
                'created_by' => Auth::id(),
            ]);
            $comment->save();

            $comment->load([
                'user:id,uuid,username',
                'likes'
            ]);

            $comment->loadCount('likes as likes_count');
            $comment->user_has_liked = false;

            DB::commit();

            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = $request->reply_id ? "Reply posted successfully!" : "Comment posted successfully!";
            $this->DATA["data"]["comment"] = $comment;

        } catch (\Exception $e) {
            DB::rollBack();
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = $e->getMessage();
        }

        return response()->json($this->DATA);
    }

    public function updateComment(Request $request)
    {
        $validator = \Validator::make($request->all(), Comments::rules($request), Comments::$messages);

        if ($validator->fails()) {
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "Please check fields.";
            $this->DATA["data"]["inputErr"] = $validator->errors();
            return response()->json($this->DATA);
        }

        DB::beginTransaction();
        try {
            $comment = Comments::where('uuid', $request->id)
                ->where('is_deleted', 0)
                ->first();

            if (!$comment) {
                $this->DATA["remarks"] = "error";
                $this->DATA["message"] = "Comment not found.";
                return response()->json($this->DATA, 404);
            }

            // Check if user is owner or admin
            $user = Auth::user();
            if ($comment->user_id !== $user->id && $user->Profile != 1) {
                $this->DATA["remarks"] = "error";
                $this->DATA["message"] = "Unauthorized to edit this comment.";
                return response()->json($this->DATA, 403);
            }

            $comment->update([
                'comment_text' => $request->comment_text,
                'updated_by' => Auth::id(),
            ]);

            $comment->load('user:id,uuid,username');

            DB::commit();

            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Comment updated successfully!";
            $this->DATA["data"]["comment"] = $comment;

        } catch (\Exception $e) {
            DB::rollBack();
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = $e->getMessage();
        }

        return response()->json($this->DATA);
    }

    public function deleteComment(Request $request)
    {
        DB::beginTransaction();
        try {
            $comment = Comments::where('uuid', $request->id)
                ->where('is_deleted', 0)
                ->first();

            if (!$comment) {
                $this->DATA["remarks"] = "error";
                $this->DATA["message"] = "Comment not found.";
                return response()->json($this->DATA, 404);
            }

            // Check if user is owner or admin
            $user = Auth::user();
            if ($comment->user_id !== $user->id && $user->Profile != 1) {
                $this->DATA["remarks"] = "error";
                $this->DATA["message"] = "Unauthorized to delete this comment.";
                return response()->json($this->DATA, 403);
            }

            $comment->update([
                'is_deleted' => 1,
                'updated_by' => Auth::id(),
            ]);

            // Also soft delete all replies
            Comments::where('reply_id', $comment->id)
                ->update([
                    'is_deleted' => 1,
                    'updated_by' => Auth::id(),
                ]);

            DB::commit();

            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Data successfully tag deleted in database!";

        } catch (\Exception $e) {
            DB::rollBack();
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = $e->getMessage();
        }

        return response()->json($this->DATA);
    }

    /**
     * ==================== LIKES ====================
     */

    public function toggleLike(Request $request)
    {
        $validator = \Validator::make($request->all(), Likes::rules($request), Likes::$messages);

        if ($validator->fails()) {
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "Please check fields.";
            $this->DATA["data"]["inputErr"] = $validator->errors();
            return response()->json($this->DATA);
        }

        // Must provide either announcement or comment UUID
        if (!$request->announcement_uuid && !$request->comment_uuid) {
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "Please provide either announcement or comment to like.";
            return response()->json($this->DATA);
        }

        DB::beginTransaction();
        try {
            $userId = Auth::id();
            $announcementId = null;
            $commentId = null;

            if ($request->announcement_uuid) {
                $announcement = Announcements::where('uuid', $request->announcement_uuid)
                    ->where('is_deleted', 0)
                    ->firstOrFail();
                $announcementId = $announcement->id;
            }

            if ($request->comment_uuid) {
                $comment = Comments::where('uuid', $request->comment_uuid)
                    ->where('is_deleted', 0)
                    ->firstOrFail();
                $commentId = $comment->id;
            }

            // Check if already liked
            $existingLike = Likes::where('user_id', $userId)
                ->where(function($query) use ($announcementId, $commentId) {
                    if ($announcementId) {
                        $query->where('announcement_id', $announcementId);
                    }
                    if ($commentId) {
                        $query->where('comment_id', $commentId);
                    }
                })
                ->first();

            if ($existingLike) {
                // Unlike
                $existingLike->delete();
                $action = "unliked";
            } else {
                // Like
                $like = new Likes([
                    'user_id' => $userId,
                    'announcement_id' => $announcementId,
                    'comment_id' => $commentId,
                ]);
                $like->save();
                $action = "liked";
            }

            // Get updated likes count
            $likesCount = Likes::where(function($query) use ($announcementId, $commentId) {
                    if ($announcementId) {
                        $query->where('announcement_id', $announcementId);
                    }
                    if ($commentId) {
                        $query->where('comment_id', $commentId);
                    }
            })
            ->count();

            DB::commit();

            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = ucfirst($action) . " successfully!";
            $this->DATA["data"]["action"] = $action;
            $this->DATA["data"]["likes_count"] = $likesCount;

        } catch (\Exception $e) {
            DB::rollBack();
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = $e->getMessage();
        }

        return response()->json($this->DATA);
    }

    public function loadLikes(Request $request)
    {
        try {
            $query = Likes::with('user:id,uuid,username');

            if ($request->announcement_uuid) {
                $announcement = Announcements::where('uuid', $request->announcement_uuid)
                    ->where('is_deleted', 0)
                    ->firstOrFail();
                $query->where('announcement_id', $announcement->id);
            }

            if ($request->comment_uuid) {
                $comment = Comments::where('uuid', $request->comment_uuid)
                    ->where('is_deleted', 0)
                    ->firstOrFail();
                $query->where('comment_id', $comment->id);
            }

            $likes = $query->get();

            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Likes loaded successfully!";
            $this->DATA["data"]["likes"] = $likes;
            $this->DATA["data"]["count"] = $likes->count();

        } catch (\Exception $e) {
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = $e->getMessage();
        }

        return response()->json($this->DATA);
    }
}