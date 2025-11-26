let tblMain = $("#tblMain");
window.tblMainDT;
window.model;
let modalBtnNew = $("#modal-btn-new");

let mainURL = "/api/client-admin/students";

let modalTitle = {
    create: "New Student Details",
    edit: "Edit Student Details",
    view: "Student Details",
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
            if (showMessage) {
                showToast(response.remarks, response.message);
            }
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
                        targets: 0, // Index of the ID column
                        visible: false, // Hide the ID column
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
    var btnActive = `<a href="javascript:void(0)" class="btn btn-success btn-sm btn-flat ${canActivate}" onclick="activate(0, '${data_id}', '${model}')">Active</a>`;
    var btnInactive = `<a href="javascript:void(0)" class="btn btn-warning btn-sm btn-flat ${canActivate}" onclick="activate(1, '${data_id}', '${model}')">Inactive</a>`;
    var btnStatus = value.is_active == 1 ? btnActive : btnInactive;
    var btnActions = "N/A";
    switch (4) {
        case 1:
            btnActions = btnView;
            break;
        case 2:
            btnActions = btnView;
            break;
        case 3:
            btnActions = btnView + btnEdit;
            break;
        case 4:
            btnActions = `${btnView} ${btnEdit} ${btnDel}`;
            break;
    }
    return [
        data_id,
        trimData(grade_levels[value.grade_level], "N/A"),
        trimData(value.name, "N/A").toUpperCase(),
        trimData(value.email, "N/A"),
        trimData(value.contacts, "N/A"),
        trimData(value.parent_name, "N/A").toUpperCase(),
        btnStatus,
        btnActions,
    ];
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
function findById(id, isReadOnly = false, duplicate = false) {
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
                let resetNames = [
                    "_uuid",
                    "username",
                    "first_name",
                    "email",
                    "date_of_birth",
                    "gender",
                ];
                $("#formNew")
                    .find("[name]")
                    .map(function () {
                        let name = $(this).attr("name");
                        if (item[name] !== null || item[name] !== undefined) {
                            switch (name) {
                                case "id":
                                    let _uuid = duplicate ? "" : item._uuid;
                                    $(this).val(_uuid);
                                    break;
                                default:
                                    let value =
                                        duplicate && resetNames.includes(name)
                                            ? ""
                                            : item[name];
                                    $(this).val(value);
                                    break;
                            }
                        } else {
                            // console.log(name + "is not declared");
                        }
                    });
                let title = duplicate ? modalTitle.create : modalTitle.edit;
                $("#modal-new .modal-title").html(title);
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
    $("#formNew")
        .find("[name]")
        .map(function () {
            let isSelect2 =
                $(this).hasClass("select2-single") ||
                $(this).hasClass("select2-multiple");
            let defaultVal = $(this).data("default")
                ? $(this).data("default")
                : "";
            $(this).val(defaultVal);

            if (isSelect2) {
                $(this).val([]).trigger("change");
            }
        });
    $("#modal-new .modal-title").html(modalTitle.create);
    $("#modal-new").modal("show");
});

$("#formNew").submit(function (e) {
    e.preventDefault(e);
    showLoading("Saving student...");
    var formData = $(this).serializeArray();
    var saveTimeout = setTimeout(function() {
        hideLoading();
        showToast("error", "Request timed out. Please try again.");
    }, 8000);

    if (formValidationByID("formNew")) {
        $.ajax({
            type: "POST",
            url: `${mainURL}/save-data`,
            dataType: "json",
            data: formData,
            success: function (response) {
                clearTimeout(saveTimeout);
                try {
                    if (response.remarks === "success") {
                        updateTableRow(
                            $("#formNew").find('input[name="id"]').val(),
                            response.data.item
                        );
                        $("#modal-new").modal("hide");
                        hideLoading();
                        showToast(response.remarks, response.message);
                    } else if (response.remarks === "warning") {
                        if (response.data && response.data.inputErr) {
                            inputErrToField(response.data.inputErr);
                        }
                        hideLoading();
                        showToast(response.remarks, response.message);
                    } else {
                        hideLoading();
                        showToast("error", "Unexpected response from server.");
                    }
                } catch (e) {
                    console.error(e);
                    hideLoading();
                    showToast("error", "Malformed response from server.");
                }
            },
            error: function (xhr, status, error) {
                clearTimeout(saveTimeout);
                console.log(xhr);
                hideLoading();
                var errorMsg = "Internal Error!";
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                } else if (xhr.status) {
                    errorMsg = `HTTP ${xhr.status}: ${xhr.statusText}`;
                }
                showToast("error", errorMsg);
            },
        });
    } else {
        clearTimeout(saveTimeout);
        hideLoading();
    }
});

$(document).ready(function (e) {
    populateMainTable(true, false);
});


// Make functions global
window.findById = findById;
window.populateMainTable = populateMainTable;
window.deleteById = deleteById;
window.updateTableRow = updateTableRow;