{{-- 
    This partial is for rendering comments and replies
    Expected props:
    - $item: comment/reply object
    - $isReply: boolean (true if this is a reply)
    - $depth: integer (optional, for nested indentation, defaults to 0)
--}}

@php
    $depth = $depth ?? 0;
    $marginLeft = $depth * 20;
    $itemClass = $isReply ? 'reply' : 'comment';
    $itemId = $isReply ? "reply-{$item->id}" : "comment-{$item->id}";
    $dataAttr = $isReply ? "data-reply-id=\"{$item->id}\"" : "data-comment-id=\"{$item->id}\"";
    $likedClass = $item->is_liked ? 'liked' : '';
    $likedIconClass = $item->is_liked ? 'text-primary' : '';
@endphp

<div class="{{ $itemClass }}" id="{{ $itemId }}" {!! $dataAttr !!} style="margin-left: {{ $marginLeft }}px;">
    <div class="d-flex justify-content-between align-items-start">
        <div class="flex-grow-1">
            <strong>{{ $item->user_name ?? 'N/A' }}</strong>
            <small class="text-muted">{{ $item->created_at ? \Carbon\Carbon::parse($item->created_at)->format('M d, Y') : 'N/A' }}</small>
            <p class="mb-1">{{ $item->comment_text ?? 'N/A' }}</p>
            
            <div class="comment-actions">
                <button class="btn btn-link p-0 like-btn {{ $likedClass }}" data-type="{{ $isReply ? 'reply' : 'comment' }}" data-id="{{ $item->id }}">
                    <i class="fas fa-thumbs-up {{ $likedIconClass }}"></i>
                    <span class="like-count">{{ $item->likes_count ?? 0 }}</span>
                </button>
                @if(!$isReply)
                    <a href="#" class="reply-link ml-2" data-comment-id="{{ $item->id }}">Reply</a>
                @endif

                @if(isset($item->replies) && $item->replies->count() > 0)
                    <a href="#" class="view-replies-link ml-2" data-comment-id="{{ $item->id }}">
                        <i class="fas fa-reply"></i> View {{ $item->replies->count() }} {{ $item->replies->count() == 1 ? 'reply' : 'replies' }}
                    </a>
                @endif

                @if($item->is_owner ?? false)
                    <a href="#" class="edit-{{ $isReply ? 'reply' : 'comment' }} ml-2" data-id="{{ $item->id }}">Edit</a>
                    <a href="#" class="delete-{{ $isReply ? 'reply' : 'comment' }} ml-2" data-id="{{ $item->id }}">Delete</a>
                @elseif($item->is_admin ?? false)
                    <a href="#" class="delete-{{ $isReply ? 'reply' : 'comment' }} ml-2" data-id="{{ $item->id }}">Delete</a>
                @endif
            </div>

            {{-- Reply Form (Hidden by default) --}}
            @if(!$isReply)
                <div class="reply-form mt-2" style="display: none;">
                    <form class="add-reply-form" data-comment-id="{{ $item->id }}">
                        <div class="form-group">
                            <textarea class="form-control" rows="2" placeholder="Write a reply..." required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Reply</button>
                        <button type="button" class="btn btn-secondary btn-sm cancel-reply">Cancel</button>
                    </form>
                </div>
            @endif
            
            {{-- Nested Replies Container --}}
            @if(isset($item->replies) && $item->replies->count() > 0)
                <div class="replies mt-3" id="replies-{{ $item->id }}" style="display: none;">
                    @foreach($item->replies as $reply)
                        @include('parent.comment', ['item' => $reply, 'isReply' => true, 'depth' => $depth + 1])
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>