let announcementContainer = $("#announcement-container");
let mainURL = "/api/client-admin/announcements";
let commentsURL = "/api/client-admin/comments";
let likesURL = "/api/client-admin/likes";

let modalTitle = {
    create: "Add New Announcement",
    edit: "Edit Announcement",
};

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

            // FIX HERE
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

    var likedClass = item.user_has_liked ? 'liked' : '';
    var likedIconClass = item.user_has_liked ? 'text-primary' : '';

    return `
        <div class="card announcement-card" data-announcement-id="${item.uuid}">
            <div class="card-header">
                <h5 class="card-title mb-0 float-left">${trimData(item.title, 'N/A')}</h5>
                <div class="card-tools float-right">
                    <button type="button" class="btn btn-tool edit-announcement" title="Edit" data-id="${item.uuid}">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button type="button" class="btn btn-tool delete-announcement" title="Delete" data-id="${item.uuid}">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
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
    var likedClass = comment.user_has_liked ? 'liked' : '';
    var likedIconClass = comment.user_has_liked ? 'text-primary' : '';
    var repliesHtml = '';
    if (comment.replies && comment.replies.length > 0) {
        $.each(comment.replies, function (index, reply) {
            repliesHtml += prepareCommentHtml(reply, true, depth + 1);
        });
    }
    var editBtn = comment.is_owner ? `<a href="#" class="edit-${isReply ? 'reply' : 'comment'} ml-2" data-id="${comment.id}">Edit</a>` : '';
    var deleteBtn = comment.is_owner ? `<a href="#" class="delete-${isReply ? 'reply' : 'comment'} ml-2" data-id="${comment.id}">Delete</a>` : (comment.is_admin ? `<a href="#" class="delete-${isReply ? 'reply' : 'comment'} ml-2" data-id="${comment.id}">Delete</a>` : '');
    var replyBtn = !isReply ? `<a href="#" class="reply-link ml-2" data-comment-id="${comment.id}">Reply</a>` : '';

    return `
        <div class="${itemClass}" id="${itemId}" ${dataAttr} style="margin-left: ${marginLeft}px;">
            <div class="d-flex justify-content-between align-items-start">
                <div class="flex-grow-1">
                    <strong>${trimData(comment.user && comment.user.username ? comment.user.username : 'N/A', 'N/A')}</strong>
                    <small class="text-muted">${convertDate(comment.created_at, 'N/A')}</small>
                    <p class="mb-1">${trimData(comment.comment_text, 'N/A')}</p>
                    <div class="comment-actions">
                        <button class="btn btn-link p-0 like-btn ${likedClass}" data-type="${isReply ? 'reply' : 'comment'}" data-id="${comment.id}">
                            <i class="fas fa-thumbs-up ${likedIconClass}"></i>
                            <span class="like-count">${comment.likes_count || 0}</span>
                        </button>
                        ${replyBtn}
                        ${comment.replies && comment.replies.length > 0 ? `<a href="#" class="view-replies-link ml-2" data-comment-id="${comment.id}"><i class="fas fa-reply"></i> View ${comment.replies.length} ${comment.replies.length == 1 ? 'reply' : 'replies'}</a>` : ''}
                        ${editBtn}
                        ${deleteBtn}
                    </div>
                    <div class="edit-form mt-2" style="display: none;">
                        <form class="update-${isReply ? 'reply' : 'comment'}-form" data-id="${comment.id}">
                            <div class="form-group">
                                <textarea class="form-control" rows="2" required>${trimData(comment.comment_text, '')}</textarea>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">Update</button>
                            <button type="button" class="btn btn-secondary btn-sm cancel-edit">Cancel</button>
                        </form>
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
        url: `${likesURL}/toggle`,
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

function updateCommentReply(type, id, text) {
    $.ajax({
        type: "POST",
        url: `${commentsURL}/update-data`,
        data: {
            id: id,
            comment_text: text,
        },
        dataType: "json",
        success: function (response) {
            if (response.remarks == "success") {
                // Update the comment/reply text in the UI
                var element = $(`#${type}-${id}`);
                element.find('p.mb-1').text(text);

                // Hide the edit form
                element.find('.edit-form').hide();

                // Clear and hide textarea if needed
                element.find('.edit-form textarea').val('');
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

/** Start Add/Edit Announcement */
function saveAnnouncement() {
    var formData = $("#announcement-form").serializeArray();
    var hiddenId = $("input[name='id']").val().trim();

    // Decide URL based on hidden ID
    var url = hiddenId ? `${mainURL}/update-data` : `${mainURL}/save-data`;

    showLoading("Saving announcement...");

    $.ajax({
        type: "POST",
        url: url,
        data: formData,
        dataType: "json",
        success: function (response) {
            hideLoading();

            if (response.remarks == "success") {
                $("#announcement-modal").modal("hide");
                loadAnnouncements(); // Reload to update UI
            } else if (response.remarks == "warning") {
                var inputErr = response.data.inputErr;
                if (inputErr) {
                    inputErrToField(inputErr);
                }
            }

            showToast(response.remarks, response.message);
        },
        error: function (xhr, status, error) {
            hideLoading();
            console.log(xhr);
            var message = xhr.responseJSON?.message || "Internal Error!";
            showToast("error", message);
        },
    });
}


function findAnnouncementById(uuid) {
    showLoading();
    $.ajax({
        type: "GET",
        url: `${mainURL}/load-item`,
        data: {
            id: uuid,
        },
        dataType: "json",

        success: function (response) {
            hideLoading();
            if (response.remarks == "success") {
                var item = response.data.announcement;
                if (item) {
                    $("input[name='id']").val(item.uuid);
                    $("#announcement-title").val(item.title);
                    $("#announcement-content").val(item.content);
                    $("#announcement-modal .modal-title").html(modalTitle.edit);
                    $("#announcement-modal").modal("show");
                }
            }
            /* showToast(response.remarks, response.message); */
        },
        error: function (xhr, status, error) {
            hideLoading();
            console.log(xhr);
            var message = xhr.responseJSON?.message || "Internal Error!";
            showToast("error", message);
        },
    });
}

function deleteAnnouncement(id) {
    $.ajax({
        type: "POST",
        url: `${mainURL}/delete-data`,
        data: {
            id: id,
        },
        dataType: "json",
        success: function (response) {
            if (response.remarks == "success") {
                $(`.announcement-card[data-announcement-id="${id}"]`).remove();
                
                // Check if no announcements left
                if (announcementContainer.find('.announcement-card').length === 0) {
                    announcementContainer.html('<p>No announcements available.</p>');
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

    // Add Announcement Button
    $("#add-announcement-btn").click(function () {
        $("#announcement-form").trigger("reset");
        $("input[name='id']").val('');
        $("#announcement-modal .modal-title").html(modalTitle.create);
        $("#announcement-modal").modal("show");
    });

    // Archive Button
    $("#archive-btn").click(function () {
        $("#archive-modal").modal("show");
        loadArchivedAnnouncements();
    });

    // Edit Announcement
    $(document).on("click", ".edit-announcement", function () {
        var id = $(this).data("id");
        findAnnouncementById(id);
    });

    // Delete Announcement
    $(document).on("click", ".delete-announcement", function () {
        var id = $(this).data("id");
        $("#delete-announcement-modal").modal("show");
        $("#confirm-delete-announcement-btn").data("id", id);
    });

    // Confirm Delete
    $("#confirm-delete-announcement-btn").click(function () {
        var id = $(this).data("id");
        deleteAnnouncement(id);
        $("#delete-announcement-modal").modal("hide");
    });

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

    // Edit Comment/Reply
    $(document).on("click", ".edit-comment, .edit-reply", function (e) {
        e.preventDefault();
        var type = $(this).hasClass("edit-comment") ? "comment" : "reply";
        var id = $(this).data("id");
        var editForm = $(this).closest('.flex-grow-1').find(`.update-${type}-form[data-id="${id}"]`).closest('.edit-form');
        editForm.toggle();
    });

    // Cancel Edit
    $(document).on("click", ".cancel-edit", function (e) {
        e.preventDefault();
        $(this).closest(".edit-form").hide();
        $(this).closest('form').find('textarea').val('');
    });

    // Update Comment/Reply
    $(document).on("submit", ".update-comment-form, .update-reply-form", function (e) {
        e.preventDefault();
        var type = $(this).hasClass("update-comment-form") ? "comment" : "reply";
        var id = $(this).data("id");
        var text = $(this).find("textarea").val().trim();
        if (text) {
            updateCommentReply(type, id, text);
        }
    });

    // Delete Comment/Reply
    $(document).on("click", ".delete-comment, .delete-reply", function (e) {
        e.preventDefault();
        var type = $(this).hasClass("delete-comment") ? "comment" : "reply";
        var id = $(this).data("id");
        deleteCommentReply(type, id);
    });

    // Restore Announcement
    $(document).on("click", ".restore-announcement", function () {
        var id = $(this).data("id");
        restoreAnnouncement(id);
    });

    // Permanent Delete Announcement
    $(document).on("click", ".permanent-delete-announcement", function () {
        var id = $(this).data("id");
        if (confirm("Are you sure you want to permanently delete this announcement? This action cannot be undone.")) {
            permanentDeleteAnnouncement(id);
        }
    });

    // Save Announcement Form
    $("#announcement-form").submit(function (e) {
        e.preventDefault();
        saveAnnouncement();
    });

    // Close Modal on Cancel Button
    $(document).on("click", "#announcement-modal .modal-footer .btn-secondary", function () {
        $("#announcement-modal").modal("hide");
    });

    // Close Modal on Close (X) Button
    $(document).on("click", "#announcement-modal .modal-header .close", function () {
        $("#announcement-modal").modal("hide");
    });

    // Close Archive Modal on Cancel Button
    $(document).on("click", "#archive-modal .modal-footer .btn-secondary", function () {
        $("#archive-modal").modal("hide");
    });

    // Close Archive Modal on Close (X) Button
    $(document).on("click", "#archive-modal .modal-header .close", function () {
        $("#archive-modal").modal("hide");
    });
});

// Archive related functions
function loadArchivedAnnouncements() {
    showLoading();
    $.ajax({
        type: "GET",
        url: `${mainURL}/load-archived`,
        dataType: "json",
        success: function (response) {
            hideLoading();
            showToast(response.remarks, response.message);

            if (response.remarks == "success") {
                var archivedItems = response.data.archived_announcements;
                populateArchivedAnnouncements(archivedItems);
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

function populateArchivedAnnouncements(items) {
    var archiveContainer = $("#archive-container");
    archiveContainer.empty();

    if (items && items.length > 0) {
        $.each(items, function (index, item) {
            var archivedHtml = `
                <div class="card archived-announcement-card" data-announcement-id="${item.uuid}">
                    <div class="card-header">
                        <h5 class="card-title mb-0 float-left">${trimData(item.title, 'N/A')}</h5>
                        <div class="card-tools float-right">
                            <button type="button" class="btn btn-tool restore-announcement" title="Restore" data-id="${item.uuid}">
                                <i class="fas fa-undo"></i>
                            </button>
                            <button type="button" class="btn btn-tool permanent-delete-announcement" title="Permanent Delete" data-id="${item.uuid}">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <p class="card-text">${trimData(item.content, 'N/A')}</p>
                    </div>
                    <div class="card-footer">
                        <small class="text-muted">By ${trimData(item.author, 'Unknown')} | Deleted on ${convertDate(item.deleted_at, 'N/A')}</small>
                    </div>
                </div>
            `;
            archiveContainer.append(archivedHtml);
        });
    } else {
        archiveContainer.html('<p>No archived announcements.</p>');
    }
}

function restoreAnnouncement(id) {
    if (confirm("Are you sure you want to restore this announcement?")) {
        $.ajax({
            type: "POST",
            url: `${mainURL}/restore`,
            data: {
                id: id,
            },
            dataType: "json",
            success: function (response) {
                if (response.remarks == "success") {
                    $(`.archived-announcement-card[data-announcement-id="${id}"]`).remove();
                    loadArchivedAnnouncements(); // Reload archived list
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

function permanentDeleteAnnouncement(id) {
    if (confirm("Are you sure you want to permanently delete this announcement? This action cannot be undone.")) {
        $.ajax({
            type: "POST",
            url: `${mainURL}/permanent-delete`,
            data: {
                id: id,
            },
            dataType: "json",
            success: function (response) {
                if (response.remarks == "success") {
                    $(`.archived-announcement-card[data-announcement-id="${id}"]`).remove();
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

// Make functions global
window.loadAnnouncements = loadAnnouncements;
window.likeAnnouncement = likeAnnouncement;
window.postComment = postComment;
window.postReply = postReply;
window.updateCommentReply = updateCommentReply;
window.deleteAnnouncement = deleteAnnouncement;
window.saveAnnouncement = saveAnnouncement;
window.loadArchivedAnnouncements = loadArchivedAnnouncements;
window.restoreAnnouncement = restoreAnnouncement;
window.permanentDeleteAnnouncement = permanentDeleteAnnouncement;
