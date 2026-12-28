"use strict";

// Controlli lato client per il form di cambio / recupero password.
// Il bottone resta disabilitato finché tutti i campi non sono validi:
// così il token di recupero non va perso per un errore di battitura.
// Il server ricontrolla comunque tutto: questi controlli servono solo all'utente.

// stesse regole di validity_checks.php e di index.js
const PASSWORD_PATTERN = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&.#_-])[A-Za-z\d@$!%*?&.#_-]{8,32}$/;
const PASSWORD_HINT = "8-32 characters, with at least one lowercase letter, one uppercase letter, one digit and one symbol among @$!%*?&.#_-";

// lunghezza minima della sottostringa di username/email vietata nella password
const MIN_FRAGMENT = 4;

let form = null;              // username ed email dell'account sono nei suoi attributi data-*
let old_password = null;      // null se l'utente arriva dal link della mail (campo assente)
let new_password = null;
let retry_password = null;
let submit = null;
let requirements = null;      // elenco puntato dei requisiti dei campi


// true se la password contiene almeno MIN_FRAGMENT caratteri consecutivi di identifier.
// Il confronto non distingue maiuscole/minuscole.
function containsFragment(password_value, identifier){
    const pwd = password_value.toLowerCase();
    const id = identifier.toLowerCase();

    for(let i = 0; i + MIN_FRAGMENT <= id.length; i++){
        if(pwd.includes(id.substring(i, i + MIN_FRAGMENT)))
            return true;
    }
    return false;
}

// Dell'email si considera solo la parte prima della @
function passwordContainsIdentifier(password_value){
    return containsFragment(password_value, form.dataset.username)
        || containsFragment(password_value, form.dataset.email.split("@")[0]);
}

function checkOldPassword(){
    if(!PASSWORD_PATTERN.test(old_password.value))
        old_password.setCustomValidity("Password is not valid: " + PASSWORD_HINT);
    else
        old_password.setCustomValidity("");
}

function checkNewPassword(){
    if(!PASSWORD_PATTERN.test(new_password.value))
        new_password.setCustomValidity("Password is not valid: " + PASSWORD_HINT);
    else if(old_password !== null && new_password.value === old_password.value)
        new_password.setCustomValidity("The new password must be different from the old one.");
    else if(passwordContainsIdentifier(new_password.value))
        new_password.setCustomValidity("Password must not contain parts of the username or email");
    else
        new_password.setCustomValidity("");
}

function checkPasswordsAreEqual(){
    if(new_password.value !== retry_password.value)
        retry_password.setCustomValidity("Passwords do not match.");
    else
        retry_password.setCustomValidity("");
}

function checkAllValidities(elements){
    let valid = true;

    for(let elem of elements){
        valid = valid && elem.checkValidity();
    }

    return valid;
}

function getRequirements(field){
    switch(field){
        case old_password:
            return ["Old Password: " + PASSWORD_HINT];
        case new_password: {
            const list = [
                "New Password: " + PASSWORD_HINT,
                "New Password: no parts of the username or email"
            ];
            if(old_password !== null)
                list.push("New Password: different from the old one");
            return list;
        }
        case retry_password:
            return ["Repeat Password: must match the new password"];
        default:
            return [];
    }
}

// Elenca sotto il form i requisiti di ogni campo: restano visibili finché il campo non è valido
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

    let elements = [new_password, retry_password];

    if(old_password !== null){
        checkOldPassword();
        elements = [old_password, new_password, retry_password];
    }

    checkNewPassword();
    checkPasswordsAreEqual();

    submit.disabled = !checkAllValidities(elements);
    showRequirements(elements);
}


function initialize(){

    form = document.getElementById("auth_form");

    old_password = document.getElementById("old_password");     // può non esserci
    new_password = document.getElementById("new_password");
    retry_password = document.getElementById("retry_password");
    submit = document.getElementById("submit");

    // elenco dei requisiti ancora da soddisfare, subito dopo il form
    requirements = document.createElement("ul");
    requirements.id = "requirements";
    form.after(requirements);

    if(old_password !== null)
        old_password.addEventListener("input", checkInputs);
    new_password.addEventListener("input", checkInputs);
    retry_password.addEventListener("input", checkInputs);

    submit.disabled = true;
    checkInputs();
}


document.addEventListener("DOMContentLoaded", initialize);
