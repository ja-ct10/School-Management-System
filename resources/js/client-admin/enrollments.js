let tblMain = $("#tblMain");
window.tblMainDT;
window.model;
let modalBtnNew = $("#modal-btn-new");

let mainURL = "/api/client-admin/enrollments";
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
    $.ajax({
        type: "GET",
        url: `${mainURL}/`,
        dataType: "json",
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
    tblMain.find("tbody").empty();
    if (items && items.length > 0) {
        var rows = [];
        $.each(items, function (item, value) {
            if(value.student){
                rows.push(prepareTableRow(value));
                console.log(value);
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
    var btnDel = `<a href="javascript:void(0)" class="btn btn-danger btn-sm btn-flat" title="Remove Record" onclick="deleteConfirmation('${data_id}',deleteById)"><i class="fas fa-trash-alt"></i></a>`;
    var canActivate = "";
    var btnActive = `<button class="btn btn-success btn-sm ${canActivate}" onclick="activate(0, '${data_id}', '${model}')">Active</button>`;
    var btnInactive = `<button class="btn btn-warning btn-sm ${canActivate}" onclick="activate(1, '${data_id}', '${model}')">Inactive</button>`;
    var btnStatus = value.is_active == 1 ? btnActive : btnInactive;
    var btnActions = "N/A";
    switch (4) {
        case 1: btnActions = btnView; break;
        case 2: btnActions = btnView; break;
        case 3: btnActions = `${btnView} ${btnEdit}`; break;
        case 4: btnActions = `${btnView} ${btnEdit} ${btnDel}`; break;
    }
    
    return [
        data_id,                                    // Column 0: UUID (will be hidden)
        trimData(grade_levels[value.grade_level], "N/A"),  // Column 1: Grade Level
        trimData(value.school_year.name, "N/A"),   // Column 2: School Year
        trimData(value.student.user.first_name + " " + value.student.user.last_name, "N/A"), // Column 3: Name
        trimData(value.is_new ? "New" : "Old", "N/A"),     // Column 4: Type
        btnStatus,                                  // Column 5: Status
        btnActions,                                 // Column 6: Action
    ];
}

/*     return [
        data_id,
        trimData(grade_levels[value.grade_level], "N/A"),
        trimData(value.school_year.name, "N/A"),
        trimData(value.student.user.first_name + " " + value.student.user.last_name, "N/A"),
        trimData(value.type ? "New" : "Old", "N/A"),
        btnStatus,
        btnActions,
    ];
} */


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
    readOnly("formNew", isReadOnly);
    showLoading();
    $.ajax({
        type: "GET",
        url: `${mainURL}/${uuid}`,
        data: {
            id: uuid,
        },
        dataType: "json",
        success: function (response) {
            hideLoading();
            showToast(response.remarks, response.message);
            if (response) {
                if (duplicate) {
                    $("#id").val("");
                    $("#selectStudent").val("").trigger("change");
                    getFees = false;
                } else {
                    getFees = true;
                    $("#selectStudent").val([response.student.uuid]).trigger("change");
                }
                $("#selectGradeLevel").val(response.grade_level);
                $("#selectSchoolYear").val(response.school_year?.uuid);
                $("#selectNewEnrollee").val(response.is_new);
                
                let isInstallment = response.enrollment_fees.some(fee => fee.is_installment);
                $("#selectMOP").val(isInstallment ? 1 : 0);

                $("#notes").val(response.notes);
                $("#selectStatus").val(response.is_active);
                populateTuitionFeesSection("", response.enrollment_fees, duplicate);

                // Manually set the downpayment and months from the main enrollment response
                if (isInstallment) {
                    // The fields are created by populateTuitionFeesSection, now we set the actual value
                    if (response.downpayment) {
                        $("#downpayment").val(response.downpayment);
                    }
                    if (response.no_of_months) {
                        $("#no_of_months").val(response.no_of_months);
                    }
                    updateSummaryView(); // Recalculate summary with correct values
                }

                $("#document-list-container").empty();
                if (response.documents && response.documents.length > 0) {
                    let documentListHtml = '<div class="list-group document-list">';
                    response.documents.forEach(doc => {
                        documentListHtml += createDocumentListItem(doc, isReadOnly);
                    });
                    documentListHtml += '</div>';
                    $("#document-list-container").html(documentListHtml);
                }
                
                toggleDocumentUploadStep();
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

function createDocumentListItem(doc, isReadOnly = false) {
    const fileName = doc.file_path.split('/').pop();
    const fileSize = formatFileSize(doc.file_size || 0);
    const fileIcon = getFileIcon(doc.file_path);
    const docTypeName = doc.document_type.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());

    const viewButton = `<a href="/storage/${doc.file_path}" target="_blank" class="btn btn-sm btn-outline-primary" title="View Document"><i class="fas fa-eye"></i></a>`;
    const deleteButton = isReadOnly ? '' : `<button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteDocument(${doc.id})" title="Delete Document"><i class="fas fa-trash"></i></button>`;

    return `
        <div class="list-group-item document-list-item" data-id="${doc.id}">
            <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <i class="${fileIcon} fa-2x document-icon text-primary"></i>
                    <div class="ms-3">
                        <h6 class="mb-0 text-bold">${fileName}</h6>
                        <small class="text-muted">${docTypeName} - ${fileSize}</small>
                    </div>
                </div>
                <div class="btn-group document-actions" role="group">
                    ${viewButton}
                    ${deleteButton}
                </div>
            </div>
        </div>
    `;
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
        url: `${mainURL}/`,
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

    toggleDocumentUploadStep();
});

$("#formNew").submit(function (e) {
    e.preventDefault();

    var formData = $(this).serializeArray();
    const idInput = $(this).find('input[name="id"]');
    const isCreating = !idInput.val();

    if (!formValidationByID("formNew")) return;

    $.ajax({
        type: "POST",
        url: `${mainURL}/`,
        dataType: "json",
        data: formData,

        success: function (response) {
            // Always show server message
            showToast(response.remarks, response.message);

            if (response.remarks === "success") {
                const returnedItem = response.data.item;

                // UPDATE only when editing, not creating
                if (!isCreating) {
                    updateTableRow(idInput.val(), returnedItem);
                }

                // Close modal (avoids duplication)
                $("#modal-new").modal("hide");

                // If CREATE → proceed to document upload
                if (isCreating && returnedItem._uuid) {
                    idInput.val(returnedItem._uuid);

                    toggleDocumentUploadStep();
                    showToast("success", "You can now upload documents.");

                    try {
                        const stepperEl = document.querySelector('#stepper-enrollment');
                        if (stepperEl) {
                            var stepper = new Stepper(stepperEl);
                            stepper.next();
                        }
                    } catch (err) {
                        console.warn("Stepper could not be advanced.", err);
                    }
                }
            }

            // Handle validation warnings
            else if (response.remarks === "warning") {
                const inputErr = response.data.inputErr;
                if (inputErr) inputErrToField(inputErr);
            }
        },

        error: function (xhr, status, error) {
            console.log(xhr);
            showToast("error", "Internal Error!");
        },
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
    const enrollmentId = $("#id").val();
    if (enrollmentId) {
        $("#documents-content").show();
        $("#documents-disabled-message").hide();
    } else {
        $("#documents-content").hide();
        $("#documents-disabled-message").show();
    }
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
        $("#upload_status").html("<i class=\"fas fa-spinner fa-spin\"></i> Uploading...");

        const enrollmentId = $("#id").val();
        let uploadPromises = [];

        for (let i = 0; i < files.length; i++) {
            const file = files[i];
            const formData = new FormData();
            formData.append('document', file);
            formData.append('document_type', documentType);
            formData.append('enrollment_id', enrollmentId);

            const uploadPromise = $.ajax({
                url: `${mainURL}/document/upload`,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
            });
            uploadPromises.push(uploadPromise);
        }

        Promise.all(uploadPromises).then(responses => {
            $("#upload_status").html("<span class=\"text-success\"><i class=\"fas fa-check-circle\"></i> All files uploaded successfully</span>");
            $("#document_file").val('');
            $("#document_type").val('');
            bsCustomFileInput.init();

            responses.forEach(response => {
                if (response.success) addDocumentToList(response.document);
            });
        }).catch(error => {
            console.error('Upload error:', error);
            let errorMessage = "Upload failed. Please try again.";
            if (error.responseJSON && error.responseJSON.message) errorMessage = error.responseJSON.message;
            $("#upload_status").html(`<span class=\"text-danger\"><i class=\"fas fa-times-circle\"></i> ${errorMessage}</span>`);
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
            url: `${mainURL}/document/${id}`,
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

    $("#selectGradeLevel").change(function (e) {
        total_amount = 0;
        initial_payment = 0;
        populateTuitionFeesSection($(this).val());
        if ($(this).val() === '1') {
            $("#kinder_completion_container").show();
        } else {
            $("#kinder_completion_container").hide();
        }
    });

    $("#selectMOP").change(function (e) {
        loadInstallmentInputs($(this).val());
    });

    $("#fees").on('input', ".fee-amount-input", function() { validateFeeAmount(this); updateSummaryView(); });
    $("#fees").on('change', ".fee-include-checkbox", updateSummaryView);
    $("#tuition_fee_amount").on('input', function() { validateFeeAmount(this); updateSummaryView(); });
});

// Make functions global
window.findById = findById;
window.populateMainTable = populateMainTable;
window.deleteById = deleteById;
window.updateTableRow = updateTableRow;
window.deleteDocument = deleteDocument;
