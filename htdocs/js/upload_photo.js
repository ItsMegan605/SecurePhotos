const MAX_FILE_SIZE = 2 * 1024 * 1024;

const UPLOAD_URL = "/php/handlers/upload_handler.php";
const PLACEHOLDER = "/Assets/placeholder.png";
const BAD_IMG = "/Assets/badimg.png";

const MAX_DES_LEN = 500;

const ALLOWED_EXTENSIONS = ["jpg", "jpeg", "png", "gif"];

let fileInput = null;
let path = null;
let preview = null;
let submit = null;
let removeBtn = null;
let privilege_level = null;
let img_description = null;
let serverMsg = null;

// Tiene il file corrente valido da inviare
let currentFile = null;


function checkFile(e) {
    const file = fileInput.files[0];

    // reset stato
    path.style.color = "black";
    serverMsg.textContent = "";
    serverMsg.style.color = "red";
    submit.disabled = true;
    currentFile = null;

    // helper per gli errori di validazione
    function setFileError(mess) {
        path.style.color = "red";
        path.textContent = mess;
        e.target.value = "";              // svuota l'input
        preview.src = BAD_IMG;
        currentFile = null;
        submit.disabled = true;
    }

    // nessun file (es. l'utente ha annullato la scelta)
    if (!file) {
        path.textContent = "No image selected.";
        preview.src = PLACEHOLDER;
        return;
    }

    removeBtn.disabled=false;

    // controllo estensione (stessa lista di upload_handler.php)
    const ext = file.name.includes('.') ? file.name.split('.').pop().toLowerCase() : "";
    if (!ALLOWED_EXTENSIONS.includes(ext)) {
        setFileError("Only JPG, PNG and GIF are allowed.");
        return;
    }

    // controllo dimensione
    if (file.size > MAX_FILE_SIZE) {
        setFileError("File must be under 2MB.");
        return;
    }

    // lettura e anteprima
    const fr = new FileReader();

    fr.onload = (ev) => {
        preview.src = ev.target.result;
        path.textContent = file.name;
        currentFile = file;      // file pronto per l'invio
        submit.disabled = false; // abilita il bottone invia
    };

    fr.onerror = () => {
        setFileError("Error while reading the file");
    };

    fr.readAsDataURL(file);
}

async function sendFile() {
    if (!currentFile) return;

    // feedback durante l'invio
    submit.disabled = true;
    serverMsg.style.color = "black";
    serverMsg.textContent = "Sending...";

    const formData = new FormData();
    formData.append('photo', currentFile);

    try {
        const response = await fetch(UPLOAD_URL, {
            method: 'POST',
            body: formData
        });

        if (!response.ok) {
            // errore HTTP: mostra status + messaggio del server
            const response_msg = await response.text();
            serverMsg.style.color = "red";
            serverMsg.textContent = "Error" + (response_msg ? ": " + response_msg : "");
        }else{   
            serverMsg.style.color = "green";
            const response_msg = await response.text();
            serverMsg.textContent = response_msg;
        }

    } catch (err) {
        serverMsg.style.color = "red";
        serverMsg.textContent = "Network error";
    }
    
    // old 
    //submit.disabled = false;
    
    // new
    checkInputValidities();
}

function removeImage(){
    fileInput.value = "";
    currentFile = null;
    path.style.color = "";
    path.textContent = "No image selected.";
    serverMsg.textContent = "";
    preview.src = PLACEHOLDER;
    submit.disabled = true;
    removeBtn.disabled = true;
}

function checkInputValidities(){ // da controllare
    let description_valid = true;

    if(img_description.value.length > MAX_DES_LEN){
        img_description.setCustomValidity("Description is too long!");
        description_valid = false;
    }else
        img_description.setCustomValidity("");

    if(!description_valid || !currentFile){
        submit.disabled = false;
    }
    
}

function initialize() {
    
    fileInput = document.getElementById('fileInput');
    path = document.getElementById('path');
    preview = document.getElementById('preview');
    submit = document.getElementById('send_file');
    removeBtn = document.getElementById('remove_image');
    serverMsg = document.getElementById('server-message');

    img_description = document.getElementById("img-description");
    privilege_level = document.getElementById("privilege-level");

    img_description.addEventListener("input", checkInputValidities);
    privilege_level.addEventListener("input", checkInputValidities);

    fileInput.addEventListener('change', checkFile);
    submit.addEventListener('click', sendFile);
    removeBtn.addEventListener('click', removeImage);
}

document.addEventListener("DOMContentLoaded", initialize);