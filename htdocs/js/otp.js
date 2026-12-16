"use strict";

let otp = null;
let submit = null;

function checkOTPValidity(){
    submit.disabled = !otp.checkValidity();
}

function initialize(){
    otp = document.getElementById("OTP_token");
    submit = document.getElementById("submit");

    otp.addEventListener("input", checkOTPValidity);
}

document.addEventListener("DOMContentLoaded", initialize);