/**
 * Client Admin Home - Announcements Module
 *
 * TODO BACKEND: This module requires API endpoints for announcements and comments
 *
 * Announcement Endpoints:
 * 1. POST /api/announcements - Create announcement
 *    Request: { title: string, content: string }
 *    Response: { success: bool, message: string, announcement: {...} }
 *
 * 2. PUT /api/announcements/{id} - Update announcement
 *    Request: { title: string, content: string }
 *    Response: { success: bool, message: string, announcement: {...} }
 *
 * 3. DELETE /api/announcements/{id} - Delete announcement
 *    Response: { success: bool, message: string }
 *
 * Comment Endpoints:
 * 4. POST /api/announcements/{id}/comments - Add new comment
 *    Request: { text: string }
 *    Response: { success: bool, message: string, comment: {...} }
 *
 * 5. PUT /api/comments/{id} - Update existing comment
 *    Request: { text: string }
 *    Response: { success: bool, message: string, comment: {...} }
 *
 * 6. DELETE /api/comments/{id} - Delete comment
 *    Response: { success: bool, message: string }
 *
 * All endpoints should:
 * - Require authentication (auth:sanctum middleware)
 * - Validate CSRF token
 * - Check user authorization (user can only edit/delete own comments/announcements)
 * - Return consistent JSON responses
 */

// Shared Announcement Store using localStorage
function getAnnouncements() {
    const stored = localStorage.getItem('school_announcements');
    if (stored) {
        return JSON.parse(stored);
    }
    // Return default sample data if nothing stored
    return [
        {
            id: 1,
            title: 'School Year 2025-2026 Enrollment Now Open',
            content: 'We are pleased to announce that enrollment for the upcoming school year 2025-2026 is now open. Please visit the Enrollments section to complete your registration.',
            date: '2025-10-28',
            author: 'Admin Office',
            likes_count: 15,
            is_liked: false,
            comments_count: 3,
            comments: [
                {
                    id: 1,
                    user_name: 'Maria Santos',
                    text: 'Thank you for the information!',
                    created_at: '2025-10-29',
                    is_owner: false,
                    likes_count: 3,
                    is_liked: true,
                    replies: [
                        { id: 4, user_name: 'Admin Office', text: 'You\'re welcome!', created_at: '2025-10-29', is_owner: false, likes_count: 1, is_liked: false, replies: [] }
                    ]
                },
                {
                    id: 2,
                    user_name: 'Juan Dela Cruz',
                    text: 'What are the requirements needed?',
                    created_at: '2025-10-30',
                    is_owner: false,
                    likes_count: 5,
                    is_liked: false,
                    replies: []
                }
            ]
        },
        {
            id: 2,
            title: 'Parent-Teacher Conference Schedule',
            content: 'Parent-Teacher conferences will be held on November 15-16, 2025. Please check your email for your scheduled time slot.',
            date: '2025-10-25',
            author: 'Academic Affairs',
            likes_count: 8,
            is_liked: true,
            comments_count: 2,
            comments: [
                {
                    id: 3,
                    user_name: 'Ana Reyes',
                    text: 'Looking forward to meeting the teachers.',
                    created_at: '2025-10-26',
                    is_owner: false,
                    likes_count: 2,
                    is_liked: false,
                    replies: [
                        { id: 5, user_name: 'Teacher John', text: 'We look forward to meeting you too!', created_at: '2025-10-26', is_owner: false, likes_count: 0, is_liked: false, replies: [] }
                    ]
                }
            ]
        },
        {
            id: 3,
            title: 'Payment Reminder',
            content: 'This is a friendly reminder that tuition payments are due on November 15, 2025. Please ensure timely payment to avoid late fees.',
            date: '2025-10-20',
            author: 'Finance Department',
            likes_count: 12,
            is_liked: false,
            comments_count: 0,
            comments: []
        }
    ];
}

function saveAnnouncements(announcements) {
    localStorage.setItem('school_announcements', JSON.stringify(announcements));
}

function createAnnouncementSimulation(title, content) {
    const announcements = getAnnouncements();
    const newAnnouncement = {
        id: Date.now(),
        title: title,
        content: content,
        date: new Date().toISOString().split('T')[0],
        author: 'Admin Office',
        likes_count: 0,
        is_liked: false,
        comments_count: 0,
        comments: []
    };
    announcements.unshift(newAnnouncement); // Add to top
    saveAnnouncements(announcements);
    return newAnnouncement;
}

function updateAnnouncementSimulation(id, title, content) {
    const announcements = getAnnouncements();
    const index = announcements.findIndex(a => a.id == id);
    if (index !== -1) {
        announcements[index].title = title;
        announcements[index].content = content;
        saveAnnouncements(announcements);
        return announcements[index];
    }
    return null;
}

function deleteAnnouncementSimulation(id) {
    const announcements = getAnnouncements();
    const filtered = announcements.filter(a => a.id != id);
    saveAnnouncements(filtered);
    return true;
}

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
    // Handle modal cancel buttons
    $(document).on('click', '[data-dismiss="modal"]', function(e) {
        $(this).closest('.modal').modal('hide');
    });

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

    // Handle add announcement button
    $(document).on('click', '#add-announcement-btn', function(e) {
        e.preventDefault();
        $('#announcement-modal').modal('show');
        $('#announcement-form')[0].reset();
        $('#announcement-modal-label').text('Add New Announcement');
        $('#announcement-form').data('mode', 'create');
    });

    // Handle edit announcement button
    $(document).on('click', '.edit-announcement', function(e) {
        e.preventDefault();
        const announcementCard = $(this).closest('.announcement-card');
        const announcementId = announcementCard.data('announcement-id');
        const title = announcementCard.find('.card-title').text();
        const content = announcementCard.find('.card-text').text();

        $('#announcement-title').val(title);
        $('#announcement-content').val(content);
        $('#announcement-modal-label').text('Edit Announcement');
        $('#announcement-form').data('mode', 'edit').data('announcement-id', announcementId);
        $('#announcement-modal').modal('show');
    });

    // Handle delete announcement button
    $(document).on('click', '.delete-announcement', function(e) {
        e.preventDefault();
        const announcementCard = $(this).closest('.announcement-card');
        const announcementId = announcementCard.data('announcement-id');

        // Store the announcement ID in the modal's data attribute
        $('#delete-announcement-modal').data('announcement-id', announcementId);

        // Show the modal
        $('#delete-announcement-modal').modal('show');
    });

    // Handle confirm delete button click
    $(document).on('click', '#confirm-delete-announcement-btn', function() {
        const announcementId = $('#delete-announcement-modal').data('announcement-id');
        const announcementCard = $(`.announcement-card[data-announcement-id="${announcementId}"]`);

        deleteAnnouncementSimulation(announcementId);
        announcementCard.remove();
        showNotification('Announcement deleted successfully!', 'success');

        // Hide the modal
        $('#delete-announcement-modal').modal('hide');
    });

    // Handle announcement form submission
    $(document).on('submit', '#announcement-form', function(e) {
        e.preventDefault();
        const form = $(this);
        const mode = form.data('mode');
        const title = $('#announcement-title').val().trim();
        const content = $('#announcement-content').val().trim();

        if (!title || !content) {
            showNotification('Please fill in both title and content.', 'warning');
            return;
        }

        const submitBtn = form.find('button[type="submit"]');
        const originalText = submitBtn.html();
        submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

        setTimeout(() => {
            if (mode === 'create') {
                const newAnnouncement = createAnnouncementSimulation(title, content);
                addAnnouncementToDOM(newAnnouncement);
                showNotification('Announcement created successfully!', 'success');
            } else {
                const announcementId = form.data('announcement-id');
                const updatedAnnouncement = updateAnnouncementSimulation(announcementId, title, content);
                if (updatedAnnouncement) {
                    updateAnnouncementInDOM(updatedAnnouncement);
                    showNotification('Announcement updated successfully!', 'success');
                } else {
                    showNotification('Failed to update announcement.', 'error');
                }
            }

            $('#announcement-modal').modal('hide');
            submitBtn.prop('disabled', false).html(originalText);
        }, 1000);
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
                            <button type="button" "btn btn-secondary btn-sm cancel-reply">Cancel</button>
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

function addAnnouncementToDOM(announcement) {
    const announcementHtml = `
        <div class="card announcement-card" data-announcement-id="${announcement.id}">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">${announcement.title}</h5>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool edit-announcement" title="Edit">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button type="button" class="btn btn-tool delete-announcement" title="Delete">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
            <div class="card-body">
                <p class="card-text">${announcement.content}</p>
            </div>
            <div class="card-footer">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <button class="btn btn-link p-0 like-btn ${announcement.is_liked ? 'liked' : ''}" data-type="announcement" data-id="${announcement.id}">
                            <i class="fas fa-thumbs-up ${announcement.is_liked ? 'text-primary' : ''}"></i>
                            <span class="like-count">${announcement.likes_count}</span>
                        </button>
                        <a href="#" class="card-link ml-3" data-toggle="collapse" data-target="#comments-${announcement.id}">
                            <i class="fas fa-comments"></i> Comments (${announcement.comments_count})
                        </a>
                    </div>
                    <small class="text-muted">By ${announcement.author} on ${new Date(announcement.date).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' })}</small>
                </div>
                <div id="comments-${announcement.id}" class="collapse mt-3">
                    <div class="comment-section">
                        ${announcement.comments.map(comment => `
                            <div class="comment" id="comment-${comment.id}" data-comment-id="${comment.id}">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <strong>${comment.user_name}</strong>
                                        <small class="text-muted">${comment.created_at}</small>
                                        <p class="mb-1">${comment.text}</p>
                                        <div class="comment-actions">
                                            <button class="btn btn-link p-0 like-btn" data-type="comment" data-id="${comment.id}">
                                                <i class="fas fa-thumbs-up"></i>
                                                <span class="like-count">${comment.likes_count}</span>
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
                                        ${comment.replies.length > 0 ? `
                                            <div class="replies mt-3" id="replies-${comment.id}">
                                                ${comment.replies.map(reply => `
                                                    <div class="reply" id="reply-${reply.id}" data-reply-id="${reply.id}" style="margin-left: 20px;">
                                                        <div class="d-flex justify-content-between align-items-start">
                                                            <div class="flex-grow-1">
                                                                <strong>${reply.user_name}</strong>
                                                                <small class="text-muted">${reply.created_at}</small>
                                                                <p class="mb-1">${reply.text}</p>
                                                                <div class="comment-actions">
                                                                    <button class="btn btn-link p-0 like-btn" data-type="reply" data-id="${reply.id}">
                                                                        <i class="fas fa-thumbs-up"></i>
                                                                        <span class="like-count">${reply.likes_count}</span>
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
                                                `).join('')}
                                            </div>
                                        ` : ''}
                                    </div>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                    <form class="add-comment-form mt-3">
                        <div class="form-group">
                            <textarea class="form-control" rows="2" placeholder="Write a comment..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Post Comment</button>
                    </form>
                </div>
            </div>
        </div>
    `;

    // Add to the top of the announcements container
    $('.page-content .container-fluid').prepend(announcementHtml);
}

function updateAnnouncementInDOM(announcement) {
    const card = $(`.announcement-card[data-announcement-id="${announcement.id}"]`);
    card.find('.card-title').text(announcement.title);
    card.find('.card-text').text(announcement.content);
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
