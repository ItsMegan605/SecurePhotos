"use strict";

let form = null;
let password = null;
let retry_password = null;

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

let userField;
let mailField;
let bar;
let label;
let hintsEl;
let submitBtn;


function initialize(){

    userField = document.getElementById("username");
    mailField = document.getElementById("email");
    bar       = document.getElementById("strengthBar");
    label     = document.getElementById("strengthLabel");
    hintsEl   = document.getElementById("hints");
    submitBtn = document.getElementById("submit");

    form = document.getElementById("auth_form")

    password = document.getElementById("password");
    retry_password = document.getElementById("retry_password");

    password.addEventListener("input", checkPasswordPattern);
    password.addEventListener("input", checkPasswordsAreEqual);
    retry_password.addEventListener("input", checkPasswordsAreEqual);

    password.addEventListener("input", merda);
    // rivaluta anche se cambiano username/email (incide sullo score)
    userField.addEventListener("input", merda);
    mailField.addEventListener("input", merda);

}


document.addEventListener("DOMContentLoaded", initialize);


/* PARTE SCHIFOSA SLIDER */

const { zxcvbn, zxcvbnOptions } = zxcvbnts.core;
/*const common = zxcvbntsLanguageCommon;
const english = zxcvbntsLanguageEn;*/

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
    const labels = ["Molto debole", "Debole", "Discreta", "Buona", "Forte"];
    label.textContent = labels[result.score];

    // hint sui difetti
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



