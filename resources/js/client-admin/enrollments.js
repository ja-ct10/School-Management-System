let tblMain = $("#tblMain");
window.tblMainDT;
window.model;
let modalBtnNew = $("#modal-btn-new");

let mainApiURL = "/api/client-admin/enrollments";
let feesApiURL = "/api/client-admin/fees";
let studentsApiURL = "/api/client-admin/students";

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
    
    // Get current filter values
    let filterData = {};
    if ($('#selectFltrGradeLevel').length && $('#selectFltrGradeLevel').val()) {
        filterData.grade_level = $('#selectFltrGradeLevel').val();
    }
    if ($('#selectFltrSchoolYear').length && $('#selectFltrSchoolYear').val()) {
        filterData.school_year_id = $('#selectFltrSchoolYear').val();
    }
    
    $.ajax({
        type: "GET",
        url: `${mainApiURL}/`, // Change from "/" to "/load-items"
        dataType: "json",
        data: filterData,
        success: function (response) {
            hideLoading();
            if (showMessage) {
                showToast(response.remarks, response.message);
            }
            var items = response.data.items;
            if (items && items.length > 0) {
                if (ini) {
                    model = response.data.model;
                }
                return populateTable(items);
            }
            return populateTable(false);
        },
        error: function (xhr, status, error) {
            hideLoading();
            console.error("Error loading table data:", xhr.responseText);
            const tbody = tblMain.find("tbody");
            tbody.empty();
            const colspan = tblMain.find("th").length;
            const errorMessage = xhr.responseJSON?.message || "A server error occurred. Please try again later.";
            tbody.append(
                `<tr><td colspan="${colspan}" class="text-center text-danger">
` +
                `<i class="fas fa-exclamation-triangle"></i> ${errorMessage}
` +
                `</td></tr>`
            );
        },
    });
}

function populateTable(items) {
    if ($.fn.DataTable.isDataTable(tblMain)) {
        tblMain.DataTable().clear().destroy();
    }
    tblMain.find("tbody").empty();
    if (items && items.length > 0) {
        
        var rows = [];
        $.each(items, function (item, value) {
            if(value.student){
                rows.push(prepareTableRow(value));
            }
        });

        var dataDT = {
            columnDefs: [
                { targets: 0, visible: false },
            ],
            data: rows,
            order: [[1, "asc"]],
        };
        tblMainDT = tblMain.DataTable(dataDT);
        try {
            if (typeof fltrSchoolYear === 'function') {
                return fltrSchoolYear(selectFltrSchoolYear.val());
            }
        } catch (e) {
            console.warn('fltrSchoolYear function not defined or failed.', e);
        }
    } else {
        tblMain.find("tbody").append(
            `<td colspan="${tblMain.find("th").length}">No data available...</td>`
        );
    }
}

function prepareTableRow(value) {
    var data_id = value.uuid;
    var btnView = `<a href="javascript:void(0)" class="btn btn-info btn-sm btn-flat" title="View Record" onclick="findById('${data_id}', true)"><i class="fas fa-search-plus"></i></a>`;
    var btnEdit = `<a href="javascript:void(0)" class="btn btn-primary btn-sm btn-flat" title="Edit Record" onclick="findById('${data_id}', false)"><i class="fas fa-pencil-alt"></i></a>`;
    var btnDel = `<a href="javascript:void(0)" class="btn btn-danger btn-sm btn-flat" title="Remove Record" onclick="deleteConfirmation('${data_id}', deleteById)"><i class="fas fa-trash-alt"></i></a>`;

    var btnActions = "N/A";
    var btnStatus = value.status;

    // Determine actions based on status
    switch (btnStatus) {
        case "Pending":
            // Enable all buttons for "Pending"
            btnActions = `${btnView} ${btnEdit} ${btnDel}`;
            break;
        case "Accepted":
            // Only show "View" button (hide Edit and Delete)
            btnActions = `${btnView}`;
            break;
        case "Rejected":
            // Enable all buttons for "Rejected"
            btnActions = `${btnView} ${btnEdit} ${btnDel}`;
            break;
        default:
            // Default behavior: Only show "View" button (you can customize this as needed)
            btnActions = btnView;
            break;
    }

    // Return the row data for the table
    return [
        data_id,
        trimData(grade_levels[value.grade_level], "N/A"),
        trimData(value.school_year.name, "N/A"),
        trimData(value.student.user.first_name + " " + value.student.user.last_name, "N/A"),
        trimData(value.type ? "New" : "Old", "N/A"),
        btnStatus,
        btnActions,
    ];
}



function updateTableRow(id = null, value) {
    var rowValue = prepareTableRow(value);
    if (id) {
        tblMainDT.rows().every(function () {
            var data = this.data();
            if (data[0] === id) {
                this.data(rowValue);
                return false;
            }
        });
        tblMainDT.draw();
    } else {
        tblMainDT.row.add(rowValue).draw();
    }
}


function findById(uuid, isReadOnly = false, duplicate = false) {
    resetForm();
    $("#id").val(uuid);
    readOnly("formNew", isReadOnly);  // Set form as read-only if necessary
    showLoading();
    $("#div_status").show();
    $("#div_remarks").show();

    if(isReadOnly){
        $("#submitReviewBtn").text("Submit Review");
    }else{
        $("#submitReviewBtn").text("Submit");
    }

    $.ajax({
        type: "GET",
        url: `${mainApiURL}/${uuid}`,
        dataType: "json",
        success: function (response) {
            hideLoading();
            //showToast(response.remarks, response.message);

            if (response) {
                // Reset form fields when duplicating
                if (duplicate) {
                    $("#id").val("");
                    $("#selectStudent").val("").trigger("change");
                    getFees = false;
                } else {
                    getFees = true;
                    $("#selectStudent").val([response.student.uuid]).trigger("change");
                }

                loadTuitionFeeByGradeLevel(response.grade_level);

                // Populate form fields
                $("#selectGradeLevel").val(response.grade_level);
                $("#selectSchoolYear").val(response.school_year?.uuid);
                $("#selectNewEnrollee").val(response.is_new);

                // Set Tuition Fee and MOP if available
                let isInstallment = response.enrollment_fees.some(fee => fee.is_installment);
                $("#selectMOP").val(isInstallment ? 1 : 0);

                $("#notes").val(response.notes);
                $("#selectStatus").val(response.is_active);  // Set the status dropdown

                // If installment is selected, populate payment details
                if (isInstallment) {
                    if (response.downpayment) {
                        $("#downpayment").val(response.downpayment);
                    }
                    if (response.no_of_months) {
                        $("#no_of_months").val(response.no_of_months);
                    }
                    updateSummaryView(); // Recalculate summary with correct values
                }

                // Review & Save Step: Populate review section
                $("#review_student").text(`${response.student.user.first_name} ${response.student.user.last_name}`);
                $("#review_grade_level").text(response.grade_level);
                $("#review_school_year").text(response.school_year.name);
                $("#review_is_new").text(response.is_new ? "Yes" : "No");

                // Optionally populate tuition fee (if available)
                if (response.enrollment_fees.length > 0) {
                    const tuitionFee = response.enrollment_fees[0]; // Assume the first fee is the one we need
                    $("#review_tuition_fee").text(tuitionFee.amount || "N/A");
                }

                // Documents review section
                response.documents.forEach(doc => {
                    addDocumentBadge(doc);
                });

                // Show or hide the document upload step depending on the documents available
                toggleDocumentUploadStep();

                // Pre-fill remarks if available
                if (response.remarks) {
                    $("#remarks").val(response.remarks);  // Set remarks in the form
                }

                // Populate status dropdown for Pending status
                $("#status").val(response.status); // Fill the status dropdown with "Pending" value
                
                // Handle the Remarks & Status fields based on the enrollment status
                if (response.status === "Pending") {
                    $('#status').attr("disabled", false);
                    $('#remarks').attr("disabled", false);
                    $('#submitReviewBtn').show();
                } else if (response.status === "Rejected") {
                    $('#status').attr("disabled", false);
                    $('#remarks').attr("disabled", false);
                    $('#submitReviewBtn').show();
                } else if (response.status === "Approved") {
                    $('#status').attr("disabled", true);
                    $('#remarks').attr("disabled", true);
                    $('#submitReviewBtn').hide();
                }
            }

            // Set modal title based on action (edit, create, view)
            let title = duplicate ? modalTitle.create : modalTitle.edit;
            if (isReadOnly) title = modalTitle.view;
            $("#modal-new .modal-title").html(title);

            // Show modal
            $("#modal-new").modal("show");
        },
        error: function (xhr, status, error) {
            console.log(xhr);
            hideLoading();
            return showToast("error", "Internal Error!");
        },
    });
}

// Utility function to enable/disable fields
function setFieldsReadonly(isReadOnly, excludeFields = []) {
    $("#formNew")
        .find("[name]")
        .each(function () {
            let name = $(this).attr("name");
            // Disable all fields except the excluded ones (status and remarks)
            if (excludeFields.indexOf(name) === -1) {
                if (name === "status") {
                    // Handle the status dropdown separately (disable it when needed)
                    //$(this).prop("disabled", isReadOnly); 
                    $(this).attr("disabled", isReadOnly);
                } else if (name === "remarks") {
                    // Handle the remarks textarea (readonly when needed)
                    $(this).prop("readonly", isReadOnly); 
                } else {
                    // Handle all other fields (disable them)
                    $(this).prop("disabled", isReadOnly);
                }
            }
        });
}




function addDocumentBadge(doc) {
    const fileName = doc.file_path.split('/').pop(); // Extract file name
    const fileUrl = `${mainURL}/storage/${doc.file_path}`;
    let badgeId = '';

    switch (doc.document_type) {
        case 'psa_birth_certificate':
            badgeId = 'badge-birth-certificate';
            break;
        case 'good_moral_certificate':
            badgeId = 'badge-good-moral';
            break;
        case 'form_138':
            badgeId = 'badge-report-card';
            break;
        case 'kinder_completion_certificate':
            badgeId = 'badge-kinder-completion-certificate';
            break;
    }

    if (badgeId) {
        const badgeHtml = `
            <span class="badge badge-secondary mr-2">
                <a class="text-dark" href="${fileUrl}" target="_blank">${fileName}</a>
            </span>
        `;
        $(`#${badgeId}`).html(badgeHtml);
    }
}

function getInputIdFromDocumentType(documentType) {
    switch (documentType) {
        case 'psa_birth_certificate':
            return 'birth_certificate';
        case 'good_moral_certificate':
            return 'good_moral';
        case 'form_138':
            return 'report_card';
        case 'kinder_completion_certificate':
            return 'kinder_completion_certificate';
        default:
            return '';
    }
}

// Handle file upload: Auto-update badge when new file is selected, removing the old badge automatically
$(".custom-file-input").change(function (e) {
    const fileInputId = e.target.id;
    const badgeId = `badge-${fileInputId}`;

    // Hide the existing badge (if any) for this document type
    $(`#${badgeId}`).html('');

    // Get the name of the selected file
    const fileName = e.target.files[0].name;

    // Display the new file name as a badge
    $(`#${badgeId}`).html(`
        <span class="badge badge-warning mr-2">
            ${fileName}
        </span>
    `);
});





function createDocumentListItem(doc, isReadOnly) {
    // Assuming 'doc.file_path' contains the relative path to the document in your storage system
    let documentHtml = `<a href="${mainURL}/storage/${doc.file_path}" target="_blank" class="list-group-item list-group-item-action">
                            ${doc.document_type.replace('_', ' ').toUpperCase()} 
                            <span class="badge badge-info">${doc.file_path.split('/').pop()}</span>
                         </a>`;
    
    if (!isReadOnly) {
        documentHtml += `<button type="button" class="btn btn-danger btn-sm" onclick="removeDocument(${doc.id})">Remove</button>`;
    }

    return documentHtml;
}


function getLatestEnrollment(id) {
    $.ajax({
        type: "GET",
        url: `${studentsApiURL}/${id}/latest-enrollment`,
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

function deleteById(id) {
    $.ajax({
        type: "DELETE",
        url: `${mainApiURL}/`,
        data: { id: id },
        dataType: "json",
        success: function (response) {
            tblMainDT.rows().every(function () {
                var data = this.data();
                if (data && data[0] === id) {
                    this.remove();
                    return false;
                }
            });
            tblMainDT.draw();
            showToast(response.remarks, response.message);
        },
        error: function (xhr, status, error) {
            console.log(xhr);
            return showToast("error", "Internal Error!");
        },
    });
}

function resetForm() {
    $('#formNew')[0].reset();
    $("#formNew").find('select').trigger('change');
    $("#document-list-container").empty();
    $(".upload-status").empty();
    $('#upload-errors').hide();
    $("#installment_options_container").empty();
    $("#summary_container").empty();
    $(".fee-validation-message").empty();
    total_amount = 0;
    initial_payment = 0;
}

modalBtnNew.click(function (e) {
    readOnly("formNew", false);
    getFees = true;
    resetForm();

    $("#modal-new .modal-title").html(modalTitle.create);
    $("#modal-new").modal("show");
    $("#div_status").hide();
    $("#div_remarks").hide();
    $("#status").val("");
    $("#remarks").val("");
    toggleDocumentUploadStep();
    $("#submitReviewBtn").text("Submit Enrollment");
});

$("#formNew").submit(function (e) {
    e.preventDefault();

    if (!formValidationByID("formNew")) return;

    const form = this;
    const formData = new FormData(form); // 🔥 Use FormData to include files

    // Add status based on whether the enrollment is Pending or updated
    const status = $("#review_accept_reject_buttons").is(":visible") 
        ? $("#review_remarks").val() === "" ? "Pending" : "Accepted" // Default to "Pending" if no remarks
        : "Pending";  // Default status if not in review mode
    formData.append('status', status);

    showLoading(); // 🔥 Show loading overlay

    $.ajax({
        type: "POST",
        url: `${mainApiURL}/`,
        //dataType: "json",
        data: formData,
        processData: false, // 🔥 Required for FormData
        contentType: false, // 🔥 Required for FormData
        success: function (response) {
            hideLoading(); // 🔥 Hide loading when done

            showToast(response.remarks, response.message);

            if (response.remarks === "success") {
                populateMainTable(true, false);
                initFileInputs();
                $("#modal-new").modal("hide");
            } else if (response.remarks === "warning") {
                var inputErr = response.data.inputErr;
                if (inputErr) inputErrToField(inputErr);
            }
        },
        error: function (xhr, status, error) {
            hideLoading(); // 🔥 Hide loading on error
            console.log(xhr);
            showToast("error", "Internal Error!");
        }
    });
});

// Attach the submit review button event handler
$("#submitReviewBtn").click(function () {
    // Show loading overlay
    showLoading();

    // Create a new FormData object from the form
    var formData = new FormData($("#formNew")[0]);

    // Manually append values of disabled fields (they are not included by default)
    $("#formNew")
        .find("[name]")  // Loop over all form elements
        .each(function () {
            var name = $(this).attr("name");
            var value = $(this).val();

            // Check if the field is disabled and has a value
            if ($(this).prop("disabled") && value) {
                formData.append(name, value);  // Append the disabled field value manually
            }
        });

    // Submit the form via AJAX
    $.ajax({
        type: "POST",
        url: `${mainApiURL}/`,  // Adjust the URL to your save endpoint
        data: formData,
        processData: false,  // Required for FormData
        contentType: false,  // Required for FormData
        success: function (response) {
            hideLoading();  // Hide loading overlay

            // Show the response toast
            showToast(response.remarks, response.message);

            if (response.remarks === "success") {
                populateMainTable(true, false);
                initFileInputs();
                $("#modal-new").modal("hide");
            } else if (response.remarks === "warning") {
                var inputErr = response.data.inputErr;
                if (inputErr) inputErrToField(inputErr);
            }
        },
        error: function (xhr, status, error) {
            hideLoading();
            console.log(xhr);
            showToast("error", "Internal Error!");
        }
    });
});



function validateFeeAmount(element) {
    const input = $(element);
    const validationMessage = input.next(".fee-validation-message");
    const defaultValue = parseFloat(input.data('default'));
    const currentValue = parseFloat(input.val());
    const variance = 0.20; // 20% variance allowed

    if (isNaN(defaultValue) || isNaN(currentValue) || defaultValue === 0) {
        validationMessage.empty();
        return;
    }

    const lowerBound = defaultValue * (1 - variance);
    const upperBound = defaultValue * (1 + variance);

    if (currentValue < lowerBound) {
        validationMessage.text(`Warning: Amount is lower than the standard fee of ${numberToMoney(defaultValue)}.\n`).removeClass('text-success').addClass('text-warning');
    } else if (currentValue > upperBound) {
        validationMessage.text(`Warning: Amount is higher than the standard fee of ${numberToMoney(defaultValue)}.\n`).removeClass('text-success').addClass('text-warning');
    } else {
        validationMessage.text('Amount is within the standard range.\n').removeClass('text-warning').addClass('text-success');
    }
}

function generateElementsForFeesSection(fees = [], duplicate = false) {
    $("#fees").empty();
    let noOfFees = 0;
    fees.forEach(function (item, index) {
        let item_name = item.name ?? item.fee.name;
        let item_fee = item.amount ?? item.fee;
        let original_fee = item.fee.amount ?? item.fee;
        let due_date = item.due_at ?? "2025-07-15";
        let item_uuid = item._uuid ?? item.fee.uuid;
        let item_id = item.id ?? null;

        noOfFees++;
        let output = `<div class="row col-12">\n`;
        output += `<div class="form-group col-md-3"><label>${item_name}</label></div>`;
        output += `<div class="form-group col-md-3"><input data-default="${original_fee}" data-id="${item_uuid}" type="text" class="form-control fee-amount-input" name="tuition_fee_amount_${index}" id="tuition_fee_amount_${index}" value="${item_fee}"><div class="text-muted small fee-validation-message"></div></div>`;
        output += `<div class="form-group col-md-3"><input type="date" class="form-control" name="due_date_${index}" id="due_date_${index}" value="${due_date}"></div>`;
        output += `<div class="form-group col-md-1 d-flex justify-content-center align-items-center">\n`;

        if (!item_name.includes("Tuition")) {
            output += `<input type="checkbox" class="fee-include-checkbox" name="include_fee_${index}" id="include_fee_${index}" ${!item.is_deleted ? "checked" : ""}>`;
        } else {
            $('#tuition_fee_amount').val(item_fee).attr('data-default', original_fee);
            output += `<input type="checkbox" hidden name="include_fee_${index}" id="include_fee_${index}" checked>`;
        }
        output += `</div></div>`;

        output += `<input type="hidden" name="fee_name_${index}" id="fee_name_${index}" value="${item_name}">`;
        output += `<input type="hidden" name="fee_id_${index}" value="${item_uuid}">`;
        if (item_id && !duplicate) {
            output += `<input type="hidden" name="enrollment_fee_id_${index}" value="${item_id}">`;
        }

        $("#fees").append(output);
    });

    $("#fees").append(`<input type="hidden" name="no_of_fees" value="${noOfFees}">`);
    
    $(".fee-amount-input, .fee-include-checkbox").on('input', updateSummaryView);

    let tuitionFeeData = fees.find(f => (f.name ?? f.fee.name).includes("Tuition")) || {};
    loadInstallmentInputs($("#selectMOP").val(), tuitionFeeData);
}

function populateTuitionFeesSection(grade_level, enrollment_fees = [], duplicate = false) {
    if (enrollment_fees.length) {
        generateElementsForFeesSection(enrollment_fees, duplicate);
    } else {
        $.ajax({
            type: "GET",
            url: `${feesApiURL}/options-all`,
            dataType: "json",
            data: { grade_level: grade_level },
            success: function (response) {
                generateElementsForFeesSection(response, duplicate);
            },
            error: function (xhr, status, error) { console.log(error); },
        });
    }
}

function loadInstallmentInputs(mop, tuition_fee = {}) {
    const container = $("#installment_options_container");
    container.empty();
    if (mop == 1) { // 1 is Installment
        let downpayment = tuition_fee.downpayment || "";
        let noOfMonths = tuition_fee.months || 9;

        let output = `
            <div class="form-group col-md-6 text-center">
                <label for="downpayment">Downpayment <span class="text-danger">*</span></label>
                <input type="text" class="form-control required" value="${downpayment}" name="downpayment" id="downpayment">
            </div>
            <div class="form-group col-md-6 text-center">
                <label for="no_of_months">No. of Months <span class="text-danger">*</span></label>
                <input type="number" value="${noOfMonths}" class="form-control required" name="no_of_months" id="no_of_months">
            </div>
        `;
        container.html(output);

        $("#downpayment, #no_of_months").on('input', updateSummaryView);
    }
    updateSummaryView();
}

function updateSummaryView() {
    const summaryContainer = $("#summary_container");
    const mop = $("#selectMOP").val();
    const tuitionFee = parseFloat($("#tuition_fee_amount").val()) || 0;

    let otherFees = 0;
    $("#fees input[type='checkbox']:checked").each(function() {
        if (!$(this).attr("id").includes("include_fee_") || $(this).is("[hidden]")) return;
        const index = $(this).attr("id").split("_").pop();
        const feeName = $("#fee_name_" + index).val();
        if (feeName && !feeName.includes("Tuition")) {
            otherFees += parseFloat($(`#tuition_fee_amount_${index}`).val()) || 0;
        }
    });

    let totalAmount = tuitionFee + otherFees;
    let downpayment = parseFloat($("#downpayment").val()) || 0;
    let noOfMonths = parseInt($("#no_of_months").val()) || 1;
    let monthlyAmount = 0;
    let remainingBalance = 0;

    let summaryHtml = '<dl class="row">';

    if (mop == 1) { // Installment
        remainingBalance = tuitionFee - downpayment;
        summaryHtml += `
            <dt class="col-sm-6">Tuition Fee</dt>
            <dd class="col-sm-6 text-right">${numberToMoney(tuitionFee)}</dd>
            <dt class="col-sm-6">Other Fees</dt>
            <dd class="col-sm-6 text-right">${numberToMoney(otherFees)}</dd>
            <dt class="col-sm-6">Downpayment</dt>
            <dd class="col-sm-6 text-right">${numberToMoney(downpayment)}</dd>
            <dt class="col-sm-6">Remaining Balance</dt>
            <dd class="col-sm-6 text-right">${numberToMoney(remainingBalance)}</dd>
        `;
        if (noOfMonths > 1 && remainingBalance > 0) {
            monthlyAmount = Math.ceil(remainingBalance / (noOfMonths - 1));
            summaryHtml += `
                <dt class="col-sm-6">Monthly Amount</dt>
                <dd class="col-sm-6 text-right">${numberToMoney(monthlyAmount)}</dd>
                <dt class="col-sm-6 text-muted">(for ${noOfMonths - 1} months)</dt><dd class="col-sm-6"></dd>
            `;
        } else if (noOfMonths === 1 && remainingBalance > 0) {
             monthlyAmount = remainingBalance;
             summaryHtml += `
                <dt class="col-sm-6">Balance Payable</dt>
                <dd class="col-sm-6 text-right">${numberToMoney(monthlyAmount)}</dd>
            `;
        }

        summaryHtml += `
            <dt class="col-sm-6 border-top pt-2">Total Payable</dt>
            <dd class="col-sm-6 text-right border-top pt-2">${numberToMoney(totalAmount)}</dd>
        `;

    } else { // Full Payment
        summaryHtml += `
            <dt class="col-sm-6">Total Amount</dt>
            <dd class="col-sm-6 text-right">${numberToMoney(totalAmount)}</dd>
        `;
    }

    summaryHtml += '</dl>';
    summaryContainer.html(summaryHtml);

    summaryContainer.append(`<input type="hidden" name="monthly_amount" value="${monthlyAmount}">`);
    summaryContainer.append(`<input type="hidden" name="final_total" value="${totalAmount}">`);
}

function toggleDocumentUploadStep() {
    /* $("#documents-content").show();
    $("#documents-disabled-message").hide(); */
}

function initFileInputs() {
    bsCustomFileInput.init();

    $("#add_document").on("click", function () {

        const documentType = $("#document_type").val();
        const fileInput = $("#document_file")[0];
        const files = fileInput.files;

        if (!documentType) {
            $("#upload-errors").text("Please select a document type.").show();
            return;
        }
        if (files.length === 0) {
            $("#upload-errors").text("Please select at least one file.").show();
            return;
        }

        $("#upload-errors").hide();
        $("#upload_status").html('<i class="fas fa-spinner fa-spin"></i> Uploading...');

        const fileArray = Array.from(files); // Convert FileList to array
        let uploadPromises = [];

        fileArray.forEach((file) => {
            const formData = new FormData();
            formData.append('document', file);
            formData.append('document_type', documentType);

            uploadPromises.push(
                $.ajax({
                    url: `${mainApiURL}/document/upload`,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false
                })
            );
        });

        Promise.all(uploadPromises).then((responses) => {

            $("#upload_status").html(
                '<span class="text-success"><i class="fas fa-check-circle"></i> All files uploaded successfully</span>'
            );

            // Add uploaded files to UI
            responses.forEach((response, index) => {
                if (!response.success) return;

                const file = fileArray[index]; // Safe reference to the file

                const tempDocument = {
                    id: null, // Document ID will be generated after DB save
                    file_path: response.file_path,
                    file_size: file.size,
                    document_type: documentType
                };

                addDocumentToList(tempDocument);

                // Add hidden input fields with the file path to the form
                const inputField = $('<input>')
                    .attr('type', 'hidden')
                    .attr('name', documentType + '_path') // Field name matches document type
                    .val(response.file_path);

                $("#formNew").append(inputField);
            });

            // Clear inputs after use
            $("#document_file").val('');
            $("#document_type").val('');
            bsCustomFileInput.init();

        }).catch((error) => {
            console.error("Upload error:", error);
            const errorMessage = error.responseJSON?.message || "Upload failed. Please try again.";

            $("#upload_status").html(
                `<span class="text-danger"><i class="fas fa-times-circle"></i> ${errorMessage}</span>`
            );
            $("#upload-errors").text(errorMessage).show();
        });
    });
}

function addDocumentToList(document) {
    const listItem = createDocumentListItem(document);
    if ($("#document-list-container .document-list").length === 0) {
        $("#document-list-container").html('<div class="list-group document-list"></div>');
    }
    $("#document-list-container .document-list").append( listItem );
}

function deleteDocument(id) {
    deleteConfirmation(id, function(id) {
        $.ajax({
            type: "DELETE",
            url: `${mainApiURL}/document/${id}`,
            success: function (response) {
                showToast(response.remarks, response.message);
                if (response.remarks === "success") {
                    $(`.document-list-item[data-id="${id}"]`).remove();
                }
            },
            error: function (xhr, status, error) {
                console.log(xhr);
                return showToast("error", "Internal Error!");
            },
        });
    });
}

function viewDocument(filePath) {
    window.open('/storage/' + filePath, '_blank');
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

function getFileIcon(filePath) {
    const extension = filePath.split('.').pop().toLowerCase();
    switch (extension) {
        case 'pdf': return 'fas fa-file-pdf';
        case 'jpg': case 'jpeg': case 'png': return 'fas fa-file-image';
        default: return 'fas fa-file';
    }
}

function loadTuitionFeeByGradeLevel(gradeLevel) {
    if (!gradeLevel) {
        $("#display_tuition_fee").text("₱0.00");
        $("#tuition_fee_amount").val(0);
        return;
    }

    $.ajax({
        type: "GET",
        url: `${feesApiURL}/options-all`,
        data: { grade_level: gradeLevel },
        success: function(res) {
            const amount = res[0]?.fee ?? 0; // <-- fix here
            $("#display_tuition_fee").text("₱" + numberToMoney(amount));
            $("#tuition_fee_amount").val(amount);
            $("#review_tuition_fee").text("₱" + numberToMoney(amount));
        },
        error: function() {
            $("#display_tuition_fee").text("₱0.00");
            $("#tuition_fee_amount").val(0);
        }
    });
}

// Function to update the review step
function updateReviewStep() {
    // Student Details
    const studentSelect = document.getElementById('selectStudent');
    const gradeLevelSelect = document.getElementById('selectGradeLevel');
    const schoolYearSelect = document.getElementById('selectSchoolYear');
    const tuitionFee = document.getElementById('tuition_fee_amount').value;
    const isNew = document.getElementById('selectNewEnrollee').value;
    const kinderCompletion = document.getElementById('kinder_completion').checked;

    // Fill review fields
    document.getElementById('review_student').textContent = studentSelect.options[studentSelect.selectedIndex].text || '-';
    document.getElementById('review_grade_level').textContent = gradeLevelSelect.options[gradeLevelSelect.selectedIndex].text || '-';
    document.getElementById('review_school_year').textContent = schoolYearSelect.options[schoolYearSelect.selectedIndex].text || '-';
    document.getElementById('review_tuition_fee').textContent = `₱${Number(tuitionFee).toLocaleString('en-PH', { minimumFractionDigits: 2 })}`;
    document.getElementById('review_is_new').textContent = isNew == "1" ? "Yes" : "No";

    // Documents
    const birthCertificate = document.getElementById('birth_certificate').files[0];
    const goodMoral = document.getElementById('good_moral').files[0];
    const reportCard = document.getElementById('report_card').files[0];
    //const otherDocuments = document.getElementById('other_documents').files;

    document.getElementById('review_birth_certificate').textContent = birthCertificate ? birthCertificate.name : '-';
    document.getElementById('review_good_moral').textContent = goodMoral ? goodMoral.name : '-';
    document.getElementById('review_report_card').textContent = reportCard ? reportCard.name : '-';

    /* if (otherDocuments.length > 0) {
        let names = [];
        for (let i = 0; i < otherDocuments.length; i++) {
            names.push(otherDocuments[i].name);
        }
        document.getElementById('review_other_documents').textContent = names.join(', ');
    } else {
        document.getElementById('review_other_documents').textContent = '-';
    } */
}


$(document).ready(function (e) {
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    populateMainTable(true, false);
    initFileInputs();

    $('#stepper-enrollment').on('show.bs.stepper', function (event) {
        if (event.detail.indexStep === 2) { 
            toggleDocumentUploadStep();
        }
    });

    $("#modal-new").on("hidden.bs.modal", function () { resetForm(); });

    $("#selectNewEnrollee").change(function (e) {
        var selectedValue = $(this).val();
        if (selectedValue == 0) {
            $("#new-enrollee").empty();
        } else {
            let output = `<div class="form-group col-md-4">\n`;
            output += `    <label for="selectPreviousSchool">Previous School <span class="text-danger">*</span></label>\n`;
            output += `    <input type="text" class="form-control required" name="previous_school" id="selectPreviousSchool">\n`;
            output += `</div>`;
            output += `<div class="form-group col-md-4">\n`;
            output += `    <label for="selectAdmittedTo">Admitted To <span class="text-danger">*</span></label>\n`;
            output += `    <input type="text" class="form-control required" name="admitted_to" id="selectAdmittedTo">\n`;
            output += `</div>`;
            $("#new-enrollee").append(output);
        }
    });

    $("#selectStudent").change(function (e) {
        if (!getFees) return;
        if (!$("#id").val() && $(this).val()) {
            getLatestEnrollment($(this).val());
        }
    });

    $("#selectGradeLevel").change(function () {
        loadTuitionFeeByGradeLevel($(this).val());

        if ($(this).val() === '1') {
            $("#kinder_completion_container").show();
        } else {
            $("#kinder_completion_container").hide();
        }
    });

    /* $("#selectMOP").change(function (e) {
        loadInstallmentInputs($(this).val());
    }); */

    $("#fees").on('input', ".fee-amount-input", function() { validateFeeAmount(this); updateSummaryView(); });
    $("#fees").on('change', ".fee-include-checkbox", updateSummaryView);
    $("#tuition_fee_amount").on('input', function() { validateFeeAmount(this); updateSummaryView(); });

    document.querySelector('#step-documents .btn-primary').addEventListener('click', updateReviewStep);

});

// Make functions global
window.findById = findById;
window.populateMainTable = populateMainTable;
window.deleteById = deleteById;
window.updateTableRow = updateTableRow;
window.deleteDocument = deleteDocument;
window.getInputIdFromDocumentType  = getInputIdFromDocumentType ;
window.addDocumentBadge  = addDocumentBadge ;
