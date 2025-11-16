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

@php
    // TEMPORARY SAMPLE DATA - Remove when backend is ready
    $announcements = collect([
        (object)[
            'id' => 1,
            'title' => 'School Year 2025-2026 Enrollment Now Open',
            'content' => 'We are pleased to announce that enrollment for the upcoming school year 2025-2026 is now open. Please visit the Enrollments section to complete your registration.',
            'date' => '2025-10-28',
            'author' => 'Admin Office',
            'likes_count' => 15,
            'is_liked' => false,
            'comments_count' => 3,
            'comments' => collect([
                (object)[
                    'id' => 1,
                    'user_name' => 'Maria Santos',
                    'text' => 'Thank you for the information!',
                    'created_at' => '2025-10-29',
                    'is_owner' => false,
                    'likes_count' => 3,
                    'is_liked' => true,
                    'replies' => collect([
                        (object)['id' => 4, 'user_name' => 'Admin Office', 'text' => 'You\'re welcome!', 'created_at' => '2025-10-29', 'is_owner' => false, 'likes_count' => 1, 'is_liked' => false, 'replies' => collect([])]
                    ])
                ],
                (object)[
                    'id' => 2,
                    'user_name' => 'Juan Dela Cruz',
                    'text' => 'What are the requirements needed?',
                    'created_at' => '2025-10-30',
                    'is_owner' => false,
                    'likes_count' => 5,
                    'is_liked' => false,
                    'replies' => collect([])
                ],
            ])
        ],
        (object)[
            'id' => 2,
            'title' => 'Parent-Teacher Conference Schedule',
            'content' => 'Parent-Teacher conferences will be held on November 15-16, 2025. Please check your email for your scheduled time slot.',
            'date' => '2025-10-25',
            'author' => 'Academic Affairs',
            'likes_count' => 8,
            'is_liked' => true,
            'comments_count' => 2,
            'comments' => collect([
                (object)[
                    'id' => 3,
                    'user_name' => 'Ana Reyes',
                    'text' => 'Looking forward to meeting the teachers.',
                    'created_at' => '2025-10-26',
                    'is_owner' => false,
                    'likes_count' => 2,
                    'is_liked' => false,
                    'replies' => collect([
                        (object)['id' => 5, 'user_name' => 'Teacher John', 'text' => 'We look forward to meeting you too!', 'created_at' => '2025-10-26', 'is_owner' => false, 'likes_count' => 0, 'is_liked' => false, 'replies' => collect([])]
                    ])
                ],
            ])
        ],
        (object)[
            'id' => 3,
            'title' => 'Payment Reminder',
            'content' => 'This is a friendly reminder that tuition payments are due on November 15, 2025. Please ensure timely payment to avoid late fees.',
            'date' => '2025-10-20',
            'author' => 'Finance Department',
            'likes_count' => 12,
            'is_liked' => false,
            'comments_count' => 0,
            'comments' => collect([])
        ],
    ]);
@endphp

@extends('adminlte::page')

@section('title', 'Home')

@section('content_header')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <div class="page-header d-flex justify-content-between align-items-center">
        <h1>Announcements</h1>
        <button class="btn btn-primary" id="add-announcement-btn">
            <i class="fas fa-plus"></i> Add Announcement
        </button>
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
@stop

@section('css')
    <link rel="stylesheet" href="{{ asset('css/parent.css') }}">
@stop

@section('js')
    <script src="{{ asset('js/app.js') }}"></script>
    <script src="{{ asset('js/client-admin/home.js') }}"></script>
@stop