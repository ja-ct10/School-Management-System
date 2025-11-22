<?php

namespace App\Http\Controllers\ClientAdmin;

use App\Http\Controllers\Controller;
use App\Models\Announcements;
use App\Models\Comments;
use App\Models\Likes;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LikesController extends Controller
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

    public function toggleLike(Request $request)
    {
        $validator = \Validator::make($request->all(), [
            'announcement_uuid' => 'required_without:comment_uuid|string',
            'comment_uuid' => 'required_without:announcement_uuid|string',
        ], [
            'announcement_uuid.required_without' => 'Either announcement or comment must be provided.',
            'comment_uuid.required_without' => 'Either announcement or comment must be provided.',
        ]);

        if ($validator->fails()) {
            $this->DATA["remarks"] = "warning";
            $this->DATA["message"] = "Please check fields.";
            $this->DATA["data"]["inputErr"] = $validator->errors();
            return response()->json($this->DATA);
        }

        DB::beginTransaction();
        try {
            $userId = Auth::id();
            $announcementId = null;
            $commentId = null;

            // Resolve announcement ID
            if ($request->announcement_uuid) {
                $announcement = Announcements::where('uuid', $request->announcement_uuid)
                    ->where('is_deleted', 0)
                    ->firstOrFail();
                $announcementId = $announcement->id;
            }

            // Resolve comment ID
            // Resolve comment ID
            if ($request->comment_uuid) {
                $comment = Comments::where('uuid', $request->comment_uuid)
                    ->where('is_deleted', 0)
                    ->first();

                if (!$comment) {
                    // Try finding by ID if UUID fails
                    $comment = Comments::where('id', $request->comment_uuid)
                        ->where('is_deleted', 0)
                        ->first();
                }

                if (!$comment) {
                    throw new \Exception("Comment not found.");
                }

                $commentId = $comment->id;
            }

            // Use firstOrCreate with delete to handle race conditions
            $likeQuery = Likes::where('user_id', $userId);
            
            if ($announcementId) {
                $likeQuery->where('announcement_id', $announcementId)
                         ->whereNull('comment_id');
            }
            
            if ($commentId) {
                $likeQuery->where('comment_id', $commentId)
                         ->whereNull('announcement_id');
            }

            $existingLike = $likeQuery->first();

            if ($existingLike) {
                // Unlike
                $existingLike->delete();
                $action = "unliked";
                $userHasLiked = false;
            } else {
                // Like - using firstOrCreate to prevent duplicates
                Likes::firstOrCreate([
                    'user_id' => $userId,
                    'announcement_id' => $announcementId,
                    'comment_id' => $commentId,
                ]);
                $action = "liked";
                $userHasLiked = true;
            }

            // Get updated likes count
            $countQuery = Likes::query();
            
            if ($announcementId) {
                $countQuery->where('announcement_id', $announcementId);
            }
            
            if ($commentId) {
                $countQuery->where('comment_id', $commentId);
            }
            
            $likesCount = $countQuery->count();

            DB::commit();

            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = ucfirst($action) . " successfully!";
            $this->DATA["data"]["action"] = $action;
            $this->DATA["data"]["user_has_liked"] = $userHasLiked;
            $this->DATA["data"]["likes_count"] = $likesCount;

        }
        catch (\Exception $e) {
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

            $likes = $query->latest()->get();

            $this->DATA["remarks"] = "success";
            $this->DATA["message"] = "Likes loaded successfully!";
            $this->DATA["data"]["likes"] = $likes;
            $this->DATA["data"]["count"] = $likes->count();

        } 
        catch (\Exception $e) {
            $this->DATA["remarks"] = "error";
            $this->DATA["message"] = $e->getMessage();
        }

        return response()->json($this->DATA);
    }
}