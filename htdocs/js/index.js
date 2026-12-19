"use strict";

const REGISTER_MODE = 0;
const LOGIN_MODE = 1;

const hints = ["Already have an account?", "Do not have an account?"];
const button_values = ["Register" ,"Login"];
    
let form = null;
let username = null;
let email = null;
let password = null;
let retry_password = null;
let requirements = null;     // elenco puntato dei requisiti dei campi

let current_mode = LOGIN_MODE;

const PASSWORD_PATTERN = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&.#_-])[A-Za-z\d@$!%*?&.#_-]{8,32}$/;
const PASSWORD_HINT = "8-32 characters, with at least one lowercase letter, one uppercase letter, one digit and one symbol among @$!%*?&.#_-";


// lunghezza minima della sottostringa di username/email vietata nella password
const MIN_FRAGMENT = 4;

// true se la password contiene almeno MIN_FRAGMENT caratteri consecutivi di identifier.
// Il confronto non distingue maiuscole/minuscole.
function containsFragment(passwordValue, identifier) {
    const pwd = passwordValue.toLowerCase();
    const id = identifier.toLowerCase();

    // basta controllare le finestre di lunghezza esattamente MIN_FRAGMENT:
    // se una sottostringa più lunga è contenuta, lo è anche ognuna delle sue sottostringhe da 4
    for (let i = 0; i + MIN_FRAGMENT <= id.length; i++) {
        if (pwd.includes(id.substring(i, i + MIN_FRAGMENT)))
            return true;
    }
    return false;
}

// Dell'email si considera solo la parte prima della @: il dominio (es. gmail.com) non identifica l'utente
function passwordContainsIdentifier(passwordValue, usernameValue, emailValue) {
    return containsFragment(passwordValue, usernameValue)
        || containsFragment(passwordValue, emailValue.split("@")[0]);
}

function checkPasswordPattern() {
    if (!PASSWORD_PATTERN.test(password.value))
        password.setCustomValidity("Password is not valid: " + PASSWORD_HINT);
    else if (current_mode === REGISTER_MODE && passwordContainsIdentifier(password.value, username.value, email.value))
        password.setCustomValidity("Password must not contain parts of the username or email");
    else
        password.setCustomValidity("");
}


function checkPasswordsAreEqual(){
    if(password.value.localeCompare(retry_password.value)){
        retry_password.setCustomValidity("Passwords do not match.");
    }else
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
        case username:
            return ["Username: 5-18 characters, only letters, digits and underscores"];
        case email:
            return ["Email: a valid address such as name@example.com, at most 40 characters"];
        case password: {
            const list = ["Password: " + PASSWORD_HINT];
            if(current_mode === REGISTER_MODE)
                list.push("Password: no parts of the username or email");
            return list;
        }
        case retry_password:
            return ["Repeat Password: must match the password"];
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

    checkPasswordPattern();
    checkPasswordsAreEqual();

    const submitBtn = document.getElementById("submit");

    const elements = (current_mode === LOGIN_MODE) ? [email, password] : [username, email, password, retry_password];
    
    submitBtn.disabled = !checkAllValidities(elements);
    showRequirements(elements);

}

function hide_elem(elem){
    elem.value = "";
    elem.hidden = true;
    elem.disabled = true;
    elem.required = false;
}

function show_elem(elem){
    elem.hidden = false;
    elem.disabled = false;
    elem.required = true;
}

function changeMode(){

    const next_mode = (current_mode + 1) % 2;   // 0 -> 1, 1 -> 0

    const auth_banner = document.getElementById("auth-banner");
    auth_banner.textContent=  button_values[next_mode] + " to our service";

    const hint = document.getElementById("auth-hint");
    hint.textContent = hints[next_mode];
    
    const changeBtn = document.getElementById("change-button");
    changeBtn.textContent = button_values[current_mode] + " now";

    const submitBtn = document.getElementById("submit");
    submitBtn.value = button_values[next_mode];
    submitBtn.textContent = button_values[next_mode];
    submitBtn.disabled = true;

    const username_label = document.getElementById("label-username");
    const retry_label = document.getElementById("label-retry");

    const elements = [username_label, username, retry_label, retry_password];
    
    if(next_mode === LOGIN_MODE){
        elements.forEach(elem => hide_elem(elem));
    }else{
        elements.forEach(elem => show_elem(elem));
    }

    username.value="";
    password.value="";
    retry_password.value="";

    const error_mess = document.getElementById("error-mess");
    const last_mode = document.getElementById("last_mode");

    if(error_mess && last_mode.textContent != "Register"){
        const div = document.getElementById("page-background");
        div.removeChild(error_mess);
    }
    last_mode.textContent = "";


    current_mode = next_mode;
    checkInputs();      // aggiorna bottone e requisiti per la nuova modalità
}



function initialize(){


    form = document.getElementById("auth_form")

    username = document.getElementById("username");
    email = document.getElementById("email");
    password = document.getElementById("password");
    retry_password = document.getElementById("retry_password");


    // elenco dei requisiti ancora da soddisfare, subito dopo il form
    requirements = document.createElement("ul");
    requirements.id = "requirements";
    form.after(requirements);

    let changeBtn = document.getElementById("change-button");
    changeBtn.addEventListener("click", changeMode);
    
    username.addEventListener("input", checkInputs);
    email.addEventListener("input", checkInputs);
    password.addEventListener("input", checkInputs);
    retry_password.addEventListener("input", checkInputs);

    const submitBtn = document.getElementById("submit");
    submitBtn.disabled = true;

    checkInputs(); 


    let last_mode = document.getElementById("last_mode");
    if(last_mode.textContent === "Register")
        changeMode();
}


document.addEventListener("DOMContentLoaded", initialize);
