/** Ajax Setup Config */
$.ajaxSetup({
    headers: {
        "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
    },
    xhrFields: { withCredentials: true },
});
/** End of Ajax Setup Config */

var MONTHS = [
    "January",
    "February",
    "March",
    "April",
    "May",
    "June",
    "July",
    "August",
    "September",
    "October",
    "November",
    "December",
];
var MONTHS_SHORT = [
    "Jan",
    "Feb",
    "Mar",
    "Apr",
    "May",
    "June",
    "July",
    "Aug",
    "Sept",
    "Oct",
    "Nov",
    "Dec",
];

var PUNCH_TYPE = ["", "Time In", "Break Start", "Break End", "Time Out"];

var WEEKS_SHORT = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];

var spanRequired = `<span class="text-danger">*</span>`;

var NO_TIME_IN = "--:--";

var local_data = {}; // stored like cache any values

window.selectFltrSchoolYear = $("#selectFltrSchoolYear");

function showToast(icon, title, position = "top-end", timer = 3000) {
    var Toast = Swal.mixin({
        toast: true,
        position: position,
        showConfirmButton: false,
        timer: timer,
    });

    return Toast.fire({
        icon: icon,
        title: title,
    });
}

function formValidation(formData, isTest = false) {
    var isOk = true;
    testValidation = isTest;
    $.each(formData, function (index, field) {
        var input = $('[name="' + field.name + '"]');
        input.removeClass("is-invalid");
        $(input).next(".text-danger").remove();
        if (
            input.hasClass("required") &&
            (field.value === "" ||
                field.value === undefined ||
                field.value === null)
        ) {
            input.addClass("is-invalid");
            isOk = false;
        }
    });

    if (!isOk) {
        showToast("warning", "Insufficient data.");
    }

    if (testValidation) {
        console.log(formData);
        isOk = false;
        showToast(
            "warning",
            "Sorry for the inconvenience. Please reload and try again later!"
        );
    }
    return isOk;
}

function formValidationByID(formID, isTest = false) {
    var isOk = true;
    testValidation = isTest;
    $("#" + formID)
        .find("[name]")
        .map(function () {
            let value = $(this).val();
            let name = $(this).attr("name");
            if ($(this).hasClass("required")) {
                if (value === "" || value === undefined || value === null) {
                    $(this).addClass("is-invalid");
                    isOk = false;
                } else {
                    $(this).removeClass("is-invalid");
                }
            }
            // Additional email validation
            if (name === "email" && value) {
                let emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(value)) {
                    $(this).addClass("is-invalid");
                    isOk = false;
                } else {
                    $(this).removeClass("is-invalid");
                }
            }
        });

    if (!isOk) {
        showToast("warning", "Insufficient data or invalid email format.");
    }

    if (testValidation) {
        console.log(formData);
        isOk = false;
        showToast(
            "warning",
            "Sorry for the inconvenience. Please reload and try again later!"
        );
    }
    return isOk;
}

function trimData(data, ret = "") {
    if (data != null) {
        data = data.toString();
        if (data.toLowerCase().trim() == "null") {
            return ret;
        }
        return fixSpNchar(data.trim()); //implement fixSpNchar
    }

    return ret;
}

/** Start Null convertion, default empty */
function convertNull(text, convert = "") {
    if (text == "NULL") {
        text = convert;
    }

    return text;
}
/** End Null convertion, default empty */

function convertDate(data, ret = " ", format = "long") {
    var date = new Date(data);

    // Check if the date is equal to January 1, 1970
    if (date.getTime() === new Date("1970-01-01").getTime()) {
        return ret;
    }

    var formattedDate;

    if (format === "long") {
        formattedDate = date.toLocaleString("en-US", {
            year: "numeric",
            month: "long",
            day: "numeric",
        });
    } else if (format === "short") {
        var month = (date.getMonth() + 1).toString().padStart(2, "0");
        var day = date.getDate().toString().padStart(2, "0");
        var year = date.getFullYear();
        formattedDate = `${month}/${day}/${year}`;
    } else {
        return "Invalid format";
    }

    return formattedDate;
}

function convertInputDate(data) {
    var formattedDate = "";
    if (data != null) {
        formattedDate = data.split(" ");
        formattedDate = formattedDate[0];
    }

    return formattedDate;
}

// fix character Ñ
function fixSpNchar(str) {
    var fxdStr = "";

    for (var i = 0; i < str.length; i++) {
        if (str.charCodeAt(i) == 0xc3) {
            if (str.charCodeAt(++i) == 0xb1) {
                fxdStr += String.fromCharCode(241);
            } else {
                if (str.charCodeAt(i) == 0x3f) {
                    fxdStr += String.fromCharCode(209);
                }
            }
        } else {
            fxdStr += str[i];
        }
    }
    return fxdStr;
}

function deleteConfirmation(id, deleteFunc) {
    Swal.fire({
        title: "Are you sure?",
        text: "You won't be able to revert this!",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: "Yes, delete it!",
    }).then((result) => {
        if (result.isConfirmed) {
            deleteFunc(id);
        }
    });
}

function createSelectOptions(
    label = "Select option",
    items = {},
    selectObj = null,
    dataKeys = ["id", "name"]
) {
    var options = "";
    if (label != "") {
        options += `<option disabled>` + label + `</option>`;
    }

    for (var i = 0; i < items.length; i++) {
        options +=
            `<option value="` +
            items[i][dataKeys[0]] +
            `">` +
            items[i][dataKeys[1]] +
            `</option>`;
    }

    return selectObj.append(options);
}

function createSelectOptions2(selectId, values, optionData = null) {
    $("#" + selectId + " option:not(:disabled)").remove();
    var options = ``;
    var selected = "";
    if (values.items.length == 1) {
        selected = "selected";
    }

    if (optionData) {
        if (optionData.na) {
            options += `<option value="">~~~~~Not Applicable~~~~~</option>`;
            selected = "";
        }
        if (optionData.showAll) {
            options += `<option value="">Show All</option>`;
            selected = "";
        }
        if (optionData.showSelect) {
            options += `<option value="" selected disabled>Select ${optionData.showSelect}</option>`;
            selected = "";
        }
    }
    $.each(values.items, function (item, value) {
        let opt_val = value._uuid ? value._uuid : value.id;
        let opt_label = value["name"];
        options +=
            `<option value="${opt_val}" ` + selected + `>${opt_label}</option>`;
    });
    $("#" + selectId).append(options);
}

function isValidDate(dateString) {
    // Check if the input string can be successfully parsed into a Date object
    var dateObject = new Date(dateString);
    return !isNaN(dateObject.getTime());
}

function inputErrToField(inputErr, inputFormID = null) {
    // Use the form ID to scope the input field selection, or default to the whole document
    var formSelector = inputFormID ? $("#" + inputFormID) : $(document);

    $.each(inputErr, function (item, value) {
        var inputField = formSelector.find("[name='" + item + "']");
        inputField.addClass("is-invalid");

        // Check if the error message already exists
        if (inputField.next(".text-danger").length === 0) {
            inputField.after(`<span class="text-danger">` + value + `</span>`);
        }
    });
}

function generateNowToNumber() {
    // Get the current timestamp in milliseconds
    var currentTimestamp = new Date().getTime();

    // Convert the timestamp to a number
    return Number(currentTimestamp);
}

function fieldRequired(
    name,
    isRequired = false,
    defaultLabel = "Select from list",
    hidden = false
) {
    if (typeof name === "string") {
        var parentDiv = $("label[for='" + name + "']").parent();
        parentDiv.removeClass("d-none");
        $("[for='" + name + "']").html(defaultLabel);
        if (isRequired) {
            $("[for='" + name + "']").html(defaultLabel + " " + spanRequired);
        } else {
            if (hidden) {
                parentDiv.addClass("d-none");
            }
        }
        return;
    }
    for (var i = 0; i < name.length; i++) {
        var parentDiv = $("label[for='" + name[i] + "']").parent();
        $("[for='" + name[i] + "']").html(defaultLabel[i]);
        parentDiv.removeClass("d-none");
        if (isRequired) {
            $("[for='" + name[i] + "']").html(
                defaultLabel[i] + " " + spanRequired
            );
        } else {
            if (hidden) {
                parentDiv.addClass("d-none");
            }
        }
    }
}

function drawPieChart(elementId, labels, data) {
    var existingChart = Chart.getChart(elementId);
    if (existingChart) {
        existingChart.destroy();
    }
    var data = {
        labels: labels,
        datasets: [
            {
                data: data,
                backgroundColor: [
                    "rgba(255, 99, 132, 0.7)",
                    "rgba(54, 162, 235, 0.7)",
                    "rgba(255, 206, 86, 0.7)",
                    "rgba(75, 192, 192, 0.7)",
                    "rgba(153, 102, 255, 0.7)",
                ],
            },
        ],
    };
    var options = {
        responsive: true,
        maintainAspectRatio: false,
    };

    ctx = document.getElementById(elementId).getContext("2d");
    myPieChart = new Chart(ctx, {
        type: "pie",
        data: data,
        options: options,
    });
}

function drawBarChart(elementId, label, data) {
    var existingChart = Chart.getChart(elementId);
    if (existingChart) {
        existingChart.destroy();
    }
    var data = {
        labels: MONTHS_SHORT,
        datasets: [
            {
                label: label,
                data: data,
                backgroundColor: "rgba(54, 162, 235, 0.7)",
                borderColor: "rgba(54, 162, 235, 1)",
                borderWidth: 1,
            },
        ],
    };

    // Options for the bar chart
    var options = {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1000000, // Set the step size for the Y-axis
                    maxTicksLimit: 10,
                },
            },
        },
        onClick: function (event, elements) {
            if (elements.length > 0) {
                // Get the label of the clicked point
                var clickedLabel = myBarChart.data.labels[elements[0].index];
                // Get the corresponding data value
                var clickedData =
                    myBarChart.data.datasets[elements[0].datasetIndex].data[
                        elements[0].index
                    ];
                // Display modal with clicked label and data
                console.log(clickedLabel, clickedData);
            }
        },
    };

    // Create the bar chart
    var ctx = document.getElementById(elementId).getContext("2d");
    myBarChart = new Chart(ctx, {
        type: "bar",
        data: data,
        options: options,
    });
}

function drawLineChart(elementId, label, data) {
    var existingChart = Chart.getChart(elementId);
    if (existingChart) {
        existingChart.destroy();
    }
    var $weeklyChart = $("#" + elementId);
    var mode = "index";
    var intersect = true;
    var ticksStyle = {
        fontColor: "#495057",
        fontStyle: "bold",
    };
    var current = data.current;
    var previous = data.previous;
    var labels = data.labels ? data.labels : WEEKS_SHORT;
    weeklyChart = new Chart($weeklyChart, {
        data: {
            labels: labels,
            datasets: [
                {
                    type: "line",
                    data: current,
                    label: label.current,
                    backgroundColor: "transparent",
                    borderColor: "#007bff",
                    pointBorderColor: "#007bff",
                    pointBackgroundColor: "#007bff",
                    fill: false,
                    // pointHoverBackgroundColor: '#007bff',
                    // pointHoverBorderColor    : '#007bff'
                },
                {
                    type: "line",
                    data: previous,
                    label: label.previous,
                    backgroundColor: "tansparent",
                    borderColor: "#ced4da",
                    pointBorderColor: "#ced4da",
                    pointBackgroundColor: "#ced4da",
                    fill: false,
                    // pointHoverBackgroundColor: '#ced4da',
                    // pointHoverBorderColor    : '#ced4da'
                },
            ],
        },
        options: {
            maintainAspectRatio: false,
            tooltips: {
                mode: mode,
                intersect: intersect,
                callbacks: {
                    label: function (tooltipItem, data) {
                        const datasetLabel =
                            data.datasets[tooltipItem.datasetIndex].label || "";
                        const value = numberToMoney(tooltipItem.yLabel); // Format to 2 decimal places
                        return datasetLabel + ": " + numberToMoney(value); // Replace decimal point with a comma
                    },
                },
            },
            hover: {
                mode: mode,
                intersect: intersect,
            },
            legend: {
                display: true,
            },
            scales: {
                // y: [
                //     {
                //         // display: false,
                //         gridLines: {
                //             display: true,
                //             lineWidth: "4px",
                //             color: "rgba(0, 0, 0, .2)",
                //             zeroLineColor: "transparent",
                //         },
                //         ticks: $.extend(
                //             {
                //                 beginAtZero: true,
                //                 suggestedMax: 200,
                //             },
                //             ticksStyle
                //         ),
                //     },
                // ],
                // xAxes: [
                //     {
                //         display: true,
                //         gridLines: {
                //             display: false,
                //         },
                //         ticks: ticksStyle,
                //     },
                // ],
            },
        },
    });
}

function activate(is_active, id, model) {
    var btnActive = `<button class="btn btn-success" onclick="activate(0, '${id}', '${model}')">Active</button>`;
    var btnInactive = `<button class="btn btn-warning" onclick="activate(1, '${id}', '${model}')">Inactive</button>`;
    $.ajax({
        type: "POST",
        url: "/api/activate",
        data: {
            id: id,
            is_active: is_active,
            model: model,
        },
        dataType: "json",
        success: function (response) {
            var newValue = is_active ? btnActive : btnInactive;
            tblMainDT.rows().every(function () {
                // Determine the index of the second-to-last column
                var totalColumns = tblMainDT.columns().header().length; // Get the total number of columns
                var secondToLastColumnIndex = totalColumns - 2; // Index of the second-to-last column
                var data = this.data();

                if (data[0] == id) {
                    // Update the cell in the second-to-last column of this row
                    tblMainDT
                        .cell({
                            row: this.index(),
                            column: secondToLastColumnIndex,
                        })
                        .data(newValue)
                        .draw();
                    return false; // Break the loop once the row is found and updated
                }
            });
            showToast(response.remarks, response.message);
        },
        error: function (xhr, status, error) {
            console.log(xhr);
            return showToast("error", "Internal Error!");
        },
    });
}

function numberToMoney(number, ret = "") {
    // Validate if the input is a valid number
    if (isNaN(number) || number == null) {
        console.error("Invalid number provided");
        return ret;
    }
    number *= 1;

    // Use toLocaleString to format the number
    return number.toLocaleString(undefined, {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

function readOnly(formId = null, isReadOnly = false) {
    if (formId) {
        $("#" + formId)
            .find("[name]")
            .map(function () {
                let name = $(this).attr("name");
                $(this).attr("disabled", isReadOnly);
            });
        $("#" + formId + ' button[type="submit"]').removeClass("d-none");
        if (isReadOnly) {
            $("#" + formId + ' button[type="submit"]').addClass("d-none");
        }
    }
}

function showMessage(title, message, icon = "info") {
    Swal.fire({
        title: title,
        html: message,
        icon: icon,
        confirmButtonText: "OK",
    });
}

function showLoading($displayMessage = "Loading...") {
    Swal.fire({
        title: $displayMessage,
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        },
    });
}

function hideLoading() {
    Swal.close();
}

function hideModals() {
    $(".modal").modal("hide"); // Hides all open Bootstrap modals
}

function iniRequireFields() {
    // Add * required on fields label
    $(".required").each(function () {
        let id = $(this).attr("id");
        let label = $("[for='" + id + "']");
        if (label.length > 0) {
            label.html(label.text() + ` <span class="text-danger">*</span>`);
        }
    });
}

function createObjKey(data, properties, defaultValue) {
    // !local_data.selected?.employee?.id_token - if statement
    // createObjKey(local_data, keys, {id_token: undefined, text: undefined,});
    let current = data;

    properties.forEach((prop, index) => {
        // Create the property if it doesn't exist
        if (!current[prop]) {
            current[prop] = index === properties.length - 1 ? defaultValue : {};
        }
        // Move to the next level
        current = current[prop];
    });
}

function iniSelect2() {
    //Initialize Select2 Elements
    $(".select2-single").select2({
        theme: "bootstrap4",
        multiple: false,
    });
    $(".select2-multiple").select2({
        theme: "bootstrap4",
        multiple: true,
    });
}

// Format number with commas
function formatNumberWithCommas(value) {
    // Convert the value to a string (if it's a number)
    let number = value.toString();

    // Remove any non-numeric characters (except decimal point)
    number = value.replace(/[^\d.-]/g, "");
    // Add commas
    return number.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
}

// Remove commas for backend submission
function removeCommas(value) {
    return value.replace(/,/g, "");
}

// On form submit, remove commas from all inputs with class 'format-money'
function removeAllCommas() {
    $(".format-money").each(function () {
        $(this).val(removeCommas($(this).val()));
    });
}
function addAllCommas() {
    $(".format-money").each(function () {
        $(this).val(formatNumberWithCommas($(this).val()));
    });
}

function fltrSchoolYear(value) {
    if (!value) {
        return tblMainDT.columns(2).search("").draw();
    }
    tblMainDT.columns(2).search(value, true, false).draw();
}

$(document).ready(function (e) {
    iniRequireFields();
    iniSelect2();

    // FIX: Move modals to body to escape AdminLTE's wrapper stacking context
    // This ensures modals are not clipped by parent overflow/height constraints
    $('.modal').appendTo('body');

 // THIS IS THE CORRECT PLACE FOR THE LOGOUT SCRIPT
    $('#sidebar-logout').on('click', function(e) {
        
        // Stop the link from trying to go to /logout (which is a GET request)
        e.preventDefault(); 
        
        // Find and submit the real (hidden) logout form
        $('#adminlte-logout-form').submit();
    });
    // END OF LOGOUT SCRIPT
    
    // Apply formatting on input change for all inputs with class 'format-money'
    $(".format-money").on("input", function () {
        this.value = formatNumberWithCommas(this.value);
    });

    $("#selectFltrGradeLevel").on("change", function (e) {
        var grade_level = $(this).val();
        if (!grade_level) {
            return tblMainDT.columns(1).search("").draw();
        }
        tblMainDT
            .columns(1)
            .search("^" + grade_level + "$", true, false)
            .draw();
    });

    $("#selectFltrSchoolYear").on("change", function (e) {
        fltrSchoolYear($(this).val());
    });
});

window.showLoading = showLoading;
window.hideLoading = hideLoading;
window.showToast = showToast;
window.trimData  = trimData ;
window.convertDate  = convertDate ;
window.activate  = activate ;
window.readOnly   = readOnly;
window.formValidationByID = formValidationByID ;
window.inputErrToField = inputErrToField ;
window.removeAllCommas = removeAllCommas; 
window.addAllCommas = addAllCommas;
window.numberToMoney = numberToMoney;
window.generateNowToNumber = generateNowToNumber;
window.createSelectOptions2 = createSelectOptions2;
window.deleteConfirmation = deleteConfirmation;
window.fieldRequired = fieldRequired;
window.drawPieChart = drawPieChart;
window.drawBarChart = drawBarChart;
window.drawLineChart = drawLineChart;
window.showMessage = showMessage;
window.formValidation = formValidation;
window.createObjKey = createObjKey;
window.formatNumberWithCommas = formatNumberWithCommas;
window.removeCommas = removeCommas;
window.fltrSchoolYear = fltrSchoolYear;
window.iniSelect2 = iniSelect2;