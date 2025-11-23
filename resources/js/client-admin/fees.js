const iRate = 1; // Interest rate (percentage based) ; 1 means no interest

let tblMain = $("#tblMain");
window.tblMainDT;
window.model;
let modalBtnNew = $("#modal-btn-new");

let mainURL = "/api/client-admin/fees";

let modalTitle = {
    create: "New Fee Details",
    edit: "Edit Fee Details",
    view: "Fee Details",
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
                model = response.data.model;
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
                    {
                        targets: 3, // Index of the ID column
                        className: "text-right",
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
            btnActions = btnView + btnEdit + btnDel;
            break;
    }
    return [
        data_id,
        trimData(grade_levels[value.grade_level], "N/A"),
        trimData(value.name, "N/A"),
        numberToMoney(value.amount),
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
                let $installments = -1;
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
                                case "installment_ids[]":
                                    $installments++;
                                    let _uuid_installment = duplicate
                                        ? ""
                                        : item.installments[$installments]
                                              ._uuid;
                                    $(this).val(_uuid_installment);
                                    break;
                                case "downpayments[]":
                                    $(this).val(
                                        item.installments[$installments]
                                            .downpayment
                                    );
                                    break;
                                case "monthlies[]":
                                    $(this).val(
                                        item.installments[$installments].monthly
                                    );
                                    break;
                                case "months[]":
                                    $(this).val(
                                        item.installments[$installments].months
                                    );
                                    break;
                                case "is_installment":
                                    let is_installment =
                                        item.installments &&
                                        item.installments.length > 0 &&
                                        item.installments[0].monthly > 0;
                                    $(this).prop("checked", is_installment);
                                    if (is_installment) {
                                        $("#installment-card").show();
                                    } else {
                                        $("#installment-card").hide();
                                    }
                                    break;
                                case "discount_type":
                                    // Handle radio button for discount_type
                                    if (item[name] === "percentage") {
                                        $("#discountPercentage")
                                            .prop("checked", true)
                                            .closest("label")
                                            .addClass("active");
                                        $("#discountAmount")
                                            .prop("checked", false)
                                            .closest("label")
                                            .removeClass("active");
                                    } else {
                                        $("#discountAmount")
                                            .prop("checked", true)
                                            .closest("label")
                                            .addClass("active");
                                        $("#discountPercentage")
                                            .prop("checked", false)
                                            .closest("label")
                                            .removeClass("active");
                                    }
                                    break;
                                default:
                                    $(this).val(item[name]);
                                    break;
                            }
                        } else {
                            // console.log(name + "is not declared");
                        }
                    });
                calculateFullpayment();
                addAllCommas();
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
    showLoading("Saving fee...");
    removeAllCommas();
    var formData = $(this).serializeArray();

    // Manually determine and set the correct discount_type value
    let discountType = $("#discountPercentage").is(":checked") ? 'percentage' : 'value';
    let discountTypeFound = false;
    formData.forEach(function(field) {
        if (field.name === 'discount_type') {
            field.value = discountType;
            discountTypeFound = true;
        }
    });
    // If the field wasn't in the serialized data, add it.
    if (!discountTypeFound) {
        formData.push({ name: 'discount_type', value: discountType });
    }

    let isInstallmentChecked = $('[name="is_installment"]').is(":checked");
    if (!isInstallmentChecked) {
        formData.forEach((field) => {
            if (
                field.name.includes("downpayments") ||
                field.name.includes("monthlies")
            ) {
                field.value = "0"; // Set the value to an empty string
            }
        });
    }

    if (formValidationByID("formNew")) {
        $.ajax({
            type: "POST",
            url: `${mainURL}/save-data`,
            dataType: "json",
            data: $.param(formData),
            success: function (response) {
                hideLoading();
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

                return showToast(response.remarks, response.message);
            },
            error: function (xhr, status, error) {
                hideLoading();
                console.log(xhr);
                return showToast("error", "Internal Error!");
            },
        });
    } else {
        hideLoading();
    }
});

function calculateMonthlyDue(
    totalPrice,
    downpayment,
    ratePerMonth,
    totalMonths
) {
    // The interest is the additional 1 month on the payments
    // Calculate the loan amount after downpayment
    let loanAmount = totalPrice - downpayment;

    // Monthly payment formula
    // Hard coded for 8 for existing rules 2025-02-04
    let monthlyPayment = loanAmount / 8;
    return Math.ceil(monthlyPayment);
}

function calculateFullpayment() {
    let amount = parseFloat(removeCommas($(`[name='amount']`).val())) || 0;
    let discount_value = parseFloat(removeCommas($(`[name="discount_value"]`).val())) || 0;
    let inputAmountAfterDiscount = $("#inputAmountAfterDiscount");
    let discounted = 0;

    // Check the ID of the checked radio button instead of its value
    if ($("#discountPercentage").is(":checked")) {
        // Percentage-based discount with correct formula
        discounted = amount - (amount * (discount_value / 100));
    } else {
        // Fixed amount discount
        discounted = amount - discount_value;
    }
    
    // Ensure discounted amount is not negative
    discounted = discounted > 0 ? Math.ceil(discounted) : 0;

    inputAmountAfterDiscount.val(numberToMoney(discounted));
}

$(document).ready(function (e) {
    populateMainTable(true, false);

    $(`[data-key^='dps__']`).on("input", function (e) {
        var element = $(this);
        var elementKey = element.data("key").split("__")[1];
        let downpayment = removeCommas(element.val());
        let amount = removeCommas($(`[name='amount']`).val());
        let months = $(`[data-key='months__${elementKey}']`).val();
        let monthlyElement = $(`[data-key='monthlies__${elementKey}']`);
        if (!(downpayment && amount && months)) {
            return;
        }

        let monthlyDue = calculateMonthlyDue(
            amount,
            downpayment,
            iRate,
            months
        );
        monthlyDue = monthlyDue > 0 ? monthlyDue : 0;
        monthlyElement.val(monthlyDue);
    });

    $(`[name='amount']`).on("input", function (e) {
        // full payment
        calculateFullpayment();
        // installments
        $(`[data-key^='dps__']`).each(function (e) {
            var element = $(this);
            var elementKey = element.data("key").split("__")[1];
            let downpayment = removeCommas(element.val());
            let amount = removeCommas($(`[name='amount']`).val());
            let months = $(`[data-key='months__${elementKey}']`).val();
            let monthlyElement = $(`[data-key='monthlies__${elementKey}']`);
            if (!(downpayment && amount && months)) {
                return;
            }

            let monthlyDue = calculateMonthlyDue(
                amount,
                downpayment,
                iRate,
                months
            );
            monthlyDue = monthlyDue > 0 ? monthlyDue : 0;

            monthlyElement.val(monthlyDue);
        });
        addAllCommas();
    });

    $(`[name="discount_type"]`).on("change", function (e) {
        // full payment
        calculateFullpayment();
    });
    $(`[name="discount_value"]`).on("input", function (e) {
        // full payment
        calculateFullpayment();
    });

    // Initial check for installment card visibility
    if ($("[name='is_installment']").is(":checked")) {
        $("#installment-card").show();
    } else {
        $("#installment-card").hide();
    }

    $("[name='is_installment']").on("change", function (e) {
        if ($(this).is(":checked")) {
            $("#installment-card").show();
        } else {
            $("#installment-card").hide();
        }
    });
});

// Make functions global
window.findById = findById;
window.populateMainTable = populateMainTable;
window.deleteById = deleteById;
window.updateTableRow = updateTableRow;
