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

    const elements = (current_mode === LOGIN_MODE) ? [username, password] : [username, email, password, retry_password];
    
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

    const hint = document.getElementById("auth-hint");
    hint.textContent = hints[next_mode];
    
    const changeBtn = document.getElementById("change-button");
    changeBtn.textContent = button_values[current_mode] + " now";

    const submitBtn = document.getElementById("submit");
    submitBtn.value = button_values[next_mode];
    submitBtn.textContent = button_values[next_mode];
    submitBtn.disabled = true;

    const email_label = document.getElementById("label-email");
    const retry_label = document.getElementById("label-retry");

    const elements = [email_label, email, retry_label, retry_password];
    
    if(next_mode == LOGIN_MODE){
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


/*
let userField;
let mailField;
let bar;
let label;
let hintsEl;
let submitBtn;
*/

function initialize(){

    /* 
    userField = document.getElementById("username");
    mailField = document.getElementById("email");
    bar       = document.getElementById("strengthBar");
    label     = document.getElementById("strengthLabel");
    hintsEl   = document.getElementById("hints");
    submitBtn = document.getElementById("submit");
    */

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
    /*
    password.addEventListener("input", merda);
    userField.addEventListener("input", merda);
    mailField.addEventListener("input", merda);
    */

    let last_mode = document.getElementById("last_mode");
    if(last_mode.textContent == "Register")
        changeMode();
}


document.addEventListener("DOMContentLoaded", initialize);


/* PARTE SCHIFOSA SLIDER 

const { zxcvbn, zxcvbnOptions } = zxcvbnts.core;
/*const common = zxcvbntsLanguageCommon;
const english = zxcvbntsLanguageEn;

const common  = zxcvbnts['language-common'];
const english = zxcvbnts['language-en'];


zxcvbnOptions.setOptions({
    dictionary: {
        ...common.dictionary,
        ...english.dictionary,
    },
    graphs: common.adjacencyGraphs,
    translations: english.translations, 
});

// 2) VALUTAZIONE IN TEMPO REALE


const MIN_SCORE = 3; // soglia minima richiesta per registrarsi

function merda() {
    //const password = password.value;

    const pwd = password.value;

    if (pwd === "") {
        bar.value = 0;
        label.textContent = "";
        hintsEl.innerHTML = "";
        submitBtn.disabled = true;
        return;
    }

    // userInputs: la password non deve assomigliare a questi valori
    const userInputs = [userField.value, mailField.value].filter(Boolean);

    const result = zxcvbn(pwd, userInputs);

    // score 0..4
    bar.value = result.score;
    const labels = ["Very weak", "Weak", "Discrete", "Good", "Strong"];
    label.textContent = labels[result.score];

    //TODO: togleire, hint sui difetti
    hintsEl.innerHTML = "";
    if (result.feedback.warning) {
        const li = document.createElement("li");
        li.innerHTML = "<b>" + result.feedback.warning + "</b>";
        hintsEl.appendChild(li);
    }
    result.feedback.suggestions.forEach(s => {
        const li = document.createElement("li");
        li.textContent = s;
        hintsEl.appendChild(li);
    });

    // abilita il submit solo sopra la soglia
    submitBtn.disabled = result.score < MIN_SCORE;
}
*/


