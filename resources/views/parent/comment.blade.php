@php
    // This is a recursive partial for rendering comments and replies
    // $item can be either a comment or reply
    // $depth tracks nesting level for styling
    $depth = $depth ?? 0;
    $isReply = $isReply ?? false;
    $itemClass = $isReply ? 'reply' : 'comment';
    $itemId = $isReply ? "reply-{$item->id}" : "comment-{$item->id}";
    $marginLeft = $depth * 20;
@endphp

<div class="{{ $itemClass }}" id="{{ $itemId }}" @if($isReply) data-reply-id="{{ $item->id }}" @else data-comment-id="{{ $item->id }}" @endif style="margin-left: {{ $marginLeft }}px;">
    <div class="d-flex justify-content-between align-items-start">
        <div class="flex-grow-1">
            <strong>{{ $item->user_name }}</strong>
            <small class="text-muted">{{ \Carbon\Carbon::parse($item->created_at)->diffForHumans() }}</small>
            <p class="mb-1">{{ $item->text }}</p>
            <div class="comment-actions">
                <button class="btn btn-link p-0 like-btn {{ $item->is_liked ? 'liked' : '' }}" data-type="{{ $isReply ? 'reply' : 'comment' }}" data-id="{{ $item->id }}">
                    <i class="fas fa-thumbs-up {{ $item->is_liked ? 'text-primary' : '' }}"></i>
                    <span class="like-count">{{ $item->likes_count }}</span>
                </button>
                <a href="#" class="reply-link ml-2">Reply</a>
                @if($item->replies->count() > 0)
                    <a href="#" class="view-replies-link ml-2" data-comment-id="{{ $item->id }}">
                        <i class="fas fa-reply"></i> View {{ $item->replies->count() }} {{ $item->replies->count() == 1 ? 'reply' : 'replies' }}
                    </a>
                @endif
                @if($item->is_owner)
                    <a href="#" class="edit-{{ $isReply ? 'reply' : 'comment' }} ml-2">Edit</a>
                    <a href="#" class="delete-{{ $isReply ? 'reply' : 'comment' }} ml-2">Delete</a>
                @endif
            </div>
            <div class="reply-form mt-2" style="display: none;">
                <form class="add-reply-form">
                    <div class="form-group">
                        <textarea class="form-control" rows="2" placeholder="Write a reply..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Reply</button>
                    <button type="button" class="btn btn-secondary btn-sm cancel-reply">Cancel</button>
                </form>
            </div>
            @if($item->replies->count() > 0)
                <div class="replies mt-3" id="replies-{{ $item->id }}" style="display: none;">
                    @foreach($item->replies as $reply)
                        @include('parent.comment', ['item' => $reply, 'isReply' => true, 'depth' => $depth + 1])
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
