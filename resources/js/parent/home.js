let announcementContainer = $("#announcement-container");
let mainURL = "/api/parent/announcements";

/** Setup CSRF Token for Laravel */
$.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
    }
});

function loadAnnouncements() {
    showLoading();
    $.ajax({
        type: "GET",
        url: `${mainURL}/load-items`,
        dataType: "json",
        success: function (response) {
            hideLoading();
            showToast(response.remarks, response.message);
            var items = response.data.announcements;
            if (items && items.length > 0) {
                populateAnnouncements(items);
            } else {
                announcementContainer.html('<p>No announcements available.</p>');
            }
        },
        error: function (xhr, status, error) {
            hideLoading();
            console.log(xhr);
            var message = xhr.responseJSON?.message || "Internal Error!";
            showToast("error", message);
        },
    });
}

function populateAnnouncements(items) {
    announcementContainer.empty();
    $.each(items, function (index, item) {
        var announcementHtml = prepareAnnouncementHtml(item);
        announcementContainer.append(announcementHtml);
    });
}

function prepareAnnouncementHtml(item) {
    var commentsHtml = '';
    if (item.comments && item.comments.length > 0) {
        $.each(item.comments, function (index, comment) {
            commentsHtml += prepareCommentHtml(comment, false);
        });
    } else {
        commentsHtml = '<p>No comments yet.</p>';
    }

    var likedClass = item.is_liked ? 'liked' : '';
    var likedIconClass = item.is_liked ? 'text-primary' : '';

    return `
        <div class="card announcement-card" data-announcement-id="${item.uuid}">
            <div class="card-header">
                <h5 class="card-title mb-0">${trimData(item.title, 'N/A')}</h5>
            </div>
            <div class="card-body">
                <p class="card-text">${trimData(item.content, 'N/A')}</p>
            </div>
            <div class="card-footer">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <button class="btn btn-link p-0 like-btn ${likedClass}" data-type="announcement" data-id="${item.uuid}">
                            <i class="fas fa-thumbs-up ${likedIconClass}"></i>
                            <span class="like-count">${item.likes_count}</span>
                        </button>
                        <a href="#" class="card-link ml-3 toggle-comments" data-target="#comments-${item.uuid}">
                            <i class="fas fa-comments"></i> Comments (${item.comments_count})
                        </a>
                    </div>
                    <small class="text-muted">By ${trimData(item.author, 'Admin Office')} on ${convertDate(item.date, 'N/A')}</small>
                </div>
                <div id="comments-${item.uuid}" class="collapse mt-3">
                    <div class="comment-section">
                        ${commentsHtml}
                    </div>
                    <form class="add-comment-form mt-3" data-announcement-id="${item.uuid}">
                        <div class="form-group">
                            <textarea class="form-control" rows="2" placeholder="Write a comment..." required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Post Comment</button>
                    </form>
                </div>
            </div>
        </div>
    `;
}

function prepareCommentHtml(comment, isReply = false, depth = 0) {
    var marginLeft = depth * 20;
    var itemClass = isReply ? 'reply' : 'comment';
    var itemId = isReply ? `reply-${comment.id}` : `comment-${comment.id}`;
    var dataAttr = isReply ? `data-reply-id="${comment.id}" data-comment-id="${comment.id}"` : `data-comment-id="${comment.id}"`;
    var likedClass = comment.is_liked ? 'liked' : '';
    var likedIconClass = comment.is_liked ? 'text-primary' : '';
    var repliesHtml = '';
    if (comment.replies && comment.replies.length > 0) {
        $.each(comment.replies, function (index, reply) {
            repliesHtml += prepareCommentHtml(reply, true, depth + 1);
        });
    }
    var deleteBtn = comment.is_owner ? `<a href="#" class="delete-${isReply ? 'reply' : 'comment'} ml-2" data-id="${comment.uuid}">Delete</a>` : '';
    var replyBtn = !isReply ? `<a href="#" class="reply-link ml-2" data-comment-id="${comment.id}">Reply</a>` : '';

    return `
        <div class="${itemClass}" id="${itemId}" ${dataAttr} style="margin-left: ${marginLeft}px;">
            <div class="d-flex justify-content-between align-items-start">
                <div class="flex-grow-1">
                    <strong>${trimData(comment.user_name, 'N/A')}</strong>
                    <small class="text-muted">${convertDate(comment.created_at, 'N/A')}</small>
                    <p class="mb-1">${trimData(comment.text, 'N/A')}</p>
                    <div class="comment-actions">
                        <button class="btn btn-link p-0 like-btn ${likedClass}" data-type="${isReply ? 'reply' : 'comment'}" data-id="${comment.uuid}">
                            <i class="fas fa-thumbs-up ${likedIconClass}"></i>
                            <span class="like-count">${comment.likes_count}</span>
                        </button>
                        ${replyBtn}
                        ${comment.replies && comment.replies.length > 0 ? `<a href="#" class="view-replies-link ml-2" data-comment-id="${comment.id}"><i class="fas fa-reply"></i> View ${comment.replies.length} ${comment.replies.length == 1 ? 'reply' : 'replies'}</a>` : ''}
                        ${deleteBtn}
                    </div>
                    <div class="reply-form mt-2" style="display: none;">
                        <form class="add-reply-form" data-comment-id="${comment.id}">
                            <div class="form-group">
                                <textarea class="form-control" rows="2" placeholder="Write a reply..." required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">Reply</button>
                            <button type="button" class="btn btn-secondary btn-sm cancel-reply">Cancel</button>
                        </form>
                    </div>
                    ${repliesHtml ? `<div class="replies mt-3" id="replies-${comment.id}" style="display: none;">${repliesHtml}</div>` : ''}
                </div>
            </div>
        </div>
    `;
}

function likeAnnouncement(type, id) {
    var data = {};
    if (type === 'announcement') {
        data.announcement_uuid = id;
    } else {
        data.comment_uuid = id;
    }

    $.ajax({
        type: "POST",
        url: `${mainURL}/like`,
        data: data,
        dataType: "json",
        success: function (response) {
            if (response.remarks == "success") {
                var btn = $(`.like-btn[data-type="${type}"][data-id="${id}"]`);
                var countSpan = btn.find('.like-count');
                var icon = btn.find('i');
                if (response.data.user_has_liked) {
                    btn.addClass('liked');
                    icon.addClass('text-primary');
                } else {
                    btn.removeClass('liked');
                    icon.removeClass('text-primary');
                }
                countSpan.text(response.data.likes_count);
            }
            showToast(response.remarks, response.message);
        },
        error: function (xhr, status, error) {
            console.log(xhr);
            var message = xhr.responseJSON?.message || "Internal Error!";
            showToast("error", message);
        },
    });
}

function postComment(announcementId, text) {
    $.ajax({
        type: "POST",
        url: `${mainURL}/comment`,
        data: {
            announcement_uuid: announcementId,
            comment_text: text,
        },
        dataType: "json",
        success: function (response) {
            if (response.remarks == "success") {
                var commentSection = $(`#comments-${announcementId} .comment-section`);

                // Check if "No comments yet" message exists and remove it
                if (commentSection.find('p').length > 0 && commentSection.find('p').text().trim() === 'No comments yet.') {
                    commentSection.empty();
                }

                var commentHtml = prepareCommentHtml(response.data.comment, false);
                commentSection.append(commentHtml);
                $(`#comments-${announcementId} .add-comment-form textarea`).val('');
                updateCommentCount(announcementId, 'announcement', 1);
            }
            showToast(response.remarks, response.message);
        },
        error: function (xhr, status, error) {
            console.log(xhr);
            var message = xhr.responseJSON?.message || "Internal Error!";
            showToast("error", message);
        },
    });
}

function postReply(commentId, text) {
    // Get announcement UUID from the DOM
    var announcementId = $(`#comment-${commentId}`).closest('.announcement-card').data('announcement-id');

    $.ajax({
        type: "POST",
        url: `${mainURL}/reply`,
        data: {
            announcement_uuid: announcementId,
            comment_text: text,
            reply_id: commentId,
        },
        dataType: "json",
        success: function (response) {
            if (response.remarks == "success") {
                var repliesContainer = $(`#replies-${commentId}`);

                // If replies container doesn't exist, create it
                if (repliesContainer.length === 0) {
                    var commentDiv = $(`#comment-${commentId}`);
                    commentDiv.find('.flex-grow-1').first().append(`<div class="replies mt-3" id="replies-${commentId}"></div>`);
                    repliesContainer = $(`#replies-${commentId}`);
                }

                var replyHtml = prepareCommentHtml(response.data.comment, true, 1);
                repliesContainer.append(replyHtml);
                repliesContainer.show();

                // Clear and hide reply form
                var replyForm = $(`.add-reply-form[data-comment-id="${commentId}"]`);
                replyForm.find('textarea').val('');
                replyForm.closest('.reply-form').hide();

                // Hide the reply button for this comment
                var replyBtn = $(`.reply-link[data-comment-id="${commentId}"]`);
                replyBtn.hide();

                updateCommentCount(commentId, 'comment', 1);
            }
            showToast(response.remarks, response.message);
        },
        error: function (xhr, status, error) {
            console.log(xhr);
            var message = xhr.responseJSON?.message || "Internal Error!";
            showToast("error", message);
        },
    });
}

function deleteCommentReply(type, id) {
    if (confirm("Are you sure you want to delete this " + type + "?")) {
        $.ajax({
            type: "POST",
            url: `${mainURL}/delete-${type}`,
            data: {
                id: id,
            },
            dataType: "json",
            success: function (response) {
                if (response.remarks == "success") {
                    // Get parent ID before removing element
                    var element = $(`#${type}-${id}`);
                    var parentId;

                    if (type === 'comment') {
                        parentId = element.closest('.announcement-card').data('announcement-id');
                    } else {
                        // For replies, find parent comment using data-comment-id attribute
                        var parentComment = element.closest('[data-comment-id]');
                        if (parentComment.length > 0) {
                            parentId = parentComment.attr('data-comment-id');
                            // If the parent has the same ID as the reply, go up one more level
                            if (parentId == id) {
                                parentId = parentComment.parent().closest('[data-comment-id]').attr('data-comment-id');
                            }
                        }
                    }

                    // Remove the element
                    element.remove();

                    // Update count
                    if (parentId) {
                        updateCommentCount(parentId, type === 'comment' ? 'announcement' : 'comment', -1);
                    }

                    // If no comments left, show "No comments yet" message
                    if (type === 'comment') {
                        var commentSection = $(`#comments-${parentId} .comment-section`);
                        if (commentSection.find('.comment').length === 0) {
                            commentSection.html('<p>No comments yet.</p>');
                        }
                    } else {
                        // If no replies left in parent comment, hide the replies container
                        var repliesContainer = $(`#replies-${parentId}`);
                        if (repliesContainer.find('.reply').length === 0) {
                            repliesContainer.hide();
                        }
                    }
                }
                showToast(response.remarks, response.message);
            },
            error: function (xhr, status, error) {
                console.log(xhr);
                var message = xhr.responseJSON?.message || "Internal Error!";
                showToast("error", message);
            },
        });
    }
}

function updateCommentCount(id, type, increment) {
    var selector = type === 'announcement' ? `.toggle-comments[data-target="#comments-${id}"]` : `.view-replies-link[data-comment-id="${id}"]`;
    var link = $(selector);

    if (link.length) {
        var match = link.text().match(/\d+/);
        var currentCount = match ? parseInt(match[0]) : 0;
        var newCount = Math.max(0, currentCount + increment);

        if (type === 'announcement') {
            link.html(`<i class="fas fa-comments"></i> Comments (${newCount})`);
        } else {
            if (newCount > 0) {
                link.html(`<i class="fas fa-reply"></i> View ${newCount} ${newCount == 1 ? 'reply' : 'replies'}`);
                link.show();
            } else {
                link.hide();
            }
        }
    }
}

$(document).ready(function () {
    loadAnnouncements();

    // Like Button
    $(document).on("click", ".like-btn", function (e) {
        e.preventDefault();
        var type = $(this).data("type");
        var id = $(this).data("id");
        likeAnnouncement(type, id);
    });

    // Toggle Comments
    $(document).on("click", ".toggle-comments", function (e) {
        e.preventDefault();
        var target = $(this).data("target");
        $(target).collapse("toggle");
    });

    // Post Comment
    $(document).on("submit", ".add-comment-form", function (e) {
        e.preventDefault();
        var announcementId = $(this).data("announcement-id");
        var text = $(this).find("textarea").val().trim();
        if (text) {
            postComment(announcementId, text);
        }
    });

    // Reply Link
    $(document).on("click", ".reply-link", function (e) {
        e.preventDefault();
        var commentId = $(this).data("comment-id");
        var replyForm = $(this).closest('.flex-grow-1').find(`.add-reply-form[data-comment-id="${commentId}"]`).closest('.reply-form');
        replyForm.toggle();
    });

    // Cancel Reply
    $(document).on("click", ".cancel-reply", function (e) {
        e.preventDefault();
        $(this).closest(".reply-form").hide();
        $(this).closest('form').find('textarea').val('');
    });

    // Post Reply
    $(document).on("submit", ".add-reply-form", function (e) {
        e.preventDefault();
        var commentId = $(this).data("comment-id");
        var text = $(this).find("textarea").val().trim();
        if (text) {
            postReply(commentId, text);
        }
    });

    // View Replies
    $(document).on("click", ".view-replies-link", function (e) {
        e.preventDefault();
        var commentId = $(this).data("comment-id");
        var repliesDiv = $(`#replies-${commentId}`);
        repliesDiv.toggle();

        // Update link text
        if (repliesDiv.is(':visible')) {
            $(this).html($(this).html().replace('View', 'Hide'));
        } else {
            $(this).html($(this).html().replace('Hide', 'View'));
        }
    });

    // Delete Comment/Reply
    $(document).on("click", ".delete-comment, .delete-reply", function (e) {
        e.preventDefault();
        var type = $(this).hasClass("delete-comment") ? "comment" : "reply";
        var id = $(this).data("id");
        deleteCommentReply(type, id);
    });
});

window.loadAnnouncements = loadAnnouncements;
window.likeAnnouncement = likeAnnouncement;
window.postComment = postComment;
window.postReply = postReply;