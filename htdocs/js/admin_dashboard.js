"use strict";

const PAGE_SIZE = 10;

const USERS_URL = "/php/admin/get_users_handler.php";
const CHANGE_ROLE_URL = "/php/admin/change_role_handler.php";

// messaggio che change_role_handler.php restituisce in "outcome" quando va tutto bene
const CHANGE_ROLE_SUCCESS = "User role changed successfully.";

// stessa regola di get_users_handler.php: lettere, cifre e "_", massimo 18 caratteri
const SEARCH_PATTERN = /^[A-Za-z0-9_]{0,18}$/;

let search_input = null;
let search_button = null;
let search_status = null;
let users_list = null;
let pagination = null;
let prev_button = null;
let next_button = null;
let page_indicator = null;
let result_box = null;

let current_page = 1;
let total_pages = 1;
let current_search = "";     // testo dell'ultima ricerca: le frecce sfogliano questa

// Token anti-CSRF, usato solo per il cambio ruolo: il primo viene da dashboard.php (#token),
// poi ogni risposta di change_role_handler.php (anche di errore) ne contiene uno nuovo.
let csrf_token = null;

// true mentre una richiesta è in corso: finché non finisce non ne parte un'altra
// (niente doppi click, e ogni cambio ruolo usa il token restituito dal precedente)
let request_in_progress = false;


// Restituisce il nome del ruolo da mostrare, oppure null se il ruolo non è uno di quelli previsti
function getRoleLabel(role){
    if(role === "NORMAL")
        return "Normal";
    if(role === "PRIVILEGED")
        return "Pro";
    if(role === "ADMIN")
        return "Admin";
    return null;
}

// Scrive l'esito di un'operazione nella casella: verde se ok, rosso se errore
function showResult(message, success){
    result_box.textContent = message;
    result_box.classList.toggle("success", success);
    result_box.classList.toggle("error", !success);
    result_box.hidden = false;
}

// Mentre una richiesta è in corso blocca i bottoni di ricerca e delle frecce
function setBusy(value){
    request_in_progress = value;
    search_button.disabled = value;

    if(value){
        prev_button.disabled = true;
        next_button.disabled = true;
    }else{
        updatePagination();
    }
}

// Invia una POST con il token anti-CSRF e prende il token nuovo dalla risposta.
// Restituisce { ok, status, data } dove data è il JSON della risposta (o null).
async function sendPost(url, body){
    body.append("anti_csrf_token", csrf_token);

    const response = await fetch(url, {
        method: "POST",
        body: body          // URLSearchParams: PHP lo legge in $_POST
    });

    // la risposta può non essere JSON (es. 403 se l'utente non è admin)
    let data = null;
    try{
        data = await response.json();
    }catch(e){
        data = null;
    }

    // anche per le risposte di errore: il server ha già cambiato token
    if(data !== null && typeof data.token === "string")
        csrf_token = data.token;

    return { ok: response.ok, status: response.status, data: data };
}

// Invia una GET (sola lettura, nessun token anti-CSRF).
// Restituisce { ok, status, data } dove data è il JSON della risposta (o null).
async function sendGet(url, params){
    const response = await fetch(url + "?" + params.toString(), {
        method: "GET"
    });

    // le risposte di errore di get_users_handler.php non hanno corpo
    let data = null;
    try{
        data = await response.json();
    }catch(e){
        data = null;
    }

    return { ok: response.ok, status: response.status, data: data };
}


function startSearch(){
    if(request_in_progress)
        return;

    const text = search_input.value.trim();

    // controllo lato client per un messaggio immediato (il server ricontrolla comunque)
    if(!SEARCH_PATTERN.test(text)){
        search_status.textContent = "Invalid search: use only letters, digits and _ (max 18).";
        return;
    }

    current_search = text;
    loadUsers(1);       // nuova ricerca: si riparte dalla prima pagina
}

async function loadUsers(page_num){
    if(request_in_progress)
        return;

    setBusy(true);
    search_status.textContent = "Loading...";

    // i parametri di ricerca vanno nell'URL: PHP li legge in $_GET
    const params = new URLSearchParams();
    params.append("page_size", PAGE_SIZE);
    params.append("page_num", page_num);
    params.append("substring", current_search);

    try{
        const result = await sendGet(USERS_URL, params);

        if(!result.ok || result.data === null){
            search_status.textContent = "Error while loading users.";
        }else{
            current_page = page_num;
            total_pages = result.data.total_pages;
            showUsers(result.data.users);
        }
    }catch(e){
        search_status.textContent = "Error while loading users.";
    }

    setBusy(false);
}

function updatePagination(){
    pagination.hidden = total_pages <= 1;
    page_indicator.textContent = current_page + " / " + total_pages;
    prev_button.disabled = current_page <= 1;
    next_button.disabled = current_page >= total_pages;
}

function showUsers(users){
    users_list.replaceChildren();       // svuota la lista

    if(users.length === 0)
        search_status.textContent = "No users found.";
    else
        search_status.textContent = "Page " + current_page + " of " + total_pages;

    for(const user of users){
        users_list.appendChild(createUserRow(user));
    }
}


// Crea la riga di un utente: username, ruolo e bottone Promote / Demote.
// Tutti i dati del server vengono inseriti con textContent: non vengono mai interpretati come HTML.
function createUserRow(user){
    const row = document.createElement("li");
    row.className = "user-row";

    const name = document.createElement("span");
    name.className = "user-name";
    name.textContent = user.username;

    const role_label = document.createElement("span");

    const button = document.createElement("button");
    button.type = "button";
    button.className = "role-button";
    button.addEventListener("click", function(){
        changeRole(user, role_label, button);
    });

    row.appendChild(name);
    row.appendChild(role_label);
    row.appendChild(button);

    showRole(user.role, role_label, button);
    return row;
}

// Aggiorna la scritta del ruolo e il bottone in base al ruolo dell'utente
function showRole(role, role_label, button){
    const label = getRoleLabel(role);

    // la classe CSS viene scelta solo tra valori fissi, mai presa direttamente dal server
    if(label === null){
        role_label.textContent = String(role);
        role_label.className = "user-role role-unknown";
    }else{
        role_label.textContent = label;
        role_label.className = "user-role role-" + role.toLowerCase();
    }

    // gli admin (e i ruoli sconosciuti) non si possono promuovere o degradare
    if(label === null || role === "ADMIN"){
        button.hidden = true;
        return;
    }

    if(role === "PRIVILEGED"){
        button.textContent = "Demote";
        button.className = "role-button demote";
    }else{
        button.textContent = "Promote";
        button.className = "role-button promote";
    }
}

async function changeRole(user, role_label, button){
    if(request_in_progress)
        return;

    let new_role = "PRIVILEGED";
    if(user.role === "PRIVILEGED")
        new_role = "NORMAL";

    setBusy(true);
    button.disabled = true;         // niente doppi click durante la richiesta

    const body = new URLSearchParams();
    body.append("username", user.username);
    body.append("role", new_role);

    try{
        const result = await sendPost(CHANGE_ROLE_URL, body);

        let message = "";
        if(result.data !== null && typeof result.data.outcome === "string")
            message = result.data.outcome;

        if(result.ok && message === CHANGE_ROLE_SUCCESS){
            // aggiorno solo questa riga, senza rifare la ricerca
            user.role = new_role;
            showRole(new_role, role_label, button);
            showResult(user.username + " is now " + getRoleLabel(new_role) + ".", true);
        }else if(message !== ""){
            showResult(message, false);
        }else{
            showResult("Error: HTTP " + result.status, false);
        }
    }catch(e){
        showResult("Network error: the role was not changed.", false);
    }

    button.disabled = false;
    setBusy(false);
}


function initialize(){

    search_input = document.getElementById("search-input");
    search_button = document.getElementById("search-button");
    search_status = document.getElementById("search-status");
    users_list = document.getElementById("users-list");
    pagination = document.getElementById("pagination");
    prev_button = document.getElementById("prev-page");
    next_button = document.getElementById("next-page");
    page_indicator = document.getElementById("page-indicator");
    result_box = document.getElementById("operation-result");

    csrf_token = document.getElementById("token").value;

    search_button.addEventListener("click", startSearch);
    search_input.addEventListener("keydown", function(event){
        if(event.key === "Enter")
            startSearch();
    });

    prev_button.addEventListener("click", function(){
        loadUsers(current_page - 1);
    });
    next_button.addEventListener("click", function(){
        loadUsers(current_page + 1);
    });
}


document.addEventListener("DOMContentLoaded", initialize);
