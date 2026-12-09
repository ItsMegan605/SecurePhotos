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

let current_mode = LOGIN_MODE;

const PASSWORD_PATTERN = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&.#_-])[A-Za-z\d@$!%*?&.#_-]{8,32}$/;


function checkPasswordPattern() {
    if (!PASSWORD_PATTERN.test(password.value))
        password.setCustomValidity("Password is not valid.");
    else 
        password.setCustomValidity("");
}


function checkPasswordsAreEqual(){
    if(password.value.localeCompare(retry_password.value)){
        retry_password.setCustomValidity("Passwords do not match.");
    }else
        retry_password.setCustomValidity("");
}

function checkAllValidities(elements){
    let valid = true;

    for(let elem of elements){
        valid = valid && elem.checkValidity();
    }

    return valid;
}


function checkInputs(){

    checkPasswordPattern();
    checkPasswordsAreEqual();

    const submitBtn = document.getElementById("submit");

    const elements = (current_mode === LOGIN_MODE) ? [email, password] : [username, email, password, retry_password];
    
    submitBtn.disabled = !checkAllValidities(elements);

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

function changeMode(){

    const next_mode = (current_mode + 1) % 2;   // 0 -> 1, 1 -> 0

    const auth_banner = document.getElementById("auth-banner");
    auth_banner.textContent=  button_values[next_mode] + " to our service";

    const hint = document.getElementById("auth-hint");
    hint.textContent = hints[next_mode];
    
    const changeBtn = document.getElementById("change-button");
    changeBtn.textContent = button_values[current_mode] + " now";

    const submitBtn = document.getElementById("submit");
    submitBtn.value = button_values[next_mode];
    submitBtn.textContent = button_values[next_mode];
    submitBtn.disabled = true;

    const username_label = document.getElementById("label-username");
    const retry_label = document.getElementById("label-retry");

    const elements = [username_label, username, retry_label, retry_password];
    
    if(next_mode === LOGIN_MODE){
        elements.forEach(elem => hide_elem(elem));
    }else{
        elements.forEach(elem => show_elem(elem));
    }

    username.value="";
    password.value="";

    const error_mess = document.getElementById("error-mess");
    const last_mode = document.getElementById("last_mode");

    if(error_mess && last_mode.textContent != "Register"){
        const div = document.getElementById("page-background");
        div.removeChild(error_mess);
    }
    last_mode.textContent = "";


    current_mode = next_mode;
}



function initialize(){


    form = document.getElementById("auth_form")

    username = document.getElementById("username");
    email = document.getElementById("email");
    password = document.getElementById("password");
    retry_password = document.getElementById("retry_password");


    let changeBtn = document.getElementById("change-button");
    changeBtn.addEventListener("click", changeMode);
    
    username.addEventListener("input", checkInputs);
    email.addEventListener("input", checkInputs);
    password.addEventListener("input", checkInputs);
    retry_password.addEventListener("input", checkInputs);

    const submitBtn = document.getElementById("submit");
    submitBtn.disabled = true;

    checkInputs(); 


    let last_mode = document.getElementById("last_mode");
    if(last_mode.textContent === "Register")
        changeMode();
}


document.addEventListener("DOMContentLoaded", initialize);

/*
// true  -> la password NON contiene frammenti dello username/email (ok)
// false -> trovata una sottostringa di >=3 caratteri in comune (debole)
function passwordHasNoIdentifierFragment(passwordValue, usernameValue, emailValue) {
    const MIN_LEN = 3;

    const password = passwordValue.toLowerCase();

    // sorgenti da controllare: username + parte locale dell'email (prima della @)
    const sources = [];
    if (usernameValue) sources.push(usernameValue.toLowerCase());
    if (emailValue) {
        const localPart = emailValue.split("@")[0];
        if (localPart) sources.push(localPart.toLowerCase());
    }

    for (const source of sources) {
        // finestra scorrevole di lunghezza MIN_LEN
        for (let i = 0; i + MIN_LEN <= source.length; i++) {
            const fragment = source.substring(i, i + MIN_LEN);
            if (password.includes(fragment)) {
                return false; // trovato un frammento in comune
            }
        }
    }

    return true; // nessun frammento in comune
}*/
