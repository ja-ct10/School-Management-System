let tblMain = $("#tblMain");
let tblMainDT, model;
let modalBtnNew = $("#modal-btn-new");

let mainURL = "ENROLLMENT";

let modalTitle = {
    create: "New Enrollment Details",
    edit: "Edit Enrollment Details",
    view: "Enrollment Details",
};

let total_amount = 0;
let initial_payment = 0;
let tuition_fee = 0;

let getFees = true; // this use for duplicate enrollment, onchange of student will not trigger fees section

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
    var data_id = value._uuid;
    var btnView = `<i class="fas fa-eye" title="View Record" aria-hidden="true" onclick="findById('${data_id}', true)"></i>`;
    var btnEdit = ` / <i class="fas fa-edit" title="Edit Record" aria-hidden="true" onclick="findById('${data_id}', false)"></i>`;
    var btnDuplicate = ` / <i class="fas fa-copy" title="Duplicate Record" aria-hidden="true" onclick="findById('${data_id}', false, true)"></i>`;
    var btnDel = ` / <i class="fas fa-trash" title="Remove Record" aria-hidden="true" onclick="deleteConfirmation('${data_id}',deleteById)"></i>`;
    var canActivate = access > 1 ? "" : "disabled";
    var btnActive = `<button class="btn btn-success ${canActivate}" onclick="activate(0, '${data_id}', '${model}')">Active</button>`;
    var btnInactive = `<button class="btn btn-warning ${canActivate}" onclick="activate(1, '${data_id}', '${model}')">Inactive</button>`;
    var btnStatus = value.is_active == 1 ? btnActive : btnInactive;
    var btnActions = "N/A";
    switch (access) {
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
        trimData(value.school_year, "N/A"),
        trimData(value.name, "N/A"),
        trimData(value.type ? "New" : "Old", "N/A"),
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
function findById(uuid, isReadOnly = false, duplicate = false) {
    resetForm();
    $("#id").val(uuid);
    readOnly("formNew", isReadOnly);
    showLoading();
    $.ajax({
        type: "GET",
        url: `/enrollments/${uuid}`,
        dataType: "json",
        success: function (response) {
            hideLoading();
            showToast(response.remarks, response.message);
            console.log(response);
            if (response) {
                if (duplicate) {
                    $("#id").val("");
                    $("#selectStudent").val("").trigger("change");
                    getFees = false;
                } else {
                    getFees = true;
                    $("#selectStudent")
                        .val([response.student.uuid])
                        .trigger("change");
                }
                $("#selectGradeLevel").val(response.grade_level);
                $("#selectSchoolYear").val(response.school_year?.uuid);
                $("#selectNewEnrollee").val(response.is_new);
                $("#selectMOP").val(0);
                response.enrollment_fees.forEach((enrollment_fee) => {
                    if (enrollment_fee.is_installment) {
                        $("#selectMOP").val(1);
                    }
                });
                $("#notes").val(response.notes);
                $("#selectStatus").val(response.is_active);
                populateTuitionFeesSection(
                    "",
                    response.enrollment_fees,
                    duplicate
                );

                // Populate existing documents
                $("#existing-documents").empty();
                if (response.documents && response.documents.length > 0) {
                    let documentsHtml = '<div class="col-12"><h6>Existing Documents:</h6></div>';
                    response.documents.forEach(doc => {
                        let deleteButton = isReadOnly ? '' : `<button type="button" class="btn btn-danger btn-sm" onclick="deleteDocument(${doc.id})">Delete</button>`;
                        documentsHtml += `
                            <div class="col-md-6 document-container" data-id="${doc.id}">
                                <p>
                                    <strong>${doc.document_type.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())}:</strong>
                                    <a href="/storage/${doc.file_path}" target="_blank">View Document</a>
                                    ${deleteButton}
                                </p>
                            </div>
                        `;
                    });
                    $("#existing-documents").html(documentsHtml);
                }
            }

            let title = duplicate ? modalTitle.create : modalTitle.edit;
            if(isReadOnly) title = modalTitle.view;
            $("#modal-new .modal-title").html(title);
            $("#modal-new").modal("show");
        },
        error: function (xhr, status, error) {
            console.log(xhr);
            hideLoading();
            return showToast("error", "Internal Error!");
        },
    });
}
/** End Find by ID */

function getLatestEnrollment(id) {
    $.ajax({
        type: "GET",
        url: `/students/${id}/latest-enrollment`,
        dataType: "json",
        success: function (response) {
            var new_grade_levels = Object.keys(grade_levels);
            var currentIndex = new_grade_levels.indexOf(response.grade_level);
            var nextGradeLevel = "";
            if (currentIndex + 1 < new_grade_levels.length) {
                nextGradeLevel = new_grade_levels[currentIndex + 1];
            }

            $("#selectGradeLevel").val(nextGradeLevel);
            $("#selectGradeLevel").trigger("change");
        },
        error: function (xhr, status, error) {
            console.log(xhr);
        },
    });
}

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

function resetForm() {
    $('#formNew')[0].reset();
    $("#formNew").find('select').trigger('change');
    $("#existing-documents").empty();
    $(".upload-status").empty();
    $('#upload-errors').hide();
    total_amount = 0;
    initial_payment = 0;
}

modalBtnNew.click(function (e) {
    readOnly("formNew", false);
    getFees = true;
    resetForm();
    $("#modal-new .modal-title").html(modalTitle.create);
    $("#modal-new").modal("show");
});

$("#formNew").submit(function (e) {
    e.preventDefault(e);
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

                return showToast(response.remarks, response.message);
            },
            error: function (xhr, status, error) {
                console.log(xhr);
                return showToast("error", "Internal Error!");
            },
        });
    }
});

function checkTotal(element) {
    var element = $(element);
    var id = element.data("id");
    var defaultValue = element.data("default");
    var value = removeCommas(element.val());

    $(".text-warning-" + id).remove();
    if (value != defaultValue) {
        //value = numberToMoney(defaultValue);
        //element.val(value);
        element.after(
            `<div class="text-warning-${id} text-warning">Default fee is (${defaultValue}).</div>`
        );
    }

    /* var totalPayment = 0;
    $(".forPayments").each(function () {
        var element = $(this);
        var value = removeCommas(element.val());
        totalPayment += parseFloat(value);
    });

    $("#totalPayment").val(numberToMoney(totalPayment));

    $("#change").parent("div").parent("div").remove(); */
}

function generateElementsForFeesSection(fees = [], duplicate = false) {
    $("#fees").empty();
    let noOfFees = 0;
    // Loop through the array and append options to the select element
    fees.forEach(function (item, index) {
        /* if(item.is_deleted){
            return
        } */
        let item_name = item.name ?? item.fee.name;
        let item_fee = item.amount ?? item.fee;
        let original_fee = item.fee.amount ?? item.fee;
        let due_date = item.due_at ?? "2025-07-15"; // Hardcoded for now
        let item_uuid = item._uuid ?? item.fee.uuid;
        let item_id = item.id ?? null;

        noOfFees++;
        output = `<div class="row col-12">`;
        output += `<div class="form-group col-md-3">`;
        output += `    <label for="selectTuitionFee">${item_name}</label>`;
        output += `</div>`;
        output += `<div class="form-group col-md-3">`;
        output += `    <input data-default="${original_fee}" data-id="${item_uuid}" type="text" class="form-control" name="tuition_fee_amount_${index}"
                                id="tuition_fee_amount_${index}" value="${item_fee}">`;

        output += `    <input type="hidden" class="form-control" name="original_tuition_fee_amount_${index}"
                                id="original_tuition_fee_amount_${index}" value="${item_fee}">`;
        output += `    <input type="hidden" class="form-control" name="fee_name_${index}"
                                id="fee_name_${index}" value="${item_name}">`;
        output += `</div>`;
        output += `<div class="form-group col-md-3">`;
        output += `    <input type="date" class="form-control" name="due_date_${index}"
                                id="due_date_${index}" value="${due_date}">`;
        output += `</div>`;
        output += `<div class="form-group col-md-1 d-flex justify-content-center align-items-center">`;

        if (!item_name.includes("Tuition")) {
            output += `    <input type="checkbox" class="" name="include_fee_${index}"
                                    id="include_fee_${index}" ${
                !item.is_deleted ? "checked" : ""
            }>`;
        } else {
            output += `    <input type="checkbox" class="" hidden name="include_fee_${index}"
                                    id="include_fee_${index}" checked>`;
        }
        output += `</div>`;

        output += `</div>`;

        if (item_name.includes("Tuition")) {
            total_amount += parseFloat(item_fee);
        } else {
            initial_payment += parseFloat(item_fee);
        }

        output += `    <input type="hidden" class="form-control" name="fee_id_${index}"
                                id="fee_id_${index}" value="${item_uuid}" hidden>`;
        if (item_id && !duplicate) {
            output += `    <input type="hidden" class="form-control" name="enrollment_fee_id_${index}"
                                id="enrollment_fee_id_${index}" value="${item_id}" hidden>`;
        }

        loadCalculations($("#selectMOP").val(), item_id ? item : {});

        $("#fees").append(output);

        $(`#include_fee_${index}`).change(function (e) {
            if (!$(this).is(":checked")) {
                initial_payment -= parseFloat(
                    $(`#tuition_fee_amount_${index}`).val()
                );
            } else {
                initial_payment += parseFloat(
                    $(`#tuition_fee_amount_${index}`).val()
                );
            }

            if ($(`#selectMOP`).val() == 0) {
                if ($(`#total_amount`)) {
                    $("#total_amount").val(total_amount + initial_payment);
                }
            }
        });

        $(`#tuition_fee_amount_${index}`).change(function (e) {
            if (item_name.includes("Tuition")) {
                $("#total_amount").val(parseFloat($(this).val()));
                calculateMonthlyAmount();
            }

            checkTotal($(this));
        });

        $("#final_total").val(
            parseFloat(total_amount) + parseFloat(initial_payment)
        );
    });

    output = `    <input type="hidden" class="form-control" name="no_of_fees"
                                id="no_of_fees" value="${noOfFees}">`;
    $("#fees").append(output);
}

function populateTuitionFeesSection(
    grade_level,
    enrollment_fees = [],
    duplicate = false
) {
    //showLoading();
    if (enrollment_fees.length) {
        generateElementsForFeesSection(enrollment_fees, duplicate);
    } else {
        $.ajax({
            type: "POST",
            url: "/FEES-options-all",
            dataType: "json",
            data: {
                grade_level: grade_level,
            },
            success: function (response) {
                console.log("populateTuitionFeesSection", response);
                /* hideLoading();
                if (showMessage) {
                    showToast(response.remarks, response.message);
                } */
                generateElementsForFeesSection(response, duplicate);
            },
            error: function (xhr, status, error) {
                //hideLoading();
                console.log(error);
            },
        });
    }
}

function populateTuitionFees(grade_level) {
    //showLoading();
    $.ajax({
        type: "POST",
        url: "/FEES-options",
        dataType: "json",
        data: {
            grade_level: grade_level,
        },
        success: function (response) {
            /* hideLoading();
            if (showMessage) {
                showToast(response.remarks, response.message);
            } */
            $("#selectTuitionFee").empty();
            var option = $("<option></option>")
                .val("") // Set the value of the option
                .text("Select Tuition Fee"); // Set the text of the option

            // Append the option to the select element
            $("#selectTuitionFee").append(option);
            // Loop through the array and append options to the select element
            response.forEach(function (enrollee) {
                // Create an option element
                var option = $("<option></option>")
                    .val(enrollee._uuid) // Set the value of the option
                    .text(enrollee.name.toUpperCase()); // Set the text of the option

                // Append the option to the select element
                $("#selectTuitionFee").append(option);
            });

            /* $("#selectTuitionFee").change(function (e) {
                $("#tuition_fee_amount").val(1000); 
                console.log($(this).val());
            }); */

            /* if (items && items.length > 0) {
                if (ini) {
                    // script for initial load only
                    model = response.data.model;
                }
                return populateTable(items);
            }
            return populateTable(false); */
        },
        error: function (xhr, status, error) {
            //hideLoading();
            console.log(error);
        },
    });
}

function calculateMonthlyAmount() {
    var totalAmount = parseFloat($("#total_amount").val());
    var downpayment = parseFloat($("#downpayment").val());
    var noOfMonths = parseFloat($("#no_of_months").val());
    $("#monthly_amount").val(
        Math.ceil((totalAmount - downpayment) / (noOfMonths - 1))
    );
    $("#initial_payment").val(
        parseFloat($("#initial_payment").val()) + downpayment
    );
}

function loadCalculations(mop, tuition_fee = {}) {
    $("#calculations").empty();
    let output = "";
    let downpayment = "";
    let noOfMonths = 9;
    let monthlyAmount = "";

    if (tuition_fee.id) {
        downpayment = tuition_fee.downpayment;
        noOfMonths = tuition_fee.months;
        monthlyAmount = tuition_fee.monthly;
    }

    if (mop == 0) {
        output = `<div class="form-group col-md-2">`;
        output += `    <label>Total Amount <span class="text-danger">*</span></label>`;
        output += `    <input type="text" value="${
            total_amount + initial_payment
        }" readonly class="form-control" name="total_amount" id="total_amount">`;
        output += `</div>`;
    } else if (mop == 1) {
        output = `<div class="form-group col-md-2">`;
        output += `    <label>Total Amount <span class="text-danger">*</span></label>`;
        output += `    <input type="text" readonly value="${total_amount}" class="form-control" name="total_amount" id="total_amount">`;
        output += `</div>`;
        output += `<div class="form-group col-md-2">`;
        output += `    <label for="downpayment">Downpayment <span class="text-danger">*</span></label>`;
        output += `    <input type="text" class="form-control required" value="${downpayment}" name="downpayment" id="downpayment">`;
        output += `</div>`;
        output += `<div class="form-group col-md-2">`;
        output += `    <label for="no_of_months">No. of Months <span class="text-danger">*</span></label>`;
        output += `    <input type="number" value="${noOfMonths}" class="form-control required" name="no_of_months" id="no_of_months">`;
        output += `</div>`;
        output += `<div class="form-group col-md-2">`;
        output += `    <label for="monthly_amount">Monthly Amount <span class="text-danger">*</span></label>`;
        output += `    <input type="text" class="form-control" value="${monthlyAmount}" name="monthly_amount" id="monthly_amount">`;
        output += `</div>`;
    }

    $("#calculations").append(output);

    $("#initial_payment").val(initial_payment);

    if (mop == 0) {
        $("#initial_payment").val(
            parseFloat($("#initial_payment").val()) + total_amount
        );
    }

    $("#no_of_months").change(function (e) {
        calculateMonthlyAmount();
    });

    $("#downpayment").change(function (e) {
        calculateMonthlyAmount();
    });
}

function initFileInputs() {
    bsCustomFileInput.init();

    $(".custom-file-input").on("change", function () {
        let fileInput = $(this);
        let statusDiv = fileInput.closest(
            '.form-group'
        ).find('.upload-status');
        let hiddenInput = fileInput.closest(
            '.form-group'
        ).find('input[type="hidden"]');
        let file = fileInput[0].files[0];
        let formData = new FormData();
        formData.append('document', file);
        formData.append('enrollment_id', $("#id").val());

        console.log('Uploading file:', file.name);
        statusDiv.html('<i class="fas fa-spinner fa-spin"></i> Uploading...');

        $.ajax({
            url: '/enrollments/document/upload',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (response) {
                console.log('Upload success:', response);
                if (response.success) {
                    statusDiv.html('<span class="text-success"><i class="fas fa-check-circle"></i> Upload successful</span>');
                    hiddenInput.val(response.file_path);
                } else {
                    statusDiv.html('<span class="text-danger"><i class="fas fa-times-circle"></i> Upload failed: ' + response.message + '</span>');
                    $("#upload-errors").text(response.message).show();
                }
            },
            error: function (xhr, status, error) {
                console.error('Upload error:', xhr, status, error);
                let errorMessage = "Upload failed. Please try again.";
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }
                statusDiv.html(`<span class="text-danger"><i class="fas fa-times-circle"></i> ${errorMessage}</span>`);
                $("#upload-errors").text(errorMessage).show();
            }
        });
    });
}

function deleteDocument(id) {
    deleteConfirmation(id, function(id) {
        $.ajax({
            type: "DELETE",
            url: `/enrollments/document/${id}`,
            success: function (response) {
                showToast(response.remarks, response.message);
                if (response.success) {
                    $(`.document-container[data-id="${id}"]`).remove();
                }
            },
            error: function (xhr, status, error) {
                console.log(xhr);
                return showToast("error", "Internal Error!");
            },
        });
    });
}

$(document).ready(function (e) {
    let lastFocusedElement;

    populateMainTable(true, false);
    initFileInputs();

    $('#modal-new').on('shown.bs.modal', function() {
        lastFocusedElement = document.activeElement;
    });

    $("#modal-new").on("hidden.bs.modal", function () {
        resetForm();
        if (lastFocusedElement) {
            lastFocusedElement.focus();
        }
    });

    $("#selectNewEnrollee").change(function (e) {
        var selectedValue = $(this).val();
        if (selectedValue == 0) {
            $("#new-enrollee").empty();
        } else {
            output = `<div class="form-group col-md-4">`;
            output += `    <label for="selectPreviousSchool">Previous School <span class="text-danger">*</span></label>`;
            output += `    <input type="text" class="form-control required" name="previous_school" id="selectPreviousSchool">`;
            output += `</div>`;
            output += `<div class="form-group col-md-4">`;
            output += `    <label for="selectAdmittedTo">Admitted To <span class="text-danger">*</span></label>`;
            output += `    <input type="text" class="form-control required" name="admitted_to" id="selectAdmittedTo">`;
            output += `</div>`;
            $("#new-enrollee").append(output);
        }
    });

    $("#selectStudent").change(function (e) {
        if (!getFees) {
            return;
        }
        if (!$("#id").val() && $(this).val()) {
            getLatestEnrollment($(this).val());
        }
    });

    $("#selectGradeLevel").change(function (e) {
        var selectedMop = $("#selectMOP").val();
        total_amount = 0;
        initial_payment = 0;
        //populateTuitionFees($(this).val());
        populateTuitionFeesSection($(this).val());

        if ($(this).val() === '1') { // Assuming '1' is the value for Grade 1
            $("#kinder_completion_container").show();
        } else {
            $("#kinder_completion_container").hide();
        }
    });

    $("#selectMOP").change(function (e) {
        var selectedValue = $(this).val();
        loadCalculations(selectedValue);
    });
});