"use strict";

/*
 * recover_account.js
 *
 * Controlli lato client per il form di cambio / recupero password:
 * - la nuova password (e la vecchia, se presente) deve rispettare lo stesso pattern del server
 * - "Repeat Password" deve essere uguale alla nuova password
 * - la nuova password deve essere diversa dalla vecchia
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

let otp = null;             // null se l'utente arriva dal link della mail (campo assente)
let oldPassword = null;     // null se l'utente arriva dal link della mail (campo assente)
let newPassword = null;
let retryPassword = null;
let submitBtn = null;
let message = null;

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

// Mostra sotto il form il primo errore trovato (solo per i campi già toccati)
function showMessage(fields) {
    const invalid = fields.find((field) => field.value !== "" && !field.validity.valid);
    message.textContent = invalid ? invalid.validationMessage : "";
}

function checkInputs() {
    if (otp) checkOTPPattern();
    if (oldPassword) checkPasswordPattern(oldPassword);
    checkPasswordPattern(newPassword);
    checkNewDiffersFromOld();
    checkPasswordsAreEqual();

    const fields = [otp, oldPassword, newPassword, retryPassword].filter((field) => field !== null);

    submitBtn.disabled = !fields.every((field) => field.checkValidity());
    showMessage(fields);
}

function initialize() {
    otp = document.getElementById("OTP_token");               // può non esserci
    oldPassword = document.getElementById("old_password");   // può non esserci
    newPassword = document.getElementById("new_password");
    retryPassword = document.getElementById("retry_password");
    submitBtn = document.getElementById("submit");

    // paragrafo per i messaggi di errore lato client, subito dopo il form
    message = document.createElement("p");
    message.id = "client-error";
    message.style.color = "red";
    message.style.textAlign = "center";
    document.getElementById("auth_form").after(message);

    if (otp) otp.addEventListener("input", checkInputs);
    if (oldPassword) oldPassword.addEventListener("input", checkInputs);
    newPassword.addEventListener("input", checkInputs);
    retryPassword.addEventListener("input", checkInputs);

    submitBtn.disabled = true;
    checkInputs();
}

document.addEventListener("DOMContentLoaded", initialize);
