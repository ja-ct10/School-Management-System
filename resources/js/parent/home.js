/**
 * Parent Home - Announcements Module
 *
 * TODO BACKEND: This module requires 3 API endpoints
 *
 * 1. POST /api/announcements/{id}/comments - Add new comment
 *    Request: { text: string }
 *    Response: { success: bool, message: string, comment: {...} }
 *
 * 2. PUT /api/comments/{id} - Update existing comment
 *    Request: { text: string }
 *    Response: { success: bool, message: string, comment: {...} }
 *
 * 3. DELETE /api/comments/{id} - Delete comment
 *    Response: { success: bool, message: string }
 *
 * All endpoints should:
 * - Require authentication (auth:sanctum middleware)
 * - Validate CSRF token
 * - Check user authorization (user can only edit/delete own comments)
 * - Return consistent JSON responses
 */

// Use YOUR existing JavaScript patterns:
// - Do you use jQuery or vanilla JS?
// - Do you use modules/classes or functions?
// - What's your error handling pattern?
// - How do you show notifications (toastr, sweet alert, custom)?

// IMPORTANT: Include commented-out fetch() calls with detailed TODO

/*
TODO BACKEND: Uncomment this when API endpoint is ready

fetch(`/api/announcements/${announcementId}/comments`, {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
    },
    body: JSON.stringify({ text: commentText })
})
.then(response => response.json())
.then(data => {
    if (data.success) {
        // Handle success
    }
})
.catch(error => console.error('Error:', error));
*/

// TEMPORARY: Working simulation for frontend testing
setTimeout(() => {
    // Simulate successful operation
    console.log('TEMPORARY: Using simulated data - remove when backend ready');
}, 500);

$(document).ready(function() {
    // Initialize comment functionality
    initializeComments();

    // Handle like button clicks
    $(document).on('click', '.like-btn', function(e) {
        e.preventDefault();
        const btn = $(this);
        const type = btn.data('type');
        const id = btn.data('id');
        const isLiked = btn.hasClass('liked');

        // TODO BACKEND: Replace with actual API call
        toggleLikeSimulation(type, id, btn, isLiked);
    });

    // Handle comment form submissions
    $(document).on('submit', '.add-comment-form', function(e) {
        e.preventDefault();
        const form = $(this);
        const announcementId = form.closest('.announcement-card').data('announcement-id');
        const commentText = form.find('textarea').val().trim();

        if (!commentText) {
            showNotification('Please enter a comment.', 'warning');
            return;
        }

        // TODO BACKEND: Replace with actual API call
        addCommentSimulation(announcementId, commentText, form);
    });

    // Handle reply link clicks
    $(document).on('click', '.reply-link', function(e) {
        e.preventDefault();
        const commentElement = $(this).closest('.comment');
        const replyForm = commentElement.find('.reply-form');

        if (replyForm.is(':visible')) {
            replyForm.hide();
        } else {
            // Hide other reply forms
            $('.reply-form').hide();
            replyForm.show();
        }
    });

    // Handle view replies link clicks
    $(document).on('click', '.view-replies-link', function(e) {
        e.preventDefault();
        const commentId = $(this).data('comment-id');
        const repliesContainer = $(`#replies-${commentId}`);
        const link = $(this);

        if (repliesContainer.is(':visible')) {
            repliesContainer.hide();
            link.html(`<i class="fas fa-reply"></i> View ${repliesContainer.find('.reply').length} ${repliesContainer.find('.reply').length == 1 ? 'reply' : 'replies'}`);
        } else {
            repliesContainer.show();
            link.html(`<i class="fas fa-reply"></i> Hide ${repliesContainer.find('.reply').length} ${repliesContainer.find('.reply').length == 1 ? 'reply' : 'replies'}`);
        }
    });

    // Handle reply form submissions
    $(document).on('submit', '.add-reply-form', function(e) {
        e.preventDefault();
        const form = $(this);
        const parentElement = form.closest('.comment, .reply');
        const isReply = parentElement.hasClass('reply');
        const parentType = isReply ? 'reply' : 'comment';
        const parentId = isReply ? parentElement.data('reply-id') : parentElement.data('comment-id');
        const replyText = form.find('textarea').val().trim();

        if (!replyText) {
            showNotification('Please enter a reply.', 'warning');
            return;
        }

        // TODO BACKEND: Replace with actual API call
        addReplySimulation(parentType, parentId, replyText, form);
    });

    // Handle cancel reply
    $(document).on('click', '.cancel-reply', function(e) {
        e.preventDefault();
        $(this).closest('.reply-form').hide();
    });

    // Handle edit comment
    $(document).on('click', '.edit-comment', function(e) {
        e.preventDefault();
        const commentElement = $(this).closest('.comment');
        const commentId = commentElement.attr('id').replace('comment-', '');
        const currentText = commentElement.find('p').text();

        // Create inline edit form
        createEditForm(commentElement, commentId, currentText);
    });

    // Handle edit reply
    $(document).on('click', '.edit-reply', function(e) {
        e.preventDefault();
        const replyElement = $(this).closest('.reply');
        const replyId = replyElement.attr('id').replace('reply-', '');
        const currentText = replyElement.find('p').text();

        // Create inline edit form
        createEditForm(replyElement, replyId, currentText, 'reply');
    });

    // Handle delete comment
    $(document).on('click', '.delete-comment', function(e) {
        e.preventDefault();
        const commentElement = $(this).closest('.comment');
        const commentId = commentElement.attr('id').replace('comment-', '');

        if (confirm('Are you sure you want to delete this comment?')) {
            // TODO BACKEND: Replace with actual API call
            deleteCommentSimulation(commentId, commentElement);
        }
    });

    // Handle delete reply
    $(document).on('click', '.delete-reply', function(e) {
        e.preventDefault();
        const replyElement = $(this).closest('.reply');
        const replyId = replyElement.attr('id').replace('reply-', '');

        if (confirm('Are you sure you want to delete this reply?')) {
            // TODO BACKEND: Replace with actual API call
            deleteReplySimulation(replyId, replyElement);
        }
    });

    // Handle cancel edit
    $(document).on('click', '.cancel-edit', function(e) {
        e.preventDefault();
        const element = $(this).closest('.comment, .reply');
        restoreOriginalComment(element);
    });

    // Handle save edit
    $(document).on('submit', '.edit-comment-form, .edit-reply-form', function(e) {
        e.preventDefault();
        const form = $(this);
        const element = form.closest('.comment, .reply');
        const isReply = element.hasClass('reply');
        const id = element.attr('id').replace(isReply ? 'reply-' : 'comment-', '');
        const newText = form.find('textarea').val().trim();

        if (!newText) {
            showNotification('Please enter text.', 'warning');
            return;
        }

        // TODO BACKEND: Replace with actual API call
        if (isReply) {
            updateReplySimulation(id, newText, element);
        } else {
            updateCommentSimulation(id, newText, element);
        }
    });
});

function initializeComments() {
    // Add data attributes to announcement cards for easier targeting
    $('.announcement-card').each(function(index) {
        $(this).attr('data-announcement-id', index + 1);
    });

    console.log('Comments functionality initialized');
}

function addCommentSimulation(announcementId, commentText, form) {
    // Show loading state
    const submitBtn = form.find('button[type="submit"]');
    const originalText = submitBtn.html();
    submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Posting...');

    // Simulate API delay
    setTimeout(() => {
        // Simulate success response
        const newComment = {
            id: Date.now(), // Temporary ID
            user_name: 'Current User', // In real app, get from auth
            text: commentText,
            created_at: new Date().toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            }),
            is_owner: true
        };

        // Add comment to DOM
        addCommentToDOM(announcementId, newComment);

        // Reset form
        form.find('textarea').val('');
        submitBtn.prop('disabled', false).html(originalText);

        showNotification('Comment posted successfully!', 'success');
    }, 1000);
}

function updateCommentSimulation(commentId, newText, commentElement) {
    // Show loading state
    const submitBtn = commentElement.find('button[type="submit"]');
    const originalText = submitBtn.html();
    submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

    // Simulate API delay
    setTimeout(() => {
        // Update comment text
        commentElement.find('p').text(newText);

        // Restore original comment structure
        restoreOriginalComment(commentElement);

        showNotification('Comment updated successfully!', 'success');
    }, 1000);
}

function deleteCommentSimulation(commentId, commentElement) {
    // Show loading state
    commentElement.css('opacity', '0.5');

    // Simulate API delay
    setTimeout(() => {
        // Remove comment from DOM
        commentElement.remove();

        // Update comment count
        const announcementCard = commentElement.closest('.announcement-card');
        const commentCountElement = announcementCard.find('.card-link');
        const currentCount = parseInt(commentCountElement.text().match(/\d+/)[0]);
        const newCount = Math.max(0, currentCount - 1);
        commentCountElement.html(`<i class="fas fa-comments"></i> View Comments (${newCount})`);

        showNotification('Comment deleted successfully!', 'success');
    }, 1000);
}

function toggleLikeSimulation(type, id, btn, isLiked) {
    // Show loading state
    const originalIcon = btn.find('i');
    const originalCount = btn.find('.like-count').text();
    originalIcon.removeClass('fas').addClass('far fa-spinner fa-spin');

    // Simulate API delay
    setTimeout(() => {
        if (isLiked) {
            // Unlike
            btn.removeClass('liked');
            btn.find('i').removeClass('text-primary');
            const newCount = Math.max(0, parseInt(originalCount) - 1);
            btn.find('.like-count').text(newCount);
        } else {
            // Like
            btn.addClass('liked');
            btn.find('i').addClass('text-primary');
            const newCount = parseInt(originalCount) + 1;
            btn.find('.like-count').text(newCount);
        }

        // Restore original icon
        originalIcon.removeClass('far fa-spinner fa-spin').addClass('fas');

        showNotification(isLiked ? 'Unliked!' : 'Liked!', 'success');
    }, 500);
}

function addReplySimulation(parentType, parentId, replyText, form) {
    // Show loading state
    const submitBtn = form.find('button[type="submit"]');
    const originalText = submitBtn.html();
    submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Replying...');

    // Simulate API delay
    setTimeout(() => {
        let success = false;
        try {
            // Simulate success response
            const newReply = {
                id: Date.now(), // Temporary ID
                user_name: 'Current User', // In real app, get from auth
                text: replyText,
                created_at: new Date().toLocaleDateString('en-US', {
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric'
                }),
                is_owner: true
            };

            // Add reply to DOM
            addReplyToDOM(parentType, parentId, newReply);
            success = true;
        } catch (e) {
            console.error('Error adding reply:', e);
            showNotification('Failed to post reply. Please try again.', 'error');
        }

        // Reset button
        submitBtn.prop('disabled', false).html(originalText);

        if (success) {
            // Reset form and hide only on success
            form.find('textarea').val('');
            form.hide();
            showNotification('Reply posted successfully!', 'success');
        }
    }, 1000);
}

function updateReplySimulation(replyId, newText, replyElement) {
    // Show loading state
    const submitBtn = replyElement.find('button[type="submit"]');
    const originalText = submitBtn.html();
    submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

    // Simulate API delay
    setTimeout(() => {
        // Update reply text
        replyElement.find('p').text(newText);

        // Restore original reply structure
        restoreOriginalComment(replyElement);

        showNotification('Reply updated successfully!', 'success');
    }, 1000);
}

function deleteReplySimulation(replyId, replyElement) {
    // Show loading state
    replyElement.css('opacity', '0.5');

    // Simulate API delay
    setTimeout(() => {
        // Remove reply from DOM
        replyElement.remove();

        showNotification('Reply deleted successfully!', 'success');
    }, 1000);
}

function addCommentToDOM(announcementId, comment) {
    const commentHtml = `
        <div class="comment new-comment" id="comment-${comment.id}" data-comment-id="${comment.id}">
            <div class="d-flex justify-content-between align-items-start">
                <div class="flex-grow-1">
                    <strong>${comment.user_name}</strong>
                    <small class="text-muted">${comment.created_at}</small>
                    <p class="mb-1">${comment.text}</p>
                    <div class="comment-actions">
                        <button class="btn btn-link p-0 like-btn" data-type="comment" data-id="${comment.id}">
                            <i class="fas fa-thumbs-up"></i>
                            <span class="like-count">0</span>
                        </button>
                        <a href="#" class="reply-link ml-2">Reply</a>
                        ${comment.is_owner ? `
                            <a href="#" class="edit-comment ml-2">Edit</a>
                            <a href="#" class="delete-comment ml-2">Delete</a>
                        ` : ''}
                    </div>
                    <div class="reply-form mt-2" style="display: none;">
                        <form class="add-reply-form">
                            <div class="form-group">
                                <label for="reply-textarea-${comment.id}" class="sr-only">Write a reply...</label>
                                <textarea class="form-control" id="reply-textarea-${comment.id}" rows="2" placeholder="Write a reply..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">Reply</button>
                            <button type="button" class="btn btn-secondary btn-sm cancel-reply">Cancel</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    `;

    const announcementCard = $(`.announcement-card[data-announcement-id="${announcementId}"]`);
    const commentSection = announcementCard.find('.comment-section');

    // Add comment to the top of the list
    commentSection.prepend(commentHtml);

    // Update comment count
    const commentCountElement = announcementCard.find('.card-link');
    const currentCount = parseInt(commentCountElement.text().match(/\d+/)[0]);
    commentCountElement.html(`<i class="fas fa-comments"></i> Comments (${currentCount + 1})`);
}

function addReplyToDOM(parentType, parentId, reply) {
    const cleanParentId = String(parentId).replace(/"/g, "");
    // Calculate depth for indentation
    const parentElement = parentType === 'comment' ? $(`[data-comment-id='${cleanParentId}']`) : $(`[data-reply-id='${cleanParentId}']`);

    if (parentElement.length === 0) {
        throw new Error(`Parent element not found for ${parentType} with id ${cleanParentId}`);
    }

    const parentDepth = parentElement.data('depth') || 0;
    const depth = parentDepth + 1;
    const marginLeft = depth * 20;

    const replyHtml = `
        <div class="reply" id="reply-${reply.id}" data-reply-id="${reply.id}" data-depth="${depth}" style="margin-left: ${marginLeft}px;">
            <div class="d-flex justify-content-between align-items-start">
                <div class="flex-grow-1">
                    <strong>${reply.user_name}</strong>
                    <small class="text-muted">${reply.created_at}</small>
                    <p class="mb-1">${reply.text}</p>
                    <div class="comment-actions">
                        <button class="btn btn-link p-0 like-btn" data-type="reply" data-id="${reply.id}">
                            <i class="fas fa-thumbs-up"></i>
                            <span class="like-count">0</span>
                        </button>
                        <a href="#" class="reply-link ml-2">Reply</a>
                        ${reply.is_owner ? `
                            <a href="#" class="edit-reply ml-2">Edit</a>
                            <a href="#" class="delete-reply ml-2">Delete</a>
                        ` : ''}
                    </div>
                    <div class="reply-form mt-2" style="display: none;">
                        <form class="add-reply-form">
                            <div class="form-group">
                                <label for="reply-textarea-${reply.id}" class="sr-only">Write a reply...</label>
                                <textarea class="form-control" id="reply-textarea-${reply.id}" rows="2" placeholder="Write a reply..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">Reply</button>
                            <button type="button" class="btn btn-secondary btn-sm cancel-reply">Cancel</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    `;

    let repliesContainer = parentElement.find('.replies');
    let isNewContainer = false;

    if (repliesContainer.length === 0) {
        repliesContainer = $(`<div class="replies mt-3" id="replies-${cleanParentId}" style="display: none;"></div>`);
        parentElement.append(repliesContainer);
        isNewContainer = true;
    }

    repliesContainer.append(replyHtml);

    const replyCount = repliesContainer.find('.reply').length;
    let viewRepliesLink = parentElement.find('.view-replies-link');

    if (viewRepliesLink.length === 0) {
        viewRepliesLink = $(`<a href="#" class="view-replies-link" data-comment-id="${cleanParentId}"><i class="fas fa-reply"></i> Hide ${replyCount} ${replyCount == 1 ? 'reply' : 'replies'}</a>`);
        const commentActions = parentElement.find('.comment-actions');
        const replyLink = commentActions.find('.reply-link');
        if (replyLink.length > 0) {
            replyLink.after(' ').after(viewRepliesLink);
        } else {
            commentActions.append(viewRepliesLink);
        }
    } else {
        viewRepliesLink.html(`<i class="fas fa-reply"></i> Hide ${replyCount} ${replyCount == 1 ? 'reply' : 'replies'}`);
    }

    repliesContainer.show();
}

function createEditForm(element, id, currentText, type = 'comment') {
    const formClass = type === 'reply' ? 'edit-reply-form' : 'edit-comment-form';
    const editFormHtml = `
        <form class="${formClass}">
            <div class="form-group">
                <label for="edit-textarea-${id}" class="sr-only">Edit your comment</label>
                <textarea class="form-control" id="edit-textarea-${id}" rows="2">${currentText}</textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Save</button>
            <a href="#" class="cancel-edit btn btn-secondary btn-sm">Cancel</a>
        </form>
    `;

    // Store original content
    element.data('original-content', element.html());

    // Replace element content with edit form
    element.html(editFormHtml);
}

function restoreOriginalComment(commentElement) {
    const originalContent = commentElement.data('original-content');
    if (originalContent) {
        commentElement.html(originalContent);
    }
}

function showNotification(message, type = 'info') {
    // Use the existing showToast function from admin_custom.js
    if (typeof showToast !== 'undefined') {
        showToast(type, message);
    } else {
        // Fallback to console log
        console.log(`${type.toUpperCase()}: ${message}`);
    }
}

// Utility function to get CSRF token
function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]').getAttribute('content');
}

// TODO BACKEND: Uncomment and modify these functions when API is ready

/*
async function addComment(announcementId, commentText) {
    try {
        const response = await fetch(`/api/announcements/${announcementId}/comments`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json'
            },
            body: JSON.stringify({ text: commentText })
        });

        const data = await response.json();

        if (data.success) {
            addCommentToDOM(announcementId, data.comment);
            showNotification(data.message, 'success');
        } else {
            showNotification(data.message || 'Failed to post comment', 'error');
        }
    } catch (error) {
        console.error('Error adding comment:', error);
        showNotification('An error occurred while posting the comment', 'error');
    }
}

async function updateComment(commentId, newText) {
    try {
        const response = await fetch(`/api/comments/${commentId}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json'
            },
            body: JSON.stringify({ text: newText })
        });

        const data = await response.json();

        if (data.success) {
            // Update comment in DOM
            const commentElement = $(`#comment-${commentId}`);
            commentElement.find('p').text(data.comment.text);
            restoreOriginalComment(commentElement);
            showNotification(data.message, 'success');
        } else {
            showNotification(data.message || 'Failed to update comment', 'error');
        }
    } catch (error) {
        console.error('Error updating comment:', error);
        showNotification('An error occurred while updating the comment', 'error');
    }
}

async function deleteComment(commentId) {
    try {
        const response = await fetch(`/api/comments/${commentId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json'
            }
        });

        const data = await response.json();

        if (data.success) {
            $(`#comment-${commentId}`).remove();
            showNotification(data.message, 'success');
        } else {
            showNotification(data.message || 'Failed to delete comment', 'error');
        }
    } catch (error) {
        console.error('Error deleting comment:', error);
        showNotification('An error occurred while deleting the comment', 'error');
    }
}
*/
