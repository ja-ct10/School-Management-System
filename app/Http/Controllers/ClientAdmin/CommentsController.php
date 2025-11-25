<?php

namespace App\Http\Controllers\ClientAdmin;

use App\Http\Controllers\Controller;
use App\Models\Announcements;
use App\Models\Comments;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CommentsController extends Controller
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

    protected function isAdmin($user)
    {
        return $user->Super_Admin == 1;
    }

    public function minCommentsData(Request $request)
    {
        $this->DATA["data"]["items"] = Comments::where('is_deleted', 0)
            ->select('id as _uuid', 'comment_text', 'is_active')
            ->get();

        if ($this->DATA["data"]["items"]->isNotEmpty()) {
            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Data found successfully!";
        }

        return response()->json($this->DATA);
    }

    public function loadComments(Request $request)
    {
        if (!$request->has('announcement_id')) {
            return response()->json($this->DATA);
        }

        try {
            $announcement = Announcements::where('uuid', $request->announcement_id)
                ->where('is_deleted', 0)
                ->firstOrFail();

            $user = Auth::user();

            $comments = Comments::where('announcement_id', $announcement->id)
                ->where('is_deleted', 0)
                ->where('is_active', 1)
                ->whereNull('reply_id')
                ->with([
                    'user:id,uuid,username',
                    'replies' => function($query) use ($user) {
                        $query->where('is_deleted', 0)
                            ->where('is_active', 1)
                            ->with(['user:id,uuid,username'])
                            ->withCount('likes as likes_count')
                            ->when($user, function($q) use ($user) {
                                $q->with(['likes' => function($likeQuery) use ($user) {
                                    $likeQuery->where('user_id', $user->id);
                                }]);
                            });
                    }
                ])
                ->withCount('likes as likes_count')
                ->when($user, function($query) use ($user) {
                    $query->with(['likes' => function($q) use ($user) {
                        $q->where('user_id', $user->id);
                    }]);
                })
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function($comment) use ($user) {
                    $comment->user_has_liked = $user && $comment->likes->isNotEmpty();
                    unset($comment->likes);
                    
                    // Map replies to add user_has_liked flag
                    if ($comment->replies) {
                        $comment->replies->map(function($reply) use ($user) {
                            $reply->user_has_liked = $user && $reply->likes->isNotEmpty();
                            unset($reply->likes);
                            return $reply;
                        });
                    }
                    
                    return $comment;
                });

            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Comments loaded successfully!";
            $this->DATA["data"]["comments"] = $comments;

        } 
        catch (\Exception $e) {
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = $e->getMessage();
        }

        return response()->json($this->DATA);
    }

    public function loadComment(Request $request)
    {
        if (!$request->has('id')) {
            return response()->json($this->DATA);
        }

        try {
            $user = Auth::user();

            $comment = Comments::where('uuid', $request->id)
                ->where('is_deleted', 0)
                ->where('is_active', 1)
                ->with([
                    'user:id,uuid,username',
                    'replies' => function ($query) use ($user) {
                        $query->where('is_deleted', 0)
                            ->where('is_active', 1)
                            ->with(['user:id,uuid,username'])
                            ->withCount('likes as likes_count')
                            ->when($user, function($q) use ($user) {
                                $q->with(['likes' => function($likeQuery) use ($user) {
                                    $likeQuery->where('user_id', $user->id);
                                }]);
                            });
                    }
                ])
                ->withCount('likes as likes_count')
                ->when($user, function($query) use ($user) {
                    $query->with(['likes' => function($q) use ($user) {
                        $q->where('user_id', $user->id);
                    }]);
                })
                ->firstOrFail();

            $comment->user_has_liked = $user && $comment->likes->isNotEmpty();
            unset($comment->likes);

            // Map replies to add user_has_liked flag
            if ($comment->replies) {
                $comment->replies->map(function ($reply) use ($user) {
                    $reply->user_has_liked = $user && $reply->likes->isNotEmpty();
                    unset($reply->likes);
                    return $reply;
                });
            }

            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Comment loaded successfully!";
            $this->DATA["data"]["comment"] = $comment;

        } 
        catch (\Exception $e) {
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = $e->getMessage();
        }

        return response()->json($this->DATA);
    }

    public function saveComment(Request $request)
    {
        $validator = \Validator::make($request->all(), [
            'announcement_uuid' => 'required|string',
            'comment_text' => 'required|string',
            'reply_id' => [
                'nullable',
                'integer',
                'exists:comments,id',
            ]
        ]);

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

            $comment = Comments::create([
                'uuid' => Str::uuid(),
                'user_id' => Auth::id(),
                'announcement_id' => $announcement->id,
                'reply_id' => $request->reply_id,
                'comment_text' => $request->comment_text,
                'created_by' => Auth::id(),
            ]);

            $comment->load('user:id,uuid,username');
            $comment->loadCount('likes as likes_count');
            $comment->user_has_liked = false;

            DB::commit();

            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = $request->reply_id ? "Reply posted successfully!" : "Comment posted successfully!";
            $this->DATA["data"]["comment"] = $comment;

        } 
        catch (\Exception $e) {
            DB::rollBack();
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = $e->getMessage();
        }

        return response()->json($this->DATA);
    }

    public function updateComment(Request $request)
    {
        $validator = \Validator::make($request->all(), [
            'id' => 'required|string',
            'comment_text' => 'required|string'
        ]);

        if ($validator->fails()) {
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "Please check fields.";
            $this->DATA["data"]["inputErr"] = $validator->errors();
            return response()->json($this->DATA);
        }

        DB::beginTransaction();
        try {
            $comment = Comments::where('id', $request->id)
                ->where('is_deleted', 0)
                ->firstOrFail();

            // Authorization check - Users can only edit their own comments
            $user = Auth::user();
            if ($comment->user_id !== $user->id) {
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

        } 
        catch (\Exception $e) {
            DB::rollBack();
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = $e->getMessage();
        }

        return response()->json($this->DATA);
    }

    public function deleteComment(Request $request)
    {
        if (!$request->has('id')) {
            $this->DATA["message"] = "ID is required.";
            return response()->json($this->DATA, 400);
        }

        DB::beginTransaction();
        try {
            $comment = Comments::where('id', $request->id)
                ->where('is_deleted', 0)
                ->firstOrFail();

            // Authorization check
            $user = Auth::user();
            if ($comment->user_id !== $user->id && !$this->isAdmin($user)) {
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
                ->where('is_deleted', 0)
                ->update([
                    'is_deleted' => 1,
                    'updated_by' => Auth::id(),
                ]);

            DB::commit();

            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Comment successfully deleted!";

        }  
        catch (\Exception $e) {
            DB::rollBack();
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = $e->getMessage();
        }

        return response()->json($this->DATA);
    }
}