let tblMain = $("#tblMain");
let tblHistory = $("#tblHistory");
window.tblMainDT;
window.model;
window.tblHistoryDT;

let modalBtnNew = $("#modal-btn-new");

let mainURL = "/api/client-admin/payments";
let parentsApiUrl = "/api/client-admin/parents";
let studnetsApirUrl = "/api/client-admin/students";
let feesApirUrl = "/api/client-admin/fees";

let modalTitle = {
    create: "New Payment Details",
    edit: "Edit Payment Details",
    view: "Payment History",
};

let selectSchoolYear = $("#selectSchoolYear");

var local_data = {
    list: {
        students: [],
        parents: [],
        mops: [],
    },
    listFrom: "students",
}; // future variable for all local_data to avoid execution of ajax from time to time;

/** Page Variables */
var divFromList = $("#div-from-list");
var divStudentFees = $("#div-student-fees");
var inputFromStudent = $("#inputFromStudent");
var inputFromParent = $("#inputFromParent");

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
            local_data.list.mops = response.data.mops;
            var items = response.data.items;
            if (items && items.length > 0) {
                if (ini) {
                    // script for initial load only
                    model = response.data.model;
                }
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

            var exportOptions = {
                columns: function (idx, data, node) {
                    // Exclude the first column
                    return idx !== 0;
                },
            };

            var dataDT = {
                columnDefs: [
                    {
                        targets: 0, // Index of the ID column
                        visible: false, // Hide the ID column
                    },
                    {
                        targets: 3, // Index of the ID column
                        className: "text-right",
                    },
                    {
                        targets: 4, // Index of the ID column
                        className: "text-right",
                    },
                    {
                        targets: 5, // Index of the ID column
                        className: "text-right",
                    },
                    {
                        targets: 6, // Index of the ID column
                        className: "text-right",
                    },
                ],
                data: rows,
                order: [[1, "asc"]],
                dom: "Bfrtip",
                autoWidth: false,
                buttons: [
                    {
                        extend: "copy",
                        exportOptions: exportOptions,
                    },
                    {
                        extend: "csv",
                        exportOptions: exportOptions,
                    },
                    {
                        extend: "excel",
                        exportOptions: exportOptions,
                    },
                    {
                        extend: "colvis",
                        collectionLayout: "fixed",
                        collectionTitle: "Column visibility",
                        collection: true,
                        text: "Column Visibility",
                        columnText: function (dt, idx, title) {
                            // Optionally, you can customize the text displayed in the column visibility menu
                            return title;
                        },
                        // Exclude the first column from the colvis list
                        columns: function (idx) {
                            return idx !== 0;
                        },
                    },
                ],
            };
            tblMainDT = tblMain.DataTable(dataDT);
            return fltrSchoolYear(selectFltrSchoolYear.val());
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
    // var data_id = value._uuid;
    var data_id = value.enrollment_uuid;
    var total_payments = numberToMoney(value.total_payments, "0.00");
    var btnView = `<i class="fas fa-list" title="View Record" aria-hidden="true" onclick="findById('${data_id}', true)"></i>`;
    if (total_payments == "0.00") {
        btnView = "";
    }
    var btnActions = "N/A";
    switch (4) {
        case 1:
            btnActions = btnView;
            break;
        case 2:
            btnActions = btnView;
            break;
        case 3:
            btnActions = btnView; // + btnEdit;
            break;
        case 4:
            btnActions = btnView; // + btnEdit + btnDel;
            break;
    }
    return [
        data_id,
        trimData(grade_levels[value.grade_level], "N/A"),
        trimData(value.school_year, "N/A"),
        trimData(value.name, "N/A"),
        total_payments,
        numberToMoney(value.total_balance, "0.00"),
        numberToMoney(value.past_dues, "0.00"),
        numberToMoney(value.coming_dues, "0.00"),
        btnActions,
    ];
}
/** End prepareTableRow */

/** Start Function to populate the table history view */
function populateTableHistory(items) {
    tblHistory.find("tbody").empty();

    if ($.fn.DataTable.isDataTable("#" + tblHistory.attr("id"))) {
        tblHistory.DataTable().destroy();
    }

    if (items) {
        if (items.length > 0) {
            var rows = [];
            $.each(items, function (item, value) {
                rows.push(prepareTableRowHistory(value));
            });

            var exportOptions = {
                columns: function (idx, data, node) {
                    // Exclude the first column
                    // return idx !== 0;
                },
            };

            var dataDT = {
                columnDefs: [
                    // {
                    //     targets: 0, // Index of the ID column
                    //     visible: false, // Hide the ID column
                    // },
                    {
                        targets: 1, // Index of the ID column
                        className: "text-right",
                    },
                ],
                data: rows,
                order: [[3, "desc"]],
                dom: "Bfrtip",
                autoWidth: false,
                buttons: [
                    {
                        extend: "copy",
                        exportOptions: exportOptions,
                    },
                    {
                        extend: "csv",
                        exportOptions: exportOptions,
                    },
                    {
                        extend: "excel",
                        exportOptions: exportOptions,
                    },
                    {
                        extend: "colvis",
                        collectionLayout: "fixed",
                        collectionTitle: "Column visibility",
                        collection: true,
                        text: "Column Visibility",
                        columnText: function (dt, idx, title) {
                            // Optionally, you can customize the text displayed in the column visibility menu
                            return title;
                        },
                        // Exclude the first column from the colvis list
                        columns: function (idx) {
                            // return idx !== 0;
                        },
                    },
                ],
            };
            return (tblHistoryDT = tblHistory.DataTable(dataDT));
        }
    }
    return tblHistory
        .find("tbody")
        .append(
            `<td colspan="${
                tblHistory.find("th").length
            }">No data available...</td>`
        );
}
/** End Function to populate the table history view */

/** Start prepareTableRowHistory */
function prepareTableRowHistory(value) {
    return [
        trimData(value.fee_name, "N/A"),
        numberToMoney(value.amount, "0.00"),
        trimData(value.mop_name, "N/A"),
        convertDate(value.created_at, "N/A"),
        trimData(value.created_by, "N/A"),
    ];
}
/** End prepareTableRowHistory */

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
    var modal = $("#modal-payment-histories");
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
            var items = response.data.items;
            if (items) {
                populateTableHistory(items);
                modal.find(".modal-title").html(modalTitle.view);
                modal.modal("show");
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
    if (local_data.list.students.length === 0) {
        displayList(true);
    }
    readOnly("formNew", false);
    $("#formNew")
        .find("[name]")
        .map(function () {
            let isSelect2 =
                $(this).hasClass("select2-single") ||
                $(this).hasClass("select2-multiple");
            let defaultVal =
                $(this).data("default") || $(this).data("default") === 0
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
    showLoading("Saving payment...");
    removeAllCommas();
    var formData = $(this).serializeArray();

    if (formValidationByID("formNew")) {
        $.ajax({
            type: "POST",
            url: `${mainURL}/save-data`,
            dataType: "json",
            data: formData,
            success: function (response) {
                if (response.remarks == "success") {
                    // updateTableRow(
                    //     $("#formNew").find('input[name="id"]').val(),
                    //     response.data.item
                    // );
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
    }
});

function displayList(studentList = true) {
    let listURL = studentList ? "STUDENT" : "PARENT";
    let listApiURL = studentList ? studnetsApirUrl : parentsApiUrl;
    let listObj = studentList ? "students" : "parents";
    let id = "select" + listObj;
    let name = listObj + "_name";

    divFromList.empty();
    divFromList.append(
        `<select class="form-control select2-single" name="${name}" id="${id}" onchange="getStudentFees()">` +
            `</select>`
    );

    if (local_data.list[listObj].length === 0) {
        $.ajax({
            type: "GET",
            url: `${listApiURL}/options`,
            dataType: "json",
            success: function (response) {
                local_data.list[listObj] = response;
                var items = { items: local_data.list[listObj] };
                createSelectOptions2(id, items, { showSelect: listURL });
                iniSelect2();
                hideLoading();
            },
            error: function (xhr) {
                console.log(xhr);
                hideLoading();
            },
        });
        return;
    }

    var items = { items: local_data.list[listObj] };
    createSelectOptions2(id, items, { showSelect: listURL });
    return iniSelect2();
}

function getStudentFees(student_id = false, ini = true) {
    let parent_id = null;
    let url = `${feesApirUrl}/student`;
    if (ini) {
        divStudentFees.empty();
    }
    if (!student_id) {
        student_id = $("#selectstudents").val();
    }
    if (!student_id) {
        parent_id = $("#selectparents").val();
        url = `${feesApirUrl}/parent`;
        if (parent_id === undefined) {
            return;
        }
    }
    $.ajax({
        type: "GET",
        url: url,
        data: {
            parent_id: parent_id,
            student_id: student_id,
            school_year: selectSchoolYear.val(),
        },
        dataType: "json",
        success: function (response) {
            hideLoading();
            if (response.remarks == "success") {
                var items = response.data.items;
                if (items.length > 0) {
                    var totalDue = 0;
                    items.forEach(function (item) {
                        if (item.is_installment) {
                            totalDue += displayFeeInstallment(item);
                            return;
                        }
                        totalDue += displayFee(item);
                        return;
                    });

                    displayTotal(totalDue);
                }
            }
            showToast(response.remarks, response.message);
        },
        error: function (xhr) {
            console.log(xhr);
            hideLoading();
        },
    });
}

function displayTotal(due) {
    due = numberToMoney(due);
    var html = ``;

    html += `<div class="row justify-content-end">`;
    html += `  <div class="form-group col-md-3 text-right mb-0">`;
    html += `    <label>Mode Of Payment</label>`;
    html += `  </div>`;
    html += `  <div class="form-group col-md-3 mb-0">`;
    html += `    <select class="form-control select2-single" name="mode_of_payment" id="mode_of_payment">`;

    local_data.list.mops.forEach(function (item) {
        html += `      <option value="${item._uuid}">${item.name}</option>`;
    });

    html += `    </select>`;
    html += `  </div>`;
    html += `</div>`;
    html += `<div class="row justify-content-end">`;
    html += `  <div class="form-group col-md-3 text-right mb-0">`;
    html += `    <label>Total Amount Due</label>`;
    html += `  </div>`;
    html += `  <div class="form-group col-md-3 mb-0">`;
    html += `    <input type="text" class="form-control text-right" id="totalAmountDue" disabled value="${due}">`;
    html += `  </div>`;
    html += `</div>`;

    html += `<div class="row justify-content-end">`;
    html += `  <div class="form-group col-md-3 text-right mb-0">`;
    html += `    <label>Total Payment</label>`;
    html += `  </div>`;
    html += `  <div class="form-group col-md-3 mb-0">`;
    html += `    <input type="text" class="form-control text-right" id="totalPayment" oninput="calculateChange()" value="${due}">`;
    html += `  </div>`;
    html += `</div>`;

    divStudentFees.append(html);
}

function displayFee(item) {
    var id = item._uuid;

    item.name =
        local_data.listFrom == "students"
            ? item.name
            : item.name + ` (${item.first_name})`;

    var html = ` <h5> ${item.name} </h5>`;
    html += `<div class="row">`;

    html += `<div class="form-group col-md-3">`;
    html += ` <label for="">Total Amount</label>`;
    html += `  <input type="text" class="form-control text-right" disabled value="${numberToMoney(
        item.amount
    )}">`;
    html += `</div>`;

    html += `<div class="form-group col-md-3">`;
    html += ` <label for="">Paid Amount</label>`;
    html += `  <input type="text" class="form-control text-right" disabled value="${numberToMoney(
        item.payments_made
    )}">`;
    html += `</div>`;

    html += `<div class="form-group col-md-3">`;
    html += ` <label for="">Due Date</label>`;
    html += `  <input type="date" class="form-control" disabled value="${item.due_at}">`;
    html += `</div>`;

    html += `<div class="form-group col-md-3">`;
    html += ` <label for="">Payment</label>`;
    html += `  <input name="payment__${id}" type="text" data-id="${id}" data-max="${
        item.remaining_balance
    }" data-min="${
        item.current_due_amount
    }"  class="form-control format-money required text-right forPayments" value="${numberToMoney(
        item.current_due_amount
    )}" oninput="calculateTotal(this)">`;
    html += `</div>`;

    html += `</div>`;

    divStudentFees.append(html);
    return item.current_due_amount;
}

function displayFeeInstallment(item) {
    var id = item._uuid;

    const currentDate = new Date();
    const currentYear = currentDate.getFullYear(); // Get the current year
    const currentMonth = currentDate.getMonth() + 1; // Get the current month (0-11, so add 1)
    var month = currentMonth > 9 ? currentMonth : "0" + currentMonth;

    var due_every = currentYear + "-" + month + "-" + item.due_every;

    const dueDate = new Date(item.due_at);
    var dueYear = dueDate.getFullYear(); // Get the current year
    var dueMonth = dueDate.getMonth() + 1 + item.months; // Get the current month (0-11, so add 1)
    if (dueMonth > 12) {
        dueMonth = dueMonth - 12;
        dueYear += 1;
    }
    var month = dueMonth > 9 ? dueMonth : "0" + dueMonth;

    var last_due_every = dueYear + "-" + month + "-" + item.due_every;

    if (due_every > last_due_every) {
        due_every = last_due_every;
    }

    item.name =
        local_data.listFrom == "students"
            ? item.name
            : item.name + ` (${item.first_name})`;

    if (item.paid_months) {
        html = ` <h5> ${item.name} - (${
            item.paid_months + " out of " + item.months + " paid)"
        } </h5>`;
    } else {
        html = ` <h5> ${item.name} </h5>`;
    }

    html += `<div class="row">`;

    html += `<div class="form-group col-md-3">`;
    html += ` <label for="">Total Amount</label>`;
    html += `  <input type="text" class="form-control text-right" disabled value="${numberToMoney(
        item.amount
    )}">`;
    html += `</div>`;

    html += `<div class="form-group col-md-3">`;
    html += ` <label for="">Paid Amount</label>`;
    html += `  <input type="text" class="form-control text-right" disabled value="${numberToMoney(
        item.payments_made
    )}">`;
    html += `</div>`;

    html += `<div class="form-group col-md-3">`;
    html += ` <label for="">Due Date</label>`;
    html += `  <input type="date" class="form-control" disabled value="${due_every}">`;
    html += `</div>`;

    html += `<div class="form-group col-md-3">`;
    html += ` <label for="">Payment</label>`;
    html += `  <input name="payment__${id}" type="text" data-id="${id}" data-max="${
        item.remaining_balance
    }" data-min="${
        item.current_due_amount
    }" class="form-control format-money required text-right forPayments" value="${numberToMoney(
        item.current_due_amount
    )}" oninput="calculateTotal(this)">`;
    html += `</div>`;

    html += `</div>`;

    divStudentFees.append(html);

    return item.current_due_amount;
}

function calculateTotal(element) {
    var element = $(element);
    var id = element.data("id");
    var max = element.data("max");
    var min = element.data("min");
    var value = removeCommas(element.val());

    $(".text-warning-" + id).remove();
    if (value > max) {
        value = numberToMoney(max);
        element.val(value);
        element.after(
            `<div class="text-warning-${id} text-warning">Payment amount exceeds the remaining balance of (${value}).</div>`
        );
    } else if (value < min) {
        element.val(value);
        element.after(
            `<div class="text-warning-${id} text-warning">Due amount (${min}).</div>`
        );
    }

    var totalPayment = 0;
    $(".forPayments").each(function () {
        var element = $(this);
        var value = removeCommas(element.val());
        totalPayment += parseFloat(value);
    });

    $("#totalPayment").val(numberToMoney(totalPayment));

    $("#change").parent("div").parent("div").remove();
}

function calculateChange() {
    var totalPayment = removeCommas($("#totalPayment").val());
    var amountDue = removeCommas($("#totalAmountDue").val());

    // Easier to use local variable.... but for now let's use this
    var totalPayments = 0;
    $(".forPayments").each(function () {
        var element = $(this);
        var value = removeCommas(element.val());
        totalPayments += parseFloat(value);
    });

    $("#totalPayment").removeClass("is-invalid");
    $(".text-warning-totalPayment").remove();
    $("#saveChanges").prop("disabled", false);
    if (totalPayment > totalPayments) {
        var change = totalPayment - totalPayments;
        if ($("#change").length) {
            $("#change").val(numberToMoney(change));
            return;
        }
        var html = `<div class="row justify-content-end">`;
        html += `  <div class="form-group col-md-3 text-right mb-0">`;
        html += `    <label>Change</label>`;
        html += `  </div>`;
        html += `  <div class="form-group col-md-3 mb-0">`;
        html += `    <input type="text" class="form-control text-right" id="change" value="${change}">`;
        html += `  </div>`;
        html += `</div>`;
        divStudentFees.append(html);
    } else if (totalPayment < totalPayments) {
        $("#change").parent("div").parent("div").remove();
        $("#totalPayment").addClass("is-invalid");
        $("#totalPayment").after(
            `<div class="text-warning-totalPayment text-warning">Total payment is less than the total payments.</div>`
        );
        $("#saveChanges").prop("disabled", true);
    } else {
        $("#change").parent("div").parent("div").remove();
    }
}

$(document).ready(function (e) {
    populateMainTable(true, false);
    var payment_from = $("input[name='payment_from']");

    // Add change event listener to capture selected value
    payment_from.change(function () {
        divStudentFees.empty();
        if (inputFromStudent.prop("checked")) {
            local_data.listFrom = "students";
            return displayList(true);
        }
        local_data.listFrom = "parents";
        return displayList(false);
    });

    selectSchoolYear.change(function () {
        return getStudentFees();
    });
});


// Make functions global
window.findById = findById;
window.populateMainTable = populateMainTable;
window.deleteById = deleteById;
window.updateTableRow = updateTableRow;
window.getStudentFees = getStudentFees;