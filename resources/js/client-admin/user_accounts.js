$("#updatePassword").submit(function (e) {
    e.preventDefault(e);
    var formData = $(this).serializeArray();
    // return console.log(formData);

    //Add select data field as it will not included in formValidation
    // formData.push({ name: "change-pass", value: "true" });

    // return console.log(formData);
    if (formValidation(formData)) {
        $.ajax({
            type: "POST",
            url: "/api/change-password",
            dataType: "json",
            data: formData,
            success: function (response) {
                // return console.log(response);
                if (response.remarks == "success") {
                } else if (response.remarks == "warning") {
                    var inputErr = response.data.inputErr;
                    if (inputErr) {
                        inputErrToField(inputErr);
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

$("#updateProfile").submit(function (e) {
    e.preventDefault(e);
    var formData = $(this).serializeArray();
    // return console.log(formData);

    //Add select data field as it will not included in formValidation
    formData.push({ name: "change-pass", value: "true" });

    // return console.log(formData);
    if (formValidation(formData)) {
        $.ajax({
            type: "POST",
            url: "/api/update-user-account",
            dataType: "json",
            data: formData,
            success: function (response) {
                // return console.log(response);
                if (response.remarks == "success") {
                } else if (response.remarks == "warning") {
                    var inputErr = response.data.inputErr;
                    if (inputErr) {
                        inputErrToField(inputErr);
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

$(document).ready(function (e) {});
