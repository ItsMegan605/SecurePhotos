"use strict";

/*
 * admin_dashboard.js
 *
 * - Search (click o Invio): chiede al server gli utenti che contengono il testo cercato
 *   risposta di get_users_handler.php: { users: [{username, role}], page: N, total_pages: M, token? }
 * - Ogni richiesta invia il token anti-CSRF (campo "anti_csrf_token" in POST),
 *   letto all'inizio dall'input #token di dashboard.php.
 *   Gli handler generano un token NUOVO a ogni risposta (anche di errore) e lo
 *   restituiscono nel JSON: il JS lo sostituisce e lo usa per la richiesta dopo.
 *   Per questo le richieste partono UNA ALLA VOLTA (coda): due richieste in
 *   parallelo userebbero lo stesso token e la seconda verrebbe rifiutata.
 * - Per ogni utente mostra username, ruolo e un bottone:
 *     NORMAL     -> "Promote" (diventa PRIVILEGED)
 *     PRIVILEGED -> "Demote"  (diventa NORMAL)
 *     ADMIN      -> nessun bottone
 * - Il click sul bottone chiama change_role_handler.php (POST username, role, token) e,
 *   se va a buon fine, aggiorna SOLO quella riga senza rifare la ricerca.
 * - L'esito dell'operazione viene scritto nella casella #operation-result.
 * - Le frecce caricano la pagina precedente / successiva della stessa ricerca.
 */

const PAGE_SIZE = 10;

const USERS_ENDPOINT = "/php/admin/get_users_handler.php";
const CHANGE_ROLE_ENDPOINT = "/php/admin/change_role_handler.php";

// change_role_handler.php risponde in JSON { outcome: "...", token?: "..." }:
// il successo è HTTP 200 + questo testo in "outcome".
const CHANGE_ROLE_SUCCESS = "User role changed successfully.";

// Stessa regola del server (get_users_handler.php): lettere, cifre e "_", massimo 18 caratteri
const SEARCH_PATTERN = /^[A-Za-z0-9_]{0,18}$/;

// Nomi dei ruoli mostrati a schermo
const ROLE_LABELS = {
    NORMAL: "Normal",
    PRIVILEGED: "Pro",
    ADMIN: "Admin"
};

// Stato
let currentPage = 1;
let totalPages = 1;
let currentSearch = "";   // testo dell'ultima ricerca: le frecce sfogliano QUESTA ricerca

// Elementi della pagina (lo script ha "defer": il DOM è già pronto)
const searchInput   = document.getElementById("search-input");
const searchButton  = document.getElementById("search-button");
const searchStatus  = document.getElementById("search-status");
const usersList     = document.getElementById("users-list");
const nav           = document.getElementById("pagination");
const prev          = document.getElementById("prev-page");
const next          = document.getElementById("next-page");
const indicator     = document.getElementById("page-indicator");
const resultBox     = document.getElementById("operation-result");

// Token anti-CSRF generato da dashboard.php e inviato con ogni richiesta.
// "let": se un handler ne restituisce uno nuovo nella risposta, lo sostituiamo.
let csrfToken = document.getElementById("token").value;

searchButton.addEventListener("click", startSearch);
searchInput.addEventListener("keydown", (event) => {
    if (event.key === "Enter") startSearch();
});
prev.addEventListener("click", () => loadUsers(currentPage - 1));
next.addEventListener("click", () => loadUsers(currentPage + 1));

// ---------- Utility ----------

// Sostituisce il contenuto di un elemento con un nodo di testo (niente HTML interpretato: no XSS)
function setText(el, text) {
    el.replaceChildren(document.createTextNode(text));
}

// Crea un elemento con classe e testo (inserito con createTextNode) e lo aggiunge a parent
function addElement(parent, tag, className, text) {
    const el = document.createElement(tag);
    el.className = className;
    if (text !== undefined && text !== null) {
        el.appendChild(document.createTextNode(text));
    }
    parent.appendChild(el);
    return el;
}

// Scrive l'esito di un'operazione nella casella, verde se ok, rosso se errore
function showResult(message, success) {
    setText(resultBox, message);
    resultBox.classList.toggle("success", success);
    resultBox.classList.toggle("error", !success);
    resultBox.hidden = false;
}

// Se la risposta contiene un token nuovo, lo usa per le richieste successive
function updateToken(data) {
    if (data && typeof data.token === "string") {
        csrfToken = data.token;
    }
}

// Legge il corpo JSON della risposta; null se il corpo è vuoto o non è JSON
// (es. 403 per utente non admin, o errori senza corpo)
async function readJson(response) {
    try {
        return await response.json();
    } catch {
        return null;
    }
}

// Coda delle richieste: ogni richiesta parte solo quando la precedente è finita,
// così usa sempre il token restituito dalla risposta precedente.
let requestQueue = Promise.resolve();

function enqueue(task) {
    const run = requestQueue.then(task, task);
    requestQueue = run.catch(() => {}); // un errore non blocca le richieste successive
    return run;
}

// POST con il token anti-CSRF; aggiorna il token con quello della risposta.
// Restituisce { response, data } (data = JSON della risposta oppure null).
function postWithToken(url, fields = {}) {
    return enqueue(async () => {
        const response = await fetch(url, {
            method: "POST",
            // URLSearchParams viene inviato come form: PHP lo legge in $_POST
            body: new URLSearchParams({ ...fields, anti_csrf_token: csrfToken })
        });
        const data = await readJson(response);
        updateToken(data); // anche per le risposte di errore: il server ha già cambiato token
        return { response, data };
    });
}

// ---------- Ricerca e paginazione ----------

function startSearch() {
    const text = searchInput.value.trim();

    // controllo lato client per un messaggio immediato (il server ricontrolla comunque)
    if (!SEARCH_PATTERN.test(text)) {
        setText(searchStatus, "Invalid search: use only letters, digits and _ (max 18).");
        return;
    }

    currentSearch = text;
    loadUsers(1); // nuova ricerca: si riparte dalla prima pagina
}

async function loadUsers(pageNum) {
    setText(searchStatus, "Loading...");
    prev.disabled = next.disabled = true;
    searchButton.disabled = true;

    const params = new URLSearchParams({
        page_size: PAGE_SIZE,
        page_num: pageNum,
        substring: currentSearch
    });

    try {
        // Parametri di ricerca nell'URL ($_GET), token nel corpo POST ($_POST)
        const { response, data } = await postWithToken(`${USERS_ENDPOINT}?${params}`);
        if (!response.ok || data === null) throw new Error(`HTTP ${response.status}`);

        currentPage = pageNum;
        totalPages = data.total_pages;
        renderUsers(data.users);
    } catch (error) {
        setText(searchStatus, "Error while loading users.");
        console.error("Errore nel caricamento degli utenti:", error);
    }

    searchButton.disabled = false;
    updatePagination();
}

function updatePagination() {
    nav.hidden = totalPages <= 1;
    setText(indicator, `${currentPage} / ${totalPages}`);
    prev.disabled = currentPage <= 1;
    next.disabled = currentPage >= totalPages;
}

function renderUsers(users) {
    usersList.replaceChildren(); // svuota la lista

    setText(searchStatus, users.length === 0
        ? "No users found."
        : `Page ${currentPage} of ${totalPages}`);

    users.forEach((user) => usersList.appendChild(createUserRow(user)));
}

// ---------- Riga utente ----------

function createUserRow(user) {
    const row = document.createElement("li");
    row.className = "user-row";

    addElement(row, "span", "user-name", user.username);
    const roleLabel = addElement(row, "span", "user-role");
    const button = addElement(row, "button", "role-button");
    button.type = "button";

    // Disegna ruolo e bottone in base al ruolo attuale dell'utente
    function refresh() {
        // Solo i tre ruoli previsti diventano una classe CSS; qualsiasi altro valore -> "unknown".
        // Object.hasOwn e non ROLE_LABELS[user.role]: altrimenti "constructor" o "toString"
        // verrebbero trovati tra le proprietà ereditate di ogni oggetto.
        const knownRole = Object.hasOwn(ROLE_LABELS, user.role);

        setText(roleLabel, knownRole ? ROLE_LABELS[user.role] : String(user.role));
        roleLabel.className = "user-role role-" + (knownRole ? user.role.toLowerCase() : "unknown");

        // gli admin (e ruoli sconosciuti) non si promuovono/degradano
        if (user.role === "ADMIN" || !knownRole) {
            button.hidden = true;
            return;
        }

        const isPro = user.role === "PRIVILEGED";
        setText(button, isPro ? "Demote" : "Promote");
        button.classList.toggle("demote", isPro);
        button.classList.toggle("promote", !isPro);
    }

    button.addEventListener("click", async () => {
        const newRole = user.role === "PRIVILEGED" ? "NORMAL" : "PRIVILEGED";
        button.disabled = true; // niente doppi click durante la richiesta

        const success = await changeRole(user.username, newRole);
        if (success) {
            user.role = newRole; // aggiorno solo questa riga, senza rifare la ricerca
            refresh();
        }

        button.disabled = false;
    });

    refresh();
    return row;
}

// Chiede al server di cambiare il ruolo. Restituisce true se è andata a buon fine.
async function changeRole(username, role) {
    try {
        const { response, data } = await postWithToken(CHANGE_ROLE_ENDPOINT, { username, role });
        const message = (data && typeof data.outcome === "string") ? data.outcome : "";

        const success = response.ok && message === CHANGE_ROLE_SUCCESS;
        showResult(
            success
                ? `${username} is now ${ROLE_LABELS[role]}.`
                : (message || `Error: HTTP ${response.status}`),
            success
        );
        return success;
    } catch (error) {
        showResult("Network error: the role was not changed.", false);
        console.error("Errore nel cambio ruolo:", error);
        return false;
    }
}
