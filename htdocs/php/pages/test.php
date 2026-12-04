<?php

require_once "../utility/session_utilities.php";
require_once "../utility/role_utilities.php";

start_secure_session();

if(!is_authenticated()){
    header("Location: /index.php");
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Photo</title>
    <link rel="stylesheet" href="../../css/style.css">    

</head>

<body>

    <div id ="page-background">
    <h1>
        <img src="/Assets/logo.png" alt="SecurePhotosLogo" class="logo">
    </h1>
    <h1>Upload Photo</h1>

    <!-- Blocco upload immagine -->
    <div id="upload-block">

        <!-- Anteprima / placeholder -->
        <img id="preview" src="/Assets/badimg.png" alt="Anteprima immagine" class="upload-preview">

        <!-- Nome file / messaggi -->
        <p id="path">Nessuna immagine selezionata</p>

        <!-- Bottone "Scegli immagine": l'input file è nascosto e attivato dalla label -->
        <input type="file" id="fileInput" accept="image/*" hidden>
        <label for="fileInput" class="click-action">Scegli immagine</label>

        <!-- Bottone invia: disabilitato finché l'immagine non è valida -->
        <button type="button" id="send_file" disabled>Invia immagine</button>

        <!-- Messaggio di risposta del server -->
        <p id="server-message"></p>

    </div>

    <a href="main_menu.php" class="click-action">Back to Main Menu</a>        

   </div>

       <script src="/js/test.js"></script>
</body>

</html>