let tblMain = $("#tblMain");
window.tblMainDT;
window.model;
let modalBtnNew = $("#modal-btn-new");

let mainURL = "client-admin/STUDENT";

let modalTitle = {
    create: "New Student Details",
    edit: "Edit Student Details",
    view: "Student Details",
};

/** Start Populate main Table List */
function populateMainTable(ini = false, showMessage = false) {
    showLoading();
    $.ajax({
        type: "POST",
        url: "/" + mainURL + "-load-items",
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
    var btnView = `<i class="fas fa-eye" title="View Record" aria-hidden="true" onclick="findById('${data_id}', true)"></i>`;
    var btnEdit = ` / <i class="fas fa-edit" title="Edit Record" aria-hidden="true" onclick="findById('${data_id}', false)"></i>`;
    var btnDuplicate = ` / <i class="fas fa-copy" title="Duplicate Record" aria-hidden="true" onclick="findById('${data_id}', false, true)"></i>`;
    var btnDel = ` / <i class="fas fa-trash" title="Remove Record" aria-hidden="true" onclick="deleteConfirmation('${data_id}',deleteById)"></i>`;
    var canActivate = "";
    var btnActive = `<button class="btn btn-success ${canActivate}" onclick="activate(0, '${data_id}', '${model}')">Active</button>`;
    var btnInactive = `<button class="btn btn-warning ${canActivate}" onclick="activate(1, '${data_id}', '${model}')">Inactive</button>`;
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
            btnActions = btnView + btnEdit + btnDuplicate;
            break;
        case 4:
            btnActions = btnView + btnEdit + btnDuplicate + btnDel;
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
        type: "POST",
        url: "/" + mainURL + "-load-item",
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
        url: "/" + mainURL + "-delete-data",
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

    if (formValidationByID("formNew")) {
        $.ajax({
            type: "POST",
            url: "/" + mainURL + "-save-data",
            dataType: "json",
            data: formData,
            success: function (response) {
                if (response.remarks == "success") {
                    updateTableRow(
                        $("#formNew").find('input[name="id"]').val(),
                        response.data.item
                    );
                    $("#modal-new").modal("hide");
                } else if (response.remarks == "warning") {
                    var inputErr = response.data.inputErr;
                    if (inputErr) {
                        return inputErrToField(inputErr);
                    }
                }
                hideLoading();
                return showToast(response.remarks, response.message);
            },
            error: function (xhr, status, error) {
                console.log(xhr);
                hideLoading();
                return showToast("error", "Internal Error!");
            },
        });
    } else {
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