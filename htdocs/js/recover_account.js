"use strict";

/*
 * recover_account.js
 *
 * Controlli lato client per il form di cambio / recupero password:
 * - la nuova password (e la vecchia, se presente) deve rispettare lo stesso pattern del server
 * - "Repeat Password" deve essere uguale alla nuova password
 * - la nuova password deve essere diversa dalla vecchia
 * - la nuova password non deve contenere parti dello username o dell'email
 * Il bottone di invio resta disabilitato finché tutti i campi non sono validi,
 * così il form non viene inviato con dati che il server rifiuterebbe
 * (e il token di recupero non va perso per un errore di battitura).
 * Il server ricontrolla comunque tutto: questi controlli servono solo all'utente.
 */

// Stessa regola di validity_checks.php (PASSW_PATTERN) e di index.js
const PASSWORD_PATTERN = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&.#_-])[A-Za-z\d@$!%*?&.#_-]{8,32}$/;

const PASSWORD_HINT = "8-32 characters, with at least one lowercase letter, one uppercase letter, one digit and one symbol among @$!%*?&.#_-";
// Stesso formato di generate_OTP_token() in token_utilities.php: 6 caratteri tra A-Z e 0-9
const OTP_PATTERN = /^[A-Z0-9]{6}$/;

// Stessa regola di validity_checks.php (MIN_FRAGMENT) e di index.js
const MIN_FRAGMENT = 4;

let form = null;            // username ed email dell'account sono nei suoi attributi data-*
let otp = null;             // null se l'utente arriva dal link della mail (campo assente)
let oldPassword = null;     // null se l'utente arriva dal link della mail (campo assente)
let newPassword = null;
let retryPassword = null;
let submitBtn = null;
let requirements = null;    // elenco puntato dei requisiti dei campi

function checkPasswordPattern(field) {
    if (!PASSWORD_PATTERN.test(field.value))
        field.setCustomValidity("Password is not valid: " + PASSWORD_HINT);
    else
        field.setCustomValidity("");
}

function checkOTPPattern() {
    if (!OTP_PATTERN.test(otp.value))
        otp.setCustomValidity("The code must be 6 characters long (uppercase letters and digits).");
    else
        otp.setCustomValidity("");
}

function checkPasswordsAreEqual() {
    if (newPassword.value !== retryPassword.value)
        retryPassword.setCustomValidity("Passwords do not match.");
    else
        retryPassword.setCustomValidity("");
}

function checkNewDiffersFromOld() {
    // solo se la nuova password ha già superato il controllo del pattern
    if (oldPassword && newPassword.validity.valid && newPassword.value === oldPassword.value)
        newPassword.setCustomValidity("The new password must be different from the old one.");
}

// true se la password contiene almeno MIN_FRAGMENT caratteri consecutivi di identifier (senza distinguere maiuscole/minuscole)
function containsFragment(passwordValue, identifier) {
    const pwd = passwordValue.toLowerCase();
    const id = identifier.toLowerCase();

    for (let i = 0; i + MIN_FRAGMENT <= id.length; i++) {
        if (pwd.includes(id.substring(i, i + MIN_FRAGMENT)))
            return true;
    }
    return false;
}

function checkNewHasNoIdentifier() {
    // solo se la nuova password ha già superato i controlli precedenti; dell'email conta solo la parte prima della @
    if (newPassword.validity.valid
        && (containsFragment(newPassword.value, form.dataset.username)
            || containsFragment(newPassword.value, form.dataset.email.split("@")[0])))
        newPassword.setCustomValidity("Password must not contain parts of the username or email");
}

function getRequirements(field) {
    switch (field) {
        case otp:
            return ["Code: 6 characters, only uppercase letters and digits"];
        case oldPassword:
            return ["Old Password: " + PASSWORD_HINT];
        case newPassword: {
            const list = [
                "New Password: " + PASSWORD_HINT,
                "New Password: no parts of the username or email"
            ];
            if (oldPassword)
                list.push("New Password: different from the old one");
            return list;
        }
        case retryPassword:
            return ["Repeat Password: must match the new password"];
        default:
            return [];
    }
}

// Elenca sotto il form i requisiti di ogni campo: restano visibili finché il campo non è valido
function showRequirements(fields){
    const items = [];

    for(const field of fields){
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

function checkInputs() {
    if (otp) checkOTPPattern();
    if (oldPassword) checkPasswordPattern(oldPassword);
    checkPasswordPattern(newPassword);
    checkNewDiffersFromOld();
    checkNewHasNoIdentifier();
    checkPasswordsAreEqual();

    const fields = [otp, oldPassword, newPassword, retryPassword].filter((field) => field !== null);

    submitBtn.disabled = !fields.every((field) => field.checkValidity());
    showRequirements(fields);
}

function initialize() {
    form = document.getElementById("auth_form");
    otp = document.getElementById("OTP_token");               // può non esserci
    oldPassword = document.getElementById("old_password");   // può non esserci
    newPassword = document.getElementById("new_password");
    retryPassword = document.getElementById("retry_password");
    submitBtn = document.getElementById("submit");

    // elenco dei requisiti ancora da soddisfare, subito dopo il form
    requirements = document.createElement("ul");
    requirements.id = "requirements";
    form.after(requirements);

    if (otp) otp.addEventListener("input", checkInputs);
    if (oldPassword) oldPassword.addEventListener("input", checkInputs);
    newPassword.addEventListener("input", checkInputs);
    retryPassword.addEventListener("input", checkInputs);

    submitBtn.disabled = true;
    checkInputs();
}

document.addEventListener("DOMContentLoaded", initialize);
