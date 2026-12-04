const MAX_FILE_SIZE = 2 * 1024 * 1024; // 2MB
        const UPLOAD_URL = "upload_handler.php"; // <-- endpoint lato server (da te)
        const PLACEHOLDER = "/Assets/badimg.png";
        const BAD_IMG = "/Assets/badimg.png";

        const input       = document.getElementById('fileInput');
        const path        = document.getElementById('path');
        const preview     = document.getElementById('preview');
        const submit      = document.getElementById('send_file');
        const serverMsg   = document.getElementById('server-message');

        // Tiene il file corrente valido da inviare
        let currentFile = null;

        input.addEventListener('change', checkFile);
        submit.addEventListener('click', sendFile);

        function checkFile(e) {
            const file = e.target.files[0];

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
                path.textContent = "Nessuna immagine selezionata";
                preview.src = PLACEHOLDER;
                return;
            }

            // controllo tipo
            if (!file.type.startsWith('image/')) {
                setFileError("Carica un'immagine.");
                return;
            }

            // controllo dimensione
            if (file.size > MAX_FILE_SIZE) {
                setFileError("Dimensioni maggiori di 2MB.");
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
                setFileError("Errore nella lettura del file.");
            };

            fr.readAsDataURL(file);
        }

        async function sendFile() {
            if (!currentFile) return;

            // feedback durante l'invio
            submit.disabled = true;
            serverMsg.style.color = "black";
            serverMsg.textContent = "Invio in corso...";

            const formData = new FormData();
            formData.append('foto', currentFile);

            try {
                const risposta = await fetch(UPLOAD_URL, {
                    method: 'POST',
                    body: formData
                });

                if (!risposta.ok) {
                    // errore HTTP: mostra status + messaggio del server
                    const testo = await risposta.text();
                    serverMsg.style.color = "red";
                    serverMsg.textContent =
                        "Errore " + risposta.status + " " + risposta.statusText +
                        (testo ? ": " + testo : "");
                    submit.disabled = false; // permette di riprovare
                    return;
                }

                // successo
                serverMsg.style.color = "green";
                const testo = await risposta.text();
                serverMsg.textContent = testo || "Immagine caricata con successo.";

            } catch (err) {
                // errore di rete / fetch fallito
                serverMsg.style.color = "red";
                serverMsg.textContent = "Errore di rete: " + err.message;
                submit.disabled = false;
            }
        }