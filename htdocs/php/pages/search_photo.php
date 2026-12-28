<?php

$utility_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/private/utility";

require_once $utility_folder . "/session_utilities.php";
require_once $utility_folder . "/validity_checks.php";
require_once $utility_folder . "/log_utilities.php";

start_secure_session();

if(!is_authenticated()){
    log_no_auth_request(__FILE__);
    header("Location: /index.php");
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Photo</title>
    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="../../css/search.css">
    <script src="/js/search_photo.js"></script>
</head>

<body>

    <div id="page-background">
        <h1>
            <img src="/assets/logo.png" alt="SecurePhotosLogo" class="logo">
        </h1>
        <h1>Search Photo</h1>

        <!-- Messaggio di stato: aggiornato dal JS (caricamento / n. risultati / errore) -->
        <h2 id="status">Loading...</h2>

        <!-- Griglia delle foto: il JS ci inserisce un .photo-box per ogni immagine -->
        <div id="photos-container"></div>

        <!-- Paginazione: frecce gestite dal JS, nascosta se c'è una sola pagina -->
        <nav id="pagination" class="pagination" hidden>
            <button type="button" id="prev-page" class="page-arrow" aria-label="Previous page">&#8592;</button>
            <span id="page-indicator" class="page-indicator">1 / 1</span>
            <button type="button" id="next-page" class="page-arrow" aria-label="Next page">&#8594;</button>
        </nav>

        <a href="main_menu.php" class="click-action">Back to Main Menu</a>
    </div>

</body>

</html>