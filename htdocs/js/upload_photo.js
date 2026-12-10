"use strict";

// Stessi limiti di upload_photo_handler.php
const MAX_FILE_SIZE = 2 * 1024 * 1024;
const MAX_DES_LEN = 500;
const ALLOWED_EXTENSIONS = ["jpg", "jpeg", "png", "gif"];

const UPLOAD_URL = "/php/handlers/upload_photo_handler.php";
const PLACEHOLDER = "/Assets/placeholder.png";
const BAD_IMG = "/Assets/badimg.png";

let fileInput = null;
let path = null;
let preview = null;
let submit = null;
let removeBtn = null;
let privilege_level = null;
let img_description = null;
let serverMsg = null;
let imageDetails = null;

// Tiene il file corrente valido da inviare
let currentFile = null;

// true mentre la richiesta di upload è in corso
let sending = false;

// Token anti-CSRF: il primo viene da upload_photo.php (#token), poi l'handler
// ne restituisce uno nuovo a ogni risposta (anche di errore) e lo sostituiamo.
let csrfToken = null;


// Riporta la pagina allo stato iniziale (nessuna immagine scelta)
function resetSelection() {
    fileInput.value = "";
    currentFile = null;
    path.style.color = "";
    path.textContent = "No image selected.";
    preview.src = PLACEHOLDER;
    submit.disabled = true;
    removeBtn.disabled = true;
    imageDetails.hidden = true;
}

function setFileError(mess) {
    fileInput.value = "";              // svuota l'input
    currentFile = null;
    path.style.color = "red";
    path.textContent = mess;
    preview.src = BAD_IMG;
    submit.disabled = true;
    removeBtn.disabled = false;        // permette di tornare al placeholder
    imageDetails.hidden = true;
}

function setServerMessage(text, color) {
    serverMsg.style.color = color;
    serverMsg.textContent = text;
}

// Controlla che i byte del file siano davvero un'immagine che il browser riesce a decodificare
// (un file di testo rinominato in .png viene scartato qui).
function decodeImage(dataUrl) {
    return new Promise((resolve, reject) => {
        const img = new Image();
        img.onload = () => resolve();
        img.onerror = () => reject();
        img.src = dataUrl;
    });
}

function readFile(file) {
    return new Promise((resolve, reject) => {
        const fr = new FileReader();
        fr.onload = () => resolve(fr.result);
        fr.onerror = () => reject();
        fr.readAsDataURL(file);
    });
}

async function checkFile() {
    if (sending) return;

    const file = fileInput.files[0];

    // reset stato
    path.style.color = "";
    serverMsg.textContent = "";
    submit.disabled = true;
    currentFile = null;
    imageDetails.hidden = true;

    // nessun file (es. l'utente ha annullato la scelta)
    if (!file) {
        resetSelection();
        return;
    }

    removeBtn.disabled = false;

    // controllo estensione (stessa lista di upload_photo_handler.php)
    const ext = file.name.includes(".") ? file.name.split(".").pop().toLowerCase() : "";
    if (!ALLOWED_EXTENSIONS.includes(ext)) {
        setFileError("Only JPG, PNG and GIF are allowed.");
        return;
    }

    // controllo dimensione
    if (file.size === 0) {
        setFileError("The file is empty.");
        return;
    }
    if (file.size > MAX_FILE_SIZE) {
        setFileError("File must be under 2MB.");
        return;
    }

    path.textContent = "Loading preview...";

    let dataUrl;
    try {
        dataUrl = await readFile(file);
        await decodeImage(dataUrl);
    } catch {
        // l'utente potrebbe aver già scelto un altro file: l'errore riguarda solo questo
        if (fileInput.files[0] === file)
            setFileError("The file is not a valid image.");
        return;
    }

    // se nel frattempo l'utente ha scelto un altro file (o ha rimosso questo), ignoro il risultato
    if (fileInput.files[0] !== file)
        return;

    preview.src = dataUrl;
    path.textContent = file.name;
    currentFile = file;          // file pronto per l'invio
    submit.disabled = false;     // abilita il bottone invia
    imageDetails.hidden = false; // mostra privilegio e descrizione
}

// Blocca / sblocca i controlli durante l'invio
function setSending(value) {
    sending = value;
    fileInput.disabled = value;              // disabilita anche la label "Choose image"
    removeBtn.disabled = value || !currentFile;
    submit.disabled = value || !currentFile;
    privilege_level.disabled = value;
    img_description.disabled = value;
}

async function sendFile() {
    if (!currentFile || sending) return;

    const description = img_description.value;

    // [...stringa].length conta i caratteri come mb_strlen del server (anche le emoji)
    if ([...description].length > MAX_DES_LEN) {
        setServerMessage(`Description is too long (max ${MAX_DES_LEN} characters).`, "red");
        return;
    }

    const formData = new FormData();
    formData.append("photo", currentFile);
    formData.append("privilege", privilege_level.value);
    formData.append("anti_csrf_token", csrfToken);

    if (description !== "")
        formData.append("description", description);

    setSending(true);
    setServerMessage("Sending...", "black");

    try {
        const response = await fetch(UPLOAD_URL, {
            method: "POST",
            body: formData
        });

        const { outcome, token } = await readResponse(response);

        // anche per le risposte di errore: il server ha già cambiato token
        if (token) csrfToken = token;

        if (!response.ok) {
            setServerMessage("Error" + (outcome ? ": " + outcome : ` (HTTP ${response.status})`), "red");
        } else {
            // upload riuscito: si riparte da zero, così la stessa foto non viene inviata due volte
            sending = false;
            resetSelection();
            img_description.value = "";
            privilege_level.value = "NORMAL";
            setServerMessage(outcome || "Photo uploaded correctly!", "green");
        }

    } catch (err) {
        setServerMessage("Network error", "red");
    }

    setSending(false);
}

// L'handler risponde in JSON { outcome: "...", token?: "..." }.
// Alcune risposte non sono JSON (es. 403 "Not authenticated." se la sessione è scaduta):
// in quel caso il testo diventa il messaggio e non c'è un token nuovo.
async function readResponse(response) {
    const text = await response.text();
    try {
        const data = JSON.parse(text);
        return {
            outcome: typeof data.outcome === "string" ? data.outcome : "",
            token: typeof data.token === "string" ? data.token : null
        };
    } catch {
        return { outcome: text, token: null };
    }
}

function removeImage() {
    if (sending) return;
    resetSelection();
    serverMsg.textContent = "";
}


function initialize() {

    fileInput = document.getElementById("fileInput");
    path = document.getElementById("path");
    preview = document.getElementById("preview");
    submit = document.getElementById("send_file");
    removeBtn = document.getElementById("remove_image");
    serverMsg = document.getElementById("server-message");
    imageDetails = document.getElementById("image-details");

    img_description = document.getElementById("img-description");
    privilege_level = document.getElementById("privilege-level");

    csrfToken = document.getElementById("token").value;

    fileInput.addEventListener("change", checkFile);
    submit.addEventListener("click", sendFile);
    removeBtn.addEventListener("click", removeImage);
}

document.addEventListener("DOMContentLoaded", initialize);
