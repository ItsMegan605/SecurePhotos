"use strict";

// stessi limiti di upload_photo_handler.php
const MAX_FILE_SIZE = 2 * 1024 * 1024;
const MAX_DES_LEN = 500;
const ALLOWED_EXTENSIONS = ["jpg", "jpeg", "jfif", "png", "gif", "bmp", "webp", "ico"];

const UPLOAD_URL = "/php/handlers/upload_photo_handler.php";
const PLACEHOLDER = "/assets/placeholder.png";
const BAD_IMG = "/assets/badimg.png";

let file_input = null;
let path = null;
let preview = null;
let submit = null;
let remove_button = null;
let privilege_level = null;
let img_description = null;
let server_message = null;
let image_details = null;

let current_file = null;     // file valido pronto da inviare

// Token anti-CSRF: il primo viene da upload_photo.php (#token), poi ogni risposta
// del server (anche di errore) ne contiene uno nuovo che sostituisce il vecchio.
let csrf_token = null;

// true mentre l'upload è in corso: finché non finisce non ne parte un altro
let request_in_progress = false;


function setServerMessage(text, color){
    server_message.style.color = color;
    server_message.textContent = text;
}

// Riporta la pagina allo stato iniziale (nessuna immagine scelta)
function resetSelection(){
    file_input.value = "";
    current_file = null;
    path.style.color = "";
    path.textContent = "No image selected.";
    preview.src = PLACEHOLDER;
    submit.disabled = true;
    remove_button.disabled = true;
    image_details.hidden = true;
}

function setFileError(message){
    file_input.value = "";
    current_file = null;
    path.style.color = "red";
    path.textContent = message;
    preview.src = BAD_IMG;
    submit.disabled = true;
    remove_button.disabled = false;      // permette di tornare al placeholder
    image_details.hidden = true;
}

// Restituisce l'estensione del file in minuscolo ("" se non c'è)
function getExtension(file_name){
    if(!file_name.includes("."))
        return "";
    return file_name.split(".").pop().toLowerCase();
}

function checkFile(){
    if(request_in_progress)
        return;

    const file = file_input.files[0];

    path.style.color = "";
    server_message.textContent = "";
    submit.disabled = true;
    current_file = null;
    image_details.hidden = true;

    // nessun file (es. l'utente ha annullato la scelta)
    if(!file){
        resetSelection();
        return;
    }

    remove_button.disabled = false;

    if(!ALLOWED_EXTENSIONS.includes(getExtension(file.name))){
        setFileError("Only JPG, JPEG, JFIF, PNG, GIF, BMP, WEBP and ICO are allowed.");
        return;
    }

    if(file.size === 0){
        setFileError("The file is empty.");
        return;
    }

    if(file.size > MAX_FILE_SIZE){
        setFileError("File must be under 2MB.");
        return;
    }

    path.textContent = "Loading preview...";

    // Legge il file e prova a mostrarlo come immagine: se il browser non riesce
    // a decodificarlo (es. un file di testo rinominato in .png) il file viene scartato.
    const reader = new FileReader();

    reader.onerror = function(){
        if(file_input.files[0] === file)
            setFileError("The file is not a valid image.");
    };

    reader.onload = function(){
        const img = new Image();

        img.onerror = function(){
            if(file_input.files[0] === file)
                setFileError("The file is not a valid image.");
        };

        img.onload = function(){
            // se nel frattempo l'utente ha scelto un altro file (o ha rimosso questo), lo ignoro
            if(file_input.files[0] !== file)
                return;

            preview.src = reader.result;
            path.textContent = file.name;
            current_file = file;
            submit.disabled = false;
            image_details.hidden = false;      // mostra privilegio e descrizione
        };

        img.src = reader.result;
    };

    reader.readAsDataURL(file);
}

// Blocca / sblocca i controlli durante l'invio
function setBusy(value){
    request_in_progress = value;
    file_input.disabled = value;
    privilege_level.disabled = value;
    img_description.disabled = value;
    remove_button.disabled = value || current_file === null;
    submit.disabled = value || current_file === null;
}

async function sendFile(){
    if(request_in_progress || current_file === null)
        return;

    const description = img_description.value;

    // Array.from conta i caratteri come mb_strlen del server (anche le emoji)
    if(Array.from(description).length > MAX_DES_LEN){
        setServerMessage("Description is too long (max " + MAX_DES_LEN + " characters).", "red");
        return;
    }

    const form_data = new FormData();
    form_data.append("photo", current_file);
    form_data.append("privilege", privilege_level.value);
    form_data.append("anti_csrf_token", csrf_token);
    if(description !== "")
        form_data.append("description", description);

    setBusy(true);
    setServerMessage("Sending...", "black");

    try{
        const response = await fetch(UPLOAD_URL, {
            method: "POST",
            body: form_data
        });

        // La risposta di solito è JSON { outcome, token }, ma alcune non lo sono
        // (es. 403 "Not authenticated." se la sessione è scaduta): allora uso il testo così com'è.
        const text = await response.text();
        let outcome = text;

        try{
            const data = JSON.parse(text);

            if(typeof data.outcome === "string")
                outcome = data.outcome;
            else
                outcome = "";

            // anche per le risposte di errore: il server ha già cambiato token
            if(typeof data.token === "string")
                csrf_token = data.token;
        }catch(e){
            // non è JSON: nessun token nuovo
        }

        if(!response.ok){
            if(outcome !== "")
                setServerMessage("Error: " + outcome, "red");
            else
                setServerMessage("Error (HTTP " + response.status + ")", "red");
        }else{
            // upload riuscito: si riparte da zero, così la stessa foto non viene inviata due volte
            resetSelection();
            img_description.value = "";
            privilege_level.value = "NORMAL";

            if(outcome !== "")
                setServerMessage(outcome, "green");
            else
                setServerMessage("Photo uploaded correctly!", "green");
        }
    }catch(e){
        setServerMessage("Network error", "red");
    }

    setBusy(false);
}

function removeImage(){
    if(request_in_progress)
        return;

    resetSelection();
    server_message.textContent = "";
}


function initialize(){

    file_input = document.getElementById("fileInput");
    path = document.getElementById("path");
    preview = document.getElementById("preview");
    submit = document.getElementById("send_file");
    remove_button = document.getElementById("remove_image");
    server_message = document.getElementById("server-message");
    image_details = document.getElementById("image-details");
    img_description = document.getElementById("img-description");
    privilege_level = document.getElementById("privilege-level");

    csrf_token = document.getElementById("token").value;

    file_input.addEventListener("change", checkFile);
    submit.addEventListener("click", sendFile);
    remove_button.addEventListener("click", removeImage);
}


document.addEventListener("DOMContentLoaded", initialize);
