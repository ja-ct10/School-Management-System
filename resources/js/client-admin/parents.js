let tblMain = $("#tblMain");
window.tblMainDT;
window.model;
let modalBtnNew = $("#modal-btn-new");

let mainURL = "/api/client-admin/parents";

let modalTitle = {
    create: "New Parent Details",
    edit: "Edit Parent Details",
    view: "Parent Details",
};

/** Start Populate main Table List */
function populateMainTable(ini = false, showMessage = false) {
    showLoading();
    $.ajax({
        type: "GET",
        url: `${mainURL}/load-items`,
        dataType: "json",
        success: function (response) {
            hideLoading();
            showToast(response.remarks, response.message);
            /*
            if (showMessage) {
                showToast(response.remarks, response.message);
            }
            */
            var items = response.data.items;
            if (items && items.length > 0) {
                model = response.data.tbl;
                return populateTable(items);
            }
            return populateTable(false);
        },
        error: function (xhr, status, error) {
            hideLoading();
            console.log(xhr);
            return tblMain.append(
                `<tr>` +
                    `<td colspan="${tblMain.find("th").length}">` +
                    xhr.responseJSON.message +
                    `</td>` +
                    `</tr>`
            );
        },
    });
}
/** End Populate main Table List */

/** Start Function to populate the table view */
function populateTable(items) {
    tblMain.find("tbody").empty();
    if (items) {
        if (items.length > 0) {
            var rows = [];
            $.each(items, function (item, value) {
                rows.push(prepareTableRow(value));
            });

            var dataDT = {
                columnDefs: [
                    {
                        targets: 0,
                        data: '_uuid',
                        visible: false, // Hide the ID column
                    },
                    {
                        targets: 1,
                        data: 'name',
                    },
                    {
                        targets: 2,
                        data: 'email',
                    },
                    {
                        targets: 3,
                        data: 'contacts',
                    },
                    {
                        targets: 4,
                        data: 'status',
                    },
                    {
                        targets: 5,
                        data: 'action',
                    },
                    {
                        targets: 6,
                        data: 'email_verified',
                    },
                    {
                        targets: 7,
                        data: 'resend',
                    },
                ],
                data: rows,
                order: [[1, "asc"]],
            };
            return (tblMainDT = tblMain.DataTable(dataDT));
        }
    }
    return tblMain
        .find("tbody")
        .append(
            `<td colspan="${
                tblMain.find("th").length
            }">No data available...</td>`
        );
}
/** End Function to populate the table view */

/** Start prepareTableRow */
function prepareTableRow(value) {
    var data_id = value._uuid;
    var btnView = `<a href="javascript:void(0)" class="btn btn-info btn-sm btn-flat" title="View Record" onclick="findById('${data_id}', true)"><i class="fas fa-search-plus"></i></a>`;
    var btnEdit = `<a href="javascript:void(0)" class="btn btn-primary btn-sm btn-flat" title="Edit Record" onclick="findById('${data_id}', false)"><i class="fas fa-pencil-alt"></i></a>`;
    var btnDel = `<a href="javascript:void(0)" class="btn btn-danger btn-sm btn-flat" title="Remove Record" onclick="deleteConfirmation('${data_id}',deleteById)"><i class="fas fa-trash-alt"></i></a>`;
    var canActivate = "";
    var btnStatus = value.is_active == 1 ?
        `<a href="javascript:void(0)" class="btn btn-success btn-sm btn-flat ${canActivate}" onclick="activate(0, '${data_id}', '${model}')">Active</a>` :
        `<a href="javascript:void(0)" class="btn btn-warning btn-sm btn-flat ${canActivate}" onclick="activate(1, '${data_id}', '${model}')">Inactive</a>`;

    // Email verification badge
    var emailVerifiedBadge = value.is_verified ?
        '<span class="badge badge-success">Verified</span>' :
        '<span class="badge badge-warning">Unverified</span>';

    // Resend verification button (only for unverified)
    var resendBtn = !value.is_verified ?
        `<a href="javascript:void(0)" class="btn btn-secondary btn-sm btn-flat" title="Resend Verification" onclick="resendVerification('${value.email}')"><i class="fas fa-envelope"></i> Resend</a>` :
        '<span class="text-muted">N/A</span>';

    var btnActions = "N/A";
    switch (4) {
        case 1:
            btnActions = btnView;
            break;
        case 2:
            btnActions = btnView;
            break;
        case 3:
            btnActions = `${btnView} ${btnEdit}`;
            break;
        case 4:
            btnActions = `${btnView} ${btnEdit} ${btnDel}`;
            break;
    }
    return {
        _uuid: data_id,
        name: trimData(value.name, "N/A").toUpperCase(),
        email: trimData(value.email, "N/A"),
        contacts: trimData(value.contacts, "N/A"),
        status: btnStatus,
        action: btnActions,
        email_verified: emailVerifiedBadge,
        resend: resendBtn,
    };
}
/** End prepareTableRow */

/** Start function add/edit row from table */
function updateTableRow(id = null, value) {
    var rowValue = prepareTableRow(value);
    if (id) {
        // Iterate through all rows to find the one with the given ID
        tblMainDT.rows().every(function () {
            var data = this.data();
            if (data[0] === id) {
                // Assuming ID is in the first column (index 0)
                this.data(rowValue); // Set new data for the row
                return false; // Break the loop once the row is found and updated
            }
        });
        tblMainDT.draw();
    } else {
        tblMainDT.row.add(rowValue).draw();
    }
}
/** End function add/edit row from table */

/** Start Find by ID */
function findById(id, isReadOnly = false) {
    readOnly("formNew", isReadOnly);
    showLoading();
    $.ajax({
        type: "GET",
        url: `${mainURL}/load-item`,
        data: {
            id: id,
        },
        dataType: "json",
        success: function (response) {
            hideLoading();
            showToast(response.remarks, response.message);
            var item = response.data.item;
            if (item) {
                $("#formNew")
                    .find("[name]")
                    .map(function () {
                        let name = $(this).attr("name");
                        if (item[name] !== null || item[name] !== undefined) {
                            switch (name) {
                                case "id":
                                    $(this).val(item._uuid);
                                    break;
                                default:
                                    $(this).val(item[name]);
                                    break;
                            }
                        } else {
                            // console.log(name + "is not declared");
                        }
                    });
                $("#modal-new .modal-title").html(isReadOnly ? modalTitle.view : modalTitle.edit);
                $("#modal-new").modal("show");
            }
        },
        error: function (xhr, status, error) {
            console.log(xhr);
            hideLoading();
            return showToast("error", "Internal Error!");
        },
    });
}
/** End Find by ID */

/** Start Delete by ID */
function deleteById(id) {
    $.ajax({
        type: "POST",
        url: `${mainURL}/delete-data`,
        data: {
            id: id,
        },
        dataType: "json",
        success: function (response) {
            // Find and remove rows where the Name column matches
            tblMainDT.rows().every(function () {
                var data = this.data();
                if (data) {
                    if (data[0] === id) {
                        this.remove(); // Remove the row
                        return false;
                    }
                }
            });

            tblMainDT.draw(); // Redraw the table to reflect changes
            showToast(response.remarks, response.message);
        },
        error: function (xhr, status, error) {
            console.log(xhr);
            return showToast("error", "Internal Error!");
        },
    });
}
/** End Delete by ID */

modalBtnNew.click(function (e) {
    readOnly("formNew", false);
    $("#formNew").trigger("reset");
    $("#formNew").find("[name]").map(function () {
        let defaultVal = $(this).data("default")
            ? $(this).data("default")
            : "";
        $(this).val(defaultVal);
    });
    $("#modal-new .modal-title").html(modalTitle.create);
    $("#modal-new").modal("show");
});

$("#formNew").submit(function (e) {
    e.preventDefault(e);
    var submitBtn = $(this).find('button[type="submit"]');
    submitBtn.prop('disabled', true);
    showLoading("Saving parent...");
    var formData = $(this).serializeArray();

    if (formValidationByID("formNew")) {
        $.ajax({
            type: "POST",
            url: `${mainURL}/save-data`,
            dataType: "json",
            data: formData,
            timeout: 30000, // 30 seconds timeout
            success: function (response) {
                if (response.remarks == "success") {
                    updateTableRow(
                        $("#formNew").find('input[name="id"]').val(),
                        response.data.item
                    );
                    $("#modal-new").modal("hide");
                    $("#formNew").trigger("reset");
                } else if (response.remarks == "warning") {
                    var inputErr = response.data.inputErr;
                    if (inputErr) {
                        inputErrToField(inputErr);
                    }
                }
                hideLoading();
                submitBtn.prop('disabled', false);
                showToast(response.remarks, response.message);
            },
            error: function (xhr, status, error) {
                console.log(xhr);
                hideLoading();
                submitBtn.prop('disabled', false);
                if (status === 'timeout') {
                    showToast("error", "Request timed out. Please try again.");
                } else {
                    showToast("error", "Internal Error!");
                }
            },
        });
    } else {
        hideLoading();
        submitBtn.prop('disabled', false);
    }
});

$(document).ready(function (e) {
    populateMainTable(true, false);
});

// Resend verification email
function resendVerification(email) {
    if (!confirm('Are you sure you want to resend the verification email to ' + email + '?')) {
        return;
    }

    showLoading('Sending verification email...');

    $.ajax({
        type: "POST",
        url: "/parent/resend-verification",
        data: {
            email: email,
            _token: $('meta[name="csrf-token"]').attr('content')
        },
        dataType: "json",
        success: function (response) {
            hideLoading();
            showToast(response.success ? 'success' : 'error', response.message);
        },
        error: function (xhr, status, error) {
            hideLoading();
            console.log(xhr);
            const message = xhr.responseJSON?.message || 'Failed to send verification email.';
            showToast('error', message);
        },
    });
}

// Make functions global
window.findById = findById;
window.populateMainTable = populateMainTable;
window.deleteById = deleteById;
window.updateTableRow = updateTableRow;
window.resendVerification = resendVerification;
