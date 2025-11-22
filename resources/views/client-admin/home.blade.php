{{-- TODO BACKEND: Create ClientAdmin/HomeController@index method
    Required Data to Pass:
    -------------------
    $announcements = Collection of announcements with:
        - id (int)
        - title (string)
        - content (text)
        - author (string) - Default: 'Admin Office'
        - date/published_at (Carbon/formatted date)
        - likes_count (int)
        - is_liked (boolean) - true if current user liked it
        - comments (Collection) with:
            * id (int)
            * user_name (string) - from user relationship
            * text (string)
            * created_at (formatted date)
            * is_owner (boolean) - true if comment.user_id == auth()->id()
            * likes_count (int)
            * is_liked (boolean) - true if current user liked the comment
            * replies (Collection) - nested comments with same structure
        - comments_count (int)
    $currentUser = Current authenticated user:
        - id (int)
        - name (string)
    Example Controller Code:
    ------------------------
    $announcements = Announcement::with(['comments.user', 'comments.replies.user', 'likes'])
        ->latest('published_at')
        ->get()
        ->map(function($announcement) {
            $announcement->is_liked = $announcement->likes->contains('user_id', auth()->id());
            $announcement->comments->transform(function($comment) {
                $comment->is_owner = $comment->user_id === auth()->id();
                $comment->user_name = $comment->user->name;
                $comment->is_liked = $comment->likes->contains('user_id', auth()->id());
                $comment->replies->transform(function($reply) {
                    $reply->is_owner = $reply->user_id === auth()->id();
                    $reply->user_name = $reply->user->name;
                    $reply->is_liked = $reply->likes->contains('user_id', auth()->id());
                    return $reply;
                });
                return $comment;
            });
            return $announcement;
        });
    return view('client-admin.home', compact('announcements'));
--}}


@extends('adminlte::page')

@section('title', 'Home')

@section('content_header')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <div class="page-header d-flex justify-content-between align-items-center">
        <h1>Announcements</h1>
        <div>
            <button class="btn btn-secondary mr-2" id="archive-btn">
                <i class="fas fa-archive"></i> Archive
            </button>
            <button class="btn btn-primary" id="add-announcement-btn">
                <i class="fas fa-plus"></i> Add Announcement
            </button>
        </div>
    </div>
@stop

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            <div id="announcement-container">
                @foreach($announcements as $announcement)
                    <div class="card announcement-card" data-announcement-id="{{ $announcement->id }}">
                        <div class="card-header">
                            <h5 class="card-title mb-0 float-left">{{ $announcement->title }}</h5>
                            <div class="card-tools float-right">
                                <button type="button" class="btn btn-tool edit-announcement" title="Edit" data-id="{{ $announcement->id }}">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button type="button" class="btn btn-tool delete-announcement" title="Delete" data-id="{{ $announcement->id }}">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <p class="card-text">{{ $announcement->content }}</p>
                        </div>
                        <div class="card-footer">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <button class="btn btn-link p-0 like-btn {{ $announcement->is_liked ? 'liked' : '' }}" data-type="announcement" data-id="{{ $announcement->id }}">
                                        <i class="fas fa-thumbs-up {{ $announcement->is_liked ? 'text-primary' : '' }}"></i>
                                        <span class="like-count">{{ $announcement->likes_count }}</span>
                                    </button>
                                    <a href="#" class="card-link ml-3 toggle-comments" data-target="#comments-{{ $announcement->id }}">
                                        <i class="fas fa-comments"></i> Comments ({{ $announcement->comments_count }})
                                    </a>
                                </div>
                                <small class="text-muted">By {{ $announcement->author }} on {{ \Carbon\Carbon::parse($announcement->date)->format('M d, Y') }}</small>
                            </div>
                            <div id="comments-{{ $announcement->id }}" class="collapse mt-3">
                                <div class="comment-section">
                                    @forelse($announcement->comments as $comment)
                                        @include('parent.comment', ['item' => $comment, 'isReply' => false])
                                    @empty
                                        <p>No comments yet.</p>
                                    @endforelse
                                </div>
                                <form class="add-comment-form mt-3" data-announcement-id="{{ $announcement->id }}">
                                    <div class="form-group">
                                        <textarea class="form-control" rows="2" placeholder="Write a comment..." required></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-sm">Post Comment</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Announcement Modal -->
    <div class="modal fade" id="announcement-modal" tabindex="-1" role="dialog" aria-labelledby="announcement-modal-label" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="announcement-modal-label">Add New Announcement</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="announcement-form">
                    <div class="modal-body">
                        <input type="hidden" name="id" value="">
                        <div class="form-group">
                            <label for="announcement-title">Title</label>
                            <input type="text" class="form-control" id="announcement-title" name="title" required>
                        </div>
                        <div class="form-group">
                            <label for="announcement-content">Content</label>
                            <textarea class="form-control" id="announcement-content" name="content" rows="4" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Announcement</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="delete-announcement-modal" tabindex="-1" role="dialog" aria-labelledby="delete-announcement-modal-label" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="delete-announcement-modal-label">Confirm Deletion</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    Are you sure you want to delete this announcement? This action cannot be undone.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirm-delete-announcement-btn">Delete</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Archive Modal -->
    <div class="modal fade" id="archive-modal" tabindex="-1" role="dialog" aria-labelledby="archive-modal-label" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="archive-modal-label">Archived Announcements</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div id="archive-container">
                        <!-- Archived announcements will be loaded here -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@stop

@section('css')
    <link rel="stylesheet" href="{{ asset('css/parent.css') }}">
@stop

@section('js')
    <script src="{{ asset('js/app.js') }}"></script>
    <script src="{{ asset('js/client-admin/home.js') }}"></script>
@stop