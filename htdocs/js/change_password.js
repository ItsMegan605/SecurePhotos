"use strict";

// Controlli lato client per il form di cambio / recupero password.
// Il bottone resta disabilitato finché tutti i campi non sono validi:
// così il token di recupero non va perso per un errore di battitura.
// Il server ricontrolla comunque tutto: questi controlli servono solo all'utente.

// PASSWORD_PATTERN, PASSWORD_HINT e passwordContainsIdentifier vengono da password_rules.js

let form = null;              // username ed email dell'account sono nei suoi attributi data-*
let old_password = null;      // null se l'utente arriva dal link della mail (campo assente)
let new_password = null;
let retry_password = null;
let submit = null;
let requirements = null;      // elenco puntato dei requisiti dei campi
let fields = [];              // campi password presenti nel form (old_password solo se loggato)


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
    else if(passwordContainsIdentifier(new_password.value, form.dataset.username, form.dataset.email))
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

    if(old_password !== null)
        checkOldPassword();

    checkNewPassword();
    checkPasswordsAreEqual();

    submit.disabled = !form.checkValidity();
    showRequirements(fields);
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

    fields = [old_password, new_password, retry_password].filter(field => field !== null);
    fields.forEach(field => field.addEventListener("input", checkInputs));

    checkInputs();
}


document.addEventListener("DOMContentLoaded", initialize);
