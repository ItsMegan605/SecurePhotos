"use strict";

const PAGE_SIZE = 8;

// oltre questa lunghezza la descrizione nell'anteprima viene accorciata con "…"
const CAPTION_PREVIEW_LEN = 80;

const SEARCH_URL = "/php/handlers/browse_photo_handler.php";
const PHOTO_URL = "/php/handlers/fetch_photo_handler.php";

let status_text = null;
let container = null;
let pagination = null;
let prev_button = null;
let next_button = null;
let page_indicator = null;

let current_page = 1;
let total_pages = 1;

// true mentre una richiesta è in corso: finché non finisce non ne parte un'altra
let request_in_progress = false;


// Crea un elemento con classe e testo e lo aggiunge a parent.
// Il testo viene inserito con textContent: anche se contiene HTML (es. "<script>")
// il browser lo mostra come caratteri e non lo interpreta mai (protezione da XSS).
// Si usa parent.ownerDocument perché la funzione serve anche per la finestra popup.
function addElement(parent, tag, class_name, text){
    const elem = parent.ownerDocument.createElement(tag);
    elem.className = class_name;
    if(text !== undefined)
        elem.textContent = text;
    parent.appendChild(elem);
    return elem;
}

// MySQL restituisce le date come "YYYY-MM-DD HH:MM:SS":
// sostituendo lo spazio con "T" diventa un formato che Date sa leggere
function formatTimestamp(timestamp){
    if(!timestamp)
        return "";

    const date = new Date(String(timestamp).replace(" ", "T"));
    if(isNaN(date.getTime()))
        return String(timestamp);
    return date.toLocaleString();
}


async function loadPhotos(page_num){
    if(request_in_progress)
        return;

    request_in_progress = true;
    status_text.textContent = "Loading...";
    prev_button.disabled = true;
    next_button.disabled = true;

    const params = new URLSearchParams();
    params.append("page_size", PAGE_SIZE);
    params.append("page_num", page_num);

    try{
        const response = await fetch(SEARCH_URL + "?" + params.toString());

        if(!response.ok){
            status_text.textContent = "Error while loading photos.";
        }else{
            const data = await response.json();
            current_page = page_num;
            total_pages = data.total_pages;
            showPhotos(data.photos);
            window.scrollTo({ top: 0, behavior: "smooth" });     // torno in cima alla nuova pagina
        }
    }catch(e){
        status_text.textContent = "Error while loading photos.";
    }

    request_in_progress = false;
    updatePagination();
}

function updatePagination(){
    pagination.hidden = total_pages <= 1;
    page_indicator.textContent = current_page + " / " + total_pages;
    prev_button.disabled = current_page <= 1;
    next_button.disabled = current_page >= total_pages;
}

function showPhotos(photos){
    container.replaceChildren();        // svuota la griglia

    if(photos.length === 0)
        status_text.textContent = "No photos found.";
    else
        status_text.textContent = "Page " + current_page + " of " + total_pages;

    for(const photo of photos){
        container.appendChild(createBox(photo));
    }
}


function createBox(photo){
    const box = document.createElement("div");
    box.className = "photo-box";

    if(photo.premium == 1)
        addElement(box, "span", "pro-tag", "PRO");

    const img = addElement(box, "img", "photo-img");
    img.alt = "Photo by " + photo.author;
    img.loading = "lazy";       // carica l'immagine solo quando sta per entrare nello schermo
    img.src = PHOTO_URL + "?id=" + encodeURIComponent(photo.image_id);

    // se il server non restituisce l'immagine (404, 403, ...) mostro una scritta al suo posto
    img.addEventListener("error", function(){
        const missing = document.createElement("div");
        missing.className = "photo-missing";
        missing.textContent = "Image not found";
        img.replaceWith(missing);
    });

    img.addEventListener("click", function(){
        openPhotoWindow(photo, img.src);
    });

    addElement(box, "div", "photo-author", photo.author);
    addElement(box, "div", "photo-timestamp", formatTimestamp(photo.image_date));

    if(photo.caption)
        addCaption(box, photo.caption);

    return box;
}

// Se la descrizione è lunga viene mostrata accorciata: un click la apre, un altro la richiude
function addCaption(parent, caption){
    const p = addElement(parent, "p", "photo-caption", caption);

    // Array.from divide per caratteri: così il taglio non spezza a metà le emoji
    const chars = Array.from(caption);
    if(chars.length <= CAPTION_PREVIEW_LEN)
        return;

    const short_caption = chars.slice(0, CAPTION_PREVIEW_LEN).join("").trimEnd() + "…";
    let expanded = false;

    p.textContent = short_caption;
    p.title = "Click to read more";
    p.style.cursor = "pointer";

    p.addEventListener("click", function(){
        expanded = !expanded;
        if(expanded){
            p.textContent = caption;
            p.title = "Click to collapse";
        }else{
            p.textContent = short_caption;
            p.title = "Click to read more";
        }
    });
}


// Apre (o riusa, se è già aperta) una finestra con la foto a grandezza piena e i suoi dettagli
function openPhotoWindow(photo, image_url){
    // il nome "photo-details" fa riusare sempre la stessa finestra
    const popup = window.open("", "photo-details", "width=600,height=700");

    if(!popup){
        alert("Popup blocked: allow popups for this site to see the photo.");
        return;
    }

    const doc = popup.document;

    // Struttura della pagina: SOLO HTML statico, nessun dato dell'utente qui dentro.
    // I fogli di stile usano l'indirizzo completo perché la finestra vuota non ha un suo percorso.
    doc.open();
    doc.write(`<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Photo details</title>
    <link rel="stylesheet" href="${location.origin}/css/style.css">
    <link rel="stylesheet" href="${location.origin}/css/photo_popup.css">
</head>
<body>
    <div id="page-background">
        <img id="popup-img" class="popup-img">
        <div class="popup-details" id="popup-details">
            <div class="popup-header" id="popup-header"></div>
        </div>
        <button type="button" id="popup-close">Close</button>
    </div>
</body>
</html>`);
    doc.close();

    // i dati dell'utente vengono inseriti solo con textContent (dentro addElement)
    const popup_img = doc.getElementById("popup-img");
    popup_img.src = image_url;
    popup_img.alt = "Photo by " + photo.author;

    const header = doc.getElementById("popup-header");
    addElement(header, "h2", "", photo.author);
    if(photo.premium == 1)
        addElement(header, "span", "popup-pro", "PRO");

    const details = doc.getElementById("popup-details");
    addElement(details, "p", "popup-date", formatTimestamp(photo.image_date));

    if(photo.caption)
        addElement(details, "p", "popup-caption", photo.caption);
    else
        addElement(details, "p", "popup-caption popup-empty", "No description");

    doc.getElementById("popup-close").addEventListener("click", function(){
        popup.close();
    });

    popup.focus();      // se la finestra era già aperta dietro, la porta in primo piano
}


function initialize(){

    status_text = document.getElementById("status");
    container = document.getElementById("photos-container");
    pagination = document.getElementById("pagination");
    prev_button = document.getElementById("prev-page");
    next_button = document.getElementById("next-page");
    page_indicator = document.getElementById("page-indicator");

    prev_button.addEventListener("click", function(){
        loadPhotos(current_page - 1);
    });
    next_button.addEventListener("click", function(){
        loadPhotos(current_page + 1);
    });

    loadPhotos(1);
}


document.addEventListener("DOMContentLoaded", initialize);
