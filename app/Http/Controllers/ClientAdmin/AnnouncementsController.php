<?php

namespace App\Http\Controllers\ClientAdmin;

use App\Http\Controllers\Controller;
use App\Models\Announcements;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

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

    protected function isAdmin($user)
    {
        return $user->Super_Admin == 1;
    }

    public function announcementMinData(Request $request)
    {
        $this->DATA["data"]["items"] = Announcements::where('is_deleted', 0)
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
                ->where('is_active', 1)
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
                    $announcement->author = 'Admin Office';
                    $announcement->date = $announcement->created_at->toISOString();

                    // Set author and date for display
                    $announcement->author = $announcement->user ? $announcement->user->username : 'Admin Office';
                    $announcement->date = $announcement->created_at;

                    // Map comments to add user_has_liked flag
                    if ($announcement->comments) {
                        $announcement->comments->map(function($comment) use ($user) {
                            $comment->user_has_liked = $user && $comment->likes->isNotEmpty();
                            unset($comment->likes);

                            // Set permissions
                            $comment->is_owner = $comment->user_id == $user->id;
                            $comment->is_admin = $this->isAdmin($user);

                            // Map replies to add user_has_liked flag
                            if ($comment->replies) {
                                $comment->replies->map(function($reply) use ($user) {
                                    $reply->user_has_liked = $user && $reply->likes->isNotEmpty();
                                    unset($reply->likes);

                                    // Set permissions for replies
                                    $reply->is_owner = $reply->user_id == $user->id;
                                    $reply->is_admin = $this->isAdmin($user);

                                    return $reply;
                                });
                            }

                            return $comment;
                        });
                    }

                    return $announcement;
                });
              /*   ->map(function($announcement) use ($user) {
                    $announcement->user_has_liked = $user && $announcement->likes->isNotEmpty();
                    unset($announcement->likes); // Remove the likes collection after checking
                    return $announcement;
                }); */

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
                $this->DATA["message"] = "Data not found.";
                return response()->json($this->DATA, 404);
            }

            $announcement->user_has_liked = $user && $announcement->likes->isNotEmpty();
            unset($announcement->likes);
            $announcement->author = 'Admin Office';
            $announcement->date = $announcement->created_at->toISOString();

            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Data found successfully!";
            $this->DATA["data"]["announcement"] = $announcement;

        } catch (\Exception $e) {
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = $e->getMessage();
        }

        return response()->json($this->DATA);
    }

    public function saveAnnouncement(Request $request)
    {
        $validator = \Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'is_active' => 'sometimes|boolean'
        ]);

        if ($validator->fails()) {
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "Please check fields.";
            $this->DATA["data"]["inputErr"] = $validator->errors();
            return response()->json($this->DATA);
        }

        DB::beginTransaction();
        try {
            $announcement = Announcements::create([
                'uuid' => Str::uuid(),
                'user_id' => Auth::id(),
                'title' => $request->title,
                'content' => $request->content,
                'is_active' => $request->is_active ?? 1,
                'created_by' => Auth::id(),
            ]);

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
        $validator = \Validator::make($request->all(), [
            'id' => 'required|string',
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'is_active' => 'sometimes|boolean'
        ]);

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
                ->firstOrFail();

            // Authorization check
            $user = Auth::user();
            if ($announcement->user_id !== $user->id && !$this->isAdmin($user)) {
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
            $this->DATA["message"] = $e->getMessage();
        }

        return response()->json($this->DATA);
    }

    public function deleteAnnouncement(Request $request)
    {
        if (!$request->has('id')) {
            $this->DATA["message"] = "ID is required.";
            return response()->json($this->DATA, 400);
        }

        DB::beginTransaction();
        try {
            $announcement = Announcements::where('uuid', $request->id)
                ->where('is_deleted', 0)
                ->firstOrFail();

            // Authorization check
            $user = Auth::user();
            if ($announcement->user_id !== $user->id && !$this->isAdmin($user)) {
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
            $this->DATA["message"] = "Announcement successfully deleted!";

        } catch (\Exception $e) {
            DB::rollBack();
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = $e->getMessage();
        }

        return response()->json($this->DATA);
    }

    public function loadArchivedAnnouncements(Request $request)
    {
        try {
            $archivedAnnouncements = Announcements::where('is_deleted', 1)
                ->with('user:id,uuid,username')
                ->orderBy('updated_at', 'desc')
                ->get()
                ->map(function($announcement) {
                    return [
                        'uuid' => $announcement->uuid,
                        'title' => $announcement->title,
                        'content' => $announcement->content,
                        'author' => $announcement->user ? $announcement->user->username : 'Unknown',
                        'deleted_at' => $announcement->updated_at->format('M d, Y H:i'),
                    ];
                });

            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Archived announcements loaded successfully!";
            $this->DATA["data"]["archived_announcements"] = $archivedAnnouncements;

        } catch (\Exception $e) {
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = $e->getMessage();
        }

        return response()->json($this->DATA);
    }

    public function restoreAnnouncement(Request $request)
    {
        if (!$request->has('id')) {
            $this->DATA["message"] = "ID is required.";
            return response()->json($this->DATA, 400);
        }

        DB::beginTransaction();
        try {
            $announcement = Announcements::where('uuid', $request->id)
                ->where('is_deleted', 1)
                ->firstOrFail();

            // Authorization check
            $user = Auth::user();
            if ($announcement->user_id !== $user->id && !$this->isAdmin($user)) {
                $this->DATA["remarks"] = "error";
                $this->DATA["message"] = "Unauthorized to restore this announcement.";
                return response()->json($this->DATA, 403);
            }

            $announcement->update([
                'is_deleted' => 0,
                'updated_by' => Auth::id(),
            ]);

            DB::commit();

            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Announcement successfully restored!";

        } catch (\Exception $e) {
            DB::rollBack();
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = $e->getMessage();
        }

        return response()->json($this->DATA);
    }

    public function permanentDeleteAnnouncement(Request $request)
    {
        if (!$request->has('id')) {
            $this->DATA["message"] = "ID is required.";
            return response()->json($this->DATA, 400);
        }

        DB::beginTransaction();
        try {
            $announcement = Announcements::where('uuid', $request->id)
                ->where('is_deleted', 1)
                ->firstOrFail();

            // Authorization check
            $user = Auth::user();
            if ($announcement->user_id !== $user->id && !$this->isAdmin($user)) {
                $this->DATA["remarks"] = "error";
                $this->DATA["message"] = "Unauthorized to permanently delete this announcement.";
                return response()->json($this->DATA, 403);
            }

            // Permanently delete the announcement
            $announcement->delete();

            DB::commit();

            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Announcement permanently deleted!";

        } catch (\Exception $e) {
            DB::rollBack();
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = $e->getMessage();
        }

        return response()->json($this->DATA);
    }
}