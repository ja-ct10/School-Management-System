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
            showToast(response.remarks, response.message);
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
    // Destroy existing DataTable if initialized
    if ($.fn.dataTable.isDataTable(tblMain)) {
        tblMain.DataTable().clear().destroy();
    }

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
/*
function findById(id, isReadOnly = false, duplicate = false) {
    readOnly("formNew", isReadOnly);
    showLoading();

    $.ajax({
        type: "GET",
        url: `${mainURL}/load-item`,
        data: { id: id },
        dataType: "json",
        success: function (response) {
            hideLoading();
            showToast(response.remarks, response.message);

            const item = response.data.item;

            if (item) {
                const resetNames = ["_uuid", "lrn", "first_name", "email", "date_of_birth", "gender"];

                $("#formNew")
                    .find("[name]")
                    .each(function () {
                        const name = $(this).attr("name");

                        if (item[name] !== null && item[name] !== undefined) {
                            const value = duplicate && resetNames.includes(name) ? "" : item[name];

                            // Handle parent select dropdown
                            if (name === "parent_user_id") {
                                const parentSelect = $(this);

                                if (item.parent_user_id) {
                                    // Check if the option exists
                                    if (parentSelect.find(`option[value='${item.parent_user_id}']`).length === 0) {
                                        // Add the option dynamically
                                        const newOption = new Option(item.parent_name, item.parent_user_id, true, true);
                                        parentSelect.append(newOption).trigger('change');
                                    } else {
                                        // Select the existing option
                                        parentSelect.val(item.parent_user_id).trigger('change');
                                    }
                                } else {
                                    parentSelect.val("").trigger('change');
                                }
                            } else if ($(this).hasClass("select2-single")) {
                                // For other Select2 selects
                                $(this).val(value).trigger('change');
                            } else {
                                $(this).val(value);
                            }
                        }
                    });

                const title = duplicate ? modalTitle.create : modalTitle.edit;
                $("#modal-new .modal-title").html(title);
                $("#modal-new").modal("show");
            }
        },
        error: function (xhr, status, error) {
            hideLoading();
            console.error(xhr);
            showToast("error", "Internal Error!");
        }
    });
}
    */
function findById(id, isReadOnly = false, duplicate = false) {
    readOnly("formNew", isReadOnly);
    showLoading();

    $.ajax({
        type: "GET",
        url: `${mainURL}/load-item`,
        data: { id: id },
        dataType: "json",
        success: function (response) {
            hideLoading();
            showToast(response.remarks, response.message);

            const item = response.data.item;

            if (item) {
                const resetNames = ["_uuid", "lrn", "first_name", "email", "date_of_birth", "gender"];

                // Set the id field for edit mode (not duplicate)
                if (!duplicate) {
                    $("input[name='id']").val(item._uuid);
                } else {
                    $("input[name='id']").val("");
                }

                $("#formNew")
                    .find("[name]")
                    .each(function () {
                        const name = $(this).attr("name");

                        // Skip the 'id' field as we handled it above
                        if (name === 'id') {
                            return;
                        }

                        if (item[name] !== null && item[name] !== undefined) {
                            const value = duplicate && resetNames.includes(name) ? "" : item[name];

                            // Handle parent select dropdown
                            if (name === "parent_user_id") {
                                const parentSelect = $(this);

                                if (item.parent_user_id) {
                                    // Check if the option exists
                                    if (parentSelect.find(`option[value='${item.parent_user_id}']`).length === 0) {
                                        // Add the option dynamically
                                        const newOption = new Option(item.parent_name, item.parent_user_id, true, true);
                                        parentSelect.append(newOption).trigger('change');
                                    } else {
                                        // Select the existing option
                                        parentSelect.val(item.parent_user_id).trigger('change');
                                    }
                                } else {
                                    parentSelect.val("").trigger('change');
                                }
                            } else if ($(this).hasClass("select2-single")) {
                                // For other Select2 selects
                                $(this).val(value).trigger('change');
                            } else {
                                $(this).val(value);
                            }
                        }
                    });

                const title = duplicate ? modalTitle.create : modalTitle.edit;
                $("#modal-new .modal-title").html(title);
                $("#modal-new").modal("show");
            }
        },
        error: function (xhr, status, error) {
            hideLoading();
            console.error(xhr);
            showToast("error", "Internal Error!");
        }
    });
}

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
    e.preventDefault();
    showLoading("Saving student...");

    var formData = $(this).serializeArray();
    var saveTimeout = setTimeout(function() {
        hideLoading();
        showToast("error", "Request timed out. Please try again.");
    }, 8000);

    if (!formValidationByID("formNew")) {
        hideLoading();
        return; // Stop if basic front-end validation fails
    }

    $.ajax({
        type: "POST",
        url: `${mainURL}/save-data`,
        dataType: "json",
        data: formData,
        success: function (response) {
            // Always hide loading first
            hideLoading();

            if (response.remarks === "success") {
                // Show success toast first
                showToast(response.remarks, response.message);
                /*
                // Update the table row
                updateTableRow(
                    $("#formNew").find('input[name="id"]').val(),
                    response.data.item
                );
                */
                // Refresh the entire table
                populateMainTable(false, false);
                // Close modal
                $("#modal-new").modal("hide");
            } else if (response.remarks === "warning") {
                var inputErr = response.data.inputErr;
                if (inputErr) {
                    inputErrToField(inputErr); // highlight validation errors
                }
                showToast(response.remarks, response.message);
            }
        },
        error: function (xhr, status, error) {
            hideLoading();
            console.log(xhr);
            showToast("error", "Internal Error!");
        },
    });
});

$(document).ready(function (e) {
    populateMainTable(true, false);
});

// Make functions global
window.findById = findById;
window.populateMainTable = populateMainTable;
window.deleteById = deleteById;
window.updateTableRow = updateTableRow;