
@extends('adminlte::page')

@section('title', 'Home')

@section('content_header')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <div class="page-header d-flex justify-content-between align-items-center">
        <h1>Announcements</h1>
    </div>
@stop

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            <div id="announcement-container">
                @foreach($announcements as $announcement)
                    <div class="card announcement-card" data-announcement-id="{{ $announcement->id }}">
                        <div class="card-header">
                            <h5 class="card-title mb-0">{{ $announcement->title }}</h5>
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
@stop

@section('css')
    <link rel="stylesheet" href="{{ asset('css/parent.css') }}">
@stop

@section('js')
    <script src="{{ asset('js/app.js') }}"></script>
    <script src="{{ asset('js/parent/home.js') }}"></script>
@stop
