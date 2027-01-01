"use strict";

const REGISTER_MODE = 0;
const LOGIN_MODE = 1;

const hints = ["Already have an account?", "Do not have an account?"];
const button_values = ["Register" ,"Login"];
    
let form = null;
let username = null;
let email = null;
let password = null;
let retry_password = null;
let requirements = null;

let current_mode = LOGIN_MODE;

// PASSWORD_PATTERN and PASSWORD_HINT are defined in password_rules.js

function checkPasswordPattern() {
    if (!PASSWORD_PATTERN.test(password.value))
        password.setCustomValidity("Password is not valid: " + PASSWORD_HINT);
    else if (current_mode === REGISTER_MODE && passwordContainsIdentifier(password.value, username.value, email.value))
        password.setCustomValidity("Password must not contain parts of the username or email");
    else
        password.setCustomValidity("");
}


function checkPasswordsAreEqual(){
    if(password.value !== retry_password.value)
        retry_password.setCustomValidity("Passwords do not match.");
    else
        retry_password.setCustomValidity("");
}

function getRequirements(field){
    switch(field){
        case username:
            return ["Username: 5-18 characters, only letters, digits and underscores"];
        case email:
            return ["Email: a valid address such as name@example.com, at most 40 characters"];
        case password: {
            const list = ["Password: " + PASSWORD_HINT];
            if(current_mode === REGISTER_MODE)
                list.push("Password: no parts of the username or email");
            return list;
        }
        case retry_password:
            return ["Repeat Password: must match the password"];
        default:
            return [];
    }
}

// shows input field requirements below the form. requirements are removed once the field is valid
function showRequirements(elements){
    const items = [];

    for(const field of elements){
        if(field.validity.valid)
            continue;

        for(const text of getRequirements(field)){
            const item = document.createElement("li");
            item.textContent = text;
            items.push(item);
        }
    }

    requirements.replaceChildren(...items);
    requirements.hidden = items.length === 0;
}


function checkInputs(){

    checkPasswordPattern();
    checkPasswordsAreEqual();

    const submitBtn = document.getElementById("submit");

    submitBtn.disabled = !form.checkValidity(); // ignores the form's hidden fields

    const elements = (current_mode === LOGIN_MODE) ? [email, password] : [username, email, password, retry_password];
    showRequirements(elements);

}

function hide_elem(elem){
    elem.value = "";
    elem.hidden = true;
    elem.disabled = true;
    elem.required = false;
}

function show_elem(elem){
    elem.hidden = false;
    elem.disabled = false;
    elem.required = true;
}

// hides or shows the input fields depending on the authentication mode
// if REGISTER_MODE, all fields are shown
// if LOGIN_MODE, only email and password are shown
function changeMode(){

    // REGISTER_MODE = 0, LOGIN_MODE = 1
    const next_mode = (current_mode + 1) % 2;   // 0 -> 1, 1 -> 0

    const auth_banner = document.getElementById("auth-banner");
    const hint = document.getElementById("auth-hint");
    const changeBtn = document.getElementById("change-button");
    const submitBtn = document.getElementById("submit");
    const username_label = document.getElementById("label-username");
    const retry_label = document.getElementById("label-retry");

    const elements = [username_label, username, retry_label, retry_password];   // elements that are shown / hidden are in this array

    // text is changed depending on the mode
    auth_banner.textContent=  button_values[next_mode] + " to our service";
    hint.textContent = hints[next_mode];
    changeBtn.textContent = button_values[current_mode] + " now";
    submitBtn.value = button_values[next_mode];
    submitBtn.textContent = button_values[next_mode];
    
    if(next_mode === LOGIN_MODE)
        elements.forEach(elem => hide_elem(elem));
    else
        elements.forEach(elem => show_elem(elem));

    username.value="";
    password.value="";
    retry_password.value="";

    const error_mess = document.getElementById("error-mess");
    const last_mode = document.getElementById("last_mode");

    if(error_mess && last_mode.textContent != "Register"){ // does not delete the error message if the previous request was registration
        const div = document.getElementById("page-background");
        div.removeChild(error_mess);
    }
    last_mode.textContent = "";


    current_mode = next_mode;
    checkInputs();      // updates the submit button status and input requirements
}



function initialize(){


    form = document.getElementById("auth_form")

    username = document.getElementById("username");
    email = document.getElementById("email");
    password = document.getElementById("password");
    retry_password = document.getElementById("retry_password");


    // input requirmenents, appended after the form
    requirements = document.createElement("ul"); // ma mettere direttamente in html?
    requirements.id = "requirements";
    form.after(requirements);

    let changeBtn = document.getElementById("change-button");
    changeBtn.addEventListener("click", changeMode);
    
    username.addEventListener("input", checkInputs);
    email.addEventListener("input", checkInputs);
    password.addEventListener("input", checkInputs);
    retry_password.addEventListener("input", checkInputs);

    checkInputs();


    let last_mode = document.getElementById("last_mode");
    if(last_mode.textContent === "Register")
        changeMode();
}


document.addEventListener("DOMContentLoaded", initialize);
