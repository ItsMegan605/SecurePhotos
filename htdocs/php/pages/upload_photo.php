<?php

$utility_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/private/utility";

require_once $utility_folder . "/session_utilities.php";
require_once $utility_folder . "/validity_checks.php";
require_once $utility_folder . "/token_utilities.php";
require_once $utility_folder . "/log_utilities.php";

start_secure_session();

if(!is_authenticated()){
    log_no_auth_request(__FILE__);
    header("Location: /index.php");
    exit;
}

$token = generate_csrf_token();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Photo</title>
    <link rel="stylesheet" href="../../css/style.css"> 
    <link rel="stylesheet" href="../../css/photo.css">   
    <script src="/js/upload_photo.js"></script>

</head>

<body>

    <div id ="page-background">
    <h1>
        <img src="/assets/logo.png" alt="SecurePhotosLogo" class="logo">
    </h1>
    <h1>Upload Photo</h1>

    <!-- Blocco upload immagine -->
    <div class ="photo-background" id="upload-block">

        <!-- Anteprima / placeholder -->
        <img class="photo-preview" id="preview" src="/assets/placeholder.png" alt="Image preview">

        <!-- Nome file / messaggi -->
        <p class="no-img" id="path">No image selected</p>
        
        <!-- Dettagli immagine: visibili solo dopo aver scelto un'immagine valida -->
        <div id="image-details" hidden>
            <label class="info-label" for="privilege-level">Choose privilege:</label><br>
            <select class="placeholder" name="privilege" id="privilege-level">
                <option value="NORMAL" selected>Normal</option>
                <option value="PRIVILEGED">Privileged</option>
            </select><br>

            <label class="info-label" for="img-description">Image description (max 500 characters):</label><br>
            <textarea class="placeholder" name="description" id="img-description" rows="5" maxlength="500"></textarea>
        </div>

    </div>

    <div id = "buttons-background">
        <!-- Bottone "Scegli immagine": l'input file è nascosto e attivato dalla label -->
        <input type="file" id="fileInput" accept=".jpg,.jpeg,.png,.gif" hidden>
        <label for="fileInput" class="click-action">Choose image</label>

        <!-- Bottone invia: disabilitato finché l'immagine non è valida -->
        <button type="button" id="send_file" disabled>Send Image</button>
        <button type="button" class="remove" id="remove_image" disabled>Remove image</button>
        <!-- Messaggio di risposta del server -->
        <p id="server-message"></p>

    </div>

    <a href="main_menu.php" class="click-action">Back to Main Menu</a>

    <!-- Token anti-CSRF iniziale: upload_photo.js lo legge una volta, poi usa quelli
         restituiti da upload_photo_handler.php (che lo rigenera a ogni richiesta) -->
    <input id="token" type="hidden" value="<?= htmlspecialchars($token) ?>">

</div>

</body>

</html>