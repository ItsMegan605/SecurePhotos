"use strict";

/*
 * search_photo.js
 *
 * Carica le foto a pagine dal server: { photos: [...], page: N, total_pages: M }
 * e per ognuna crea una casella con immagine, autore, data, descrizione e tag PRO.
 * Le frecce sotto la griglia caricano la pagina precedente / successiva,
 * il click su un'immagine apre una finestrina con la foto e i dettagli.
 */

const PAGE_SIZE = 8;

// Lunghezza massima (in caratteri) della descrizione mostrata nell'anteprima:
// oltre questo limite viene troncata con "…" e si espande cliccandoci sopra.
const CAPTION_PREVIEW_LEN = 80;

// Percorsi assoluti (con "/" iniziale): non dipendono dalla cartella della pagina.
const SEARCH_ENDPOINT = "/php/handlers/send_photo_handler.php";
const PHOTO_ENDPOINT = "/php/handlers/get_photo_handler.php";

// Stato della paginazione
let currentPage = 1;
let totalPages = 1;

// Elementi della pagina (assegnati quando il DOM è pronto)
let statusText, container, nav, prev, next, indicator;

document.addEventListener("DOMContentLoaded", () => {
    statusText = document.getElementById("status");
    container  = document.getElementById("photos-container");
    nav        = document.getElementById("pagination");
    prev       = document.getElementById("prev-page");
    next       = document.getElementById("next-page");
    indicator  = document.getElementById("page-indicator");

    prev.addEventListener("click", () => loadPhotos(currentPage - 1));
    next.addEventListener("click", () => loadPhotos(currentPage + 1));

    loadPhotos(1);
});

async function loadPhotos(pageNum) {
    setText(statusText, "Loading...");
    prev.disabled = next.disabled = true; // niente doppi click durante il caricamento

    try {
        const response = await fetch(`${SEARCH_ENDPOINT}?page_size=${PAGE_SIZE}&page_num=${pageNum}`);
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        const data = await response.json();

        currentPage = pageNum;
        totalPages = data.total_pages;
        renderItems(data.photos);
        window.scrollTo({ top: 0, behavior: "smooth" }); // torno in cima alla nuova pagina
    } catch (error) {
        setText(statusText, "Error while loading photos.");
        console.error("Errore nel caricamento delle foto:", error);
    }

    updatePagination(); // eseguito sia in caso di successo che di errore
}

// Aggiorna frecce e indicatore "pagina / totale"
function updatePagination() {
    nav.hidden = totalPages <= 1; // una sola pagina: frecce inutili
    setText(indicator, `${currentPage} / ${totalPages}`);
    prev.disabled = currentPage <= 1;
    next.disabled = currentPage >= totalPages;
}

function renderItems(items) {
    container.replaceChildren(); // svuota la griglia
    setText(statusText, items.length === 0
        ? "No photos found."
        : `Page ${currentPage} of ${totalPages}`);

    items.forEach((item) => container.appendChild(createBox(item)));
}

// Sostituisce il contenuto di un elemento con un nodo di testo.
// createTextNode crea testo puro: anche se contiene HTML (es. "<script>")
// il browser lo mostra come caratteri e non lo interpreta mai (protezione da XSS).
function setText(el, text) {
    el.replaceChildren(el.ownerDocument.createTextNode(text));
}

// Crea un elemento, gli assegna classe e testo e lo aggiunge a parent.
// Il testo (username, descrizione, ...) viene inserito con createTextNode.
function addElement(parent, tag, className, text) {
    const doc = parent.ownerDocument;
    const el = doc.createElement(tag);
    el.className = className;
    if (text !== undefined && text !== null) { // es. <img> non ha testo
        el.appendChild(doc.createTextNode(text));
    }
    parent.appendChild(el);
    return el;
}

function createBox(item) {
    const box = document.createElement("div");
    box.className = "photo-box";

    if (item.premium == 1) addElement(box, "span", "pro-tag", "PRO");

    const img = addElement(box, "img", "photo-img");
    img.alt = `Photo by ${item.author}`;
    img.loading = "lazy"; // carica l'immagine solo quando sta per entrare nello schermo
    // Se il file non esiste più, get_photo_handler.php risponde 404 e cancella la foto dal DB:
    // qui mostro "Image not found", alla prossima richiesta la casella non ci sarà più.
    img.addEventListener("error", () => showImageNotFound(img));
    img.src = PHOTO_ENDPOINT + "?id=" + encodeURIComponent(item.image_id);
    img.addEventListener("click", () => openPhotoWindow(item, img.src));

    addElement(box, "div", "photo-author", item.author);
    addElement(box, "div", "photo-timestamp", formatTimestamp(item.image_date));
    if (item.caption) addCaption(box, item.caption);

    return box;
}

/*
 * Descrizione dell'anteprima: se è più lunga di CAPTION_PREVIEW_LEN caratteri
 * viene mostrata troncata; un click (o Invio / Spazio da tastiera) la espande
 * e un secondo click la richiude.
 * Il testo viene sempre inserito con setText (createTextNode), quindi non viene
 * mai interpretato come HTML.
 */
function addCaption(parent, caption) {
    const p = addElement(parent, "p", "photo-caption");

    // [...caption] divide per caratteri e non per unità UTF-16:
    // così il taglio non spezza a metà emoji o altri caratteri "doppi"
    const chars = [...caption];
    if (chars.length <= CAPTION_PREVIEW_LEN) {
        setText(p, caption);
        return;
    }

    const shortCaption = chars.slice(0, CAPTION_PREVIEW_LEN).join("").trimEnd() + "…";
    let expanded = false;

    // rende il paragrafo utilizzabile anche da tastiera e dagli screen reader
    p.tabIndex = 0;
    p.setAttribute("role", "button");
    p.style.cursor = "pointer";

    function render() {
        setText(p, expanded ? caption : shortCaption);
        p.setAttribute("aria-expanded", String(expanded));
        p.title = expanded ? "Click to collapse" : "Click to read more";
    }

    function toggle() {
        expanded = !expanded;
        render();
    }

    p.addEventListener("click", toggle);
    p.addEventListener("keydown", (event) => {
        if (event.key === "Enter" || event.key === " ") {
            event.preventDefault(); // evita lo scroll della pagina con lo Spazio
            toggle();
        }
    });

    render();
}

// Sostituisce l'immagine che il server non ha restituito (404, 403, ...) con una scritta.
// Il riquadro prende il posto dell'<img>, quindi non è cliccabile (niente popup).
function showImageNotFound(img) {
    const missing = img.ownerDocument.createElement("div");
    missing.className = "photo-missing";
    setText(missing, "Image not found");
    img.replaceWith(missing);
}

/*
 * Apre (o riusa, se è già aperta) una finestrina separata con la foto
 * a grandezza piena e i suoi dettagli.
 */
function openPhotoWindow(item, imageUrl) {
    // Il nome "photo-details" fa riusare la stessa finestra invece di aprirne una nuova.
    const popup = window.open("", "photo-details", "width=600,height=700");

    if (!popup) { // il browser ha bloccato il popup
        alert("Popup blocked: allow popups for this site to see the photo.");
        return;
    }

    const doc = popup.document;

    // Struttura della pagina: SOLO HTML statico, nessun dato dell'utente qui dentro.
    // I fogli di stile usano l'indirizzo completo (location.origin) perché
    // la finestra vuota non ha un suo percorso da cui calcolare quelli relativi.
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
        <div class="popup-details">
            <div class="popup-header" id="popup-header"></div>
        </div>
        <button type="button" id="popup-close">Close</button>
    </div>
</body>
</html>`);
    doc.close();

    // I dati dell'utente vengono inseriti solo con createTextNode (dentro addElement)
    const popupImg = doc.getElementById("popup-img");
    popupImg.src = imageUrl;
    popupImg.alt = `Photo by ${item.author}`;

    const header = doc.getElementById("popup-header");
    addElement(header, "h2", "", item.author);
    if (item.premium == 1) addElement(header, "span", "popup-pro", "PRO");

    const details = header.parentElement;
    addElement(details, "p", "popup-date", formatTimestamp(item.image_date));
    if (item.caption) addElement(details, "p", "popup-caption", item.caption);
    else addElement(details, "p", "popup-caption popup-empty", "No description");

    doc.getElementById("popup-close").addEventListener("click", () => popup.close());
    popup.focus(); // se la finestra era già aperta dietro, la porta in primo piano
}

// MySQL restituisce le date come "YYYY-MM-DD HH:MM:SS":
// sostituendo lo spazio con "T" diventa un formato che Date sa leggere.
function formatTimestamp(timestamp) {
    if (!timestamp) return "";
    const date = new Date(String(timestamp).replace(" ", "T"));
    return Number.isNaN(date.getTime()) ? String(timestamp) : date.toLocaleString();
}
