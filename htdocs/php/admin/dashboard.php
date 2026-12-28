<?php

$utility_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/private/utility";

require_once $utility_folder . "/session_utilities.php";
require_once $utility_folder . "/validity_checks.php";
require_once $utility_folder . "/token_utilities.php";
require_once $utility_folder . "/log_utilities.php";

start_secure_session();

if(!is_authenticated() || !has_role("ADMIN")){
    log_admin_resource_request(__FILE__);
    http_response_code(403);
    include __DIR__ . "/../info/error.php";
    exit;
}

$token = generate_csrf_token();
?>

<!----------------- Web page ------------------>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="../../css/menu.css">
    <link rel="stylesheet" href="../../css/profile.css">
    <link rel="stylesheet" href="../../css/admin.css">
    <script src="/js/admin_dashboard.js" defer></script>
    <title>Admin Panel</title>
</head>
<body>
    <div id="page-background">
        <h1>
            <img src="/assets/logo.png" alt="SecurePhotosLogo" class="logo">
        </h1>
        <h1>Admin Dashboard</h1>

        <div class="profile-info admin-panel">
            <p class="user-details">Promote/demote a user</p>

            <!-- Barra di ricerca: il JS parte con il click su Search o con Invio -->
            <div class="search-bar" role="search">
                <label for="search-input" hidden>Search users</label>
                <input type="search" id="search-input" class="placeholder"
                       placeholder="Search by username..." maxlength="100">
                <button type="button" id="search-button">Search</button>
            </div>

            <!-- Stato della ricerca: "Loading...", "No users found.", ... -->
            <p id="search-status" class="search-status"></p>

            <!-- Lista utenti: il JS ci inserisce una riga per ogni utente -->
            <ul id="users-list" class="users-list"></ul>

            <!-- Paginazione: nascosta se c'è una sola pagina -->
            <nav id="pagination" class="pagination" hidden>
                <button type="button" id="prev-page" class="page-arrow" aria-label="Previous page">&#8592;</button>
                <span id="page-indicator" class="page-indicator">1 / 1</span>
                <button type="button" id="next-page" class="page-arrow" aria-label="Next page">&#8594;</button>
            </nav>

            <!-- Esito dell'ultima operazione promote/demote -->
            <p id="operation-result" class="operation-result" aria-live="polite" hidden></p>
        </div>
        <a href="/php/pages/main_menu.php" class="click-action">Back to main menu</a>

        <!-- Token anti-CSRF iniziale: admin_dashboard.js lo legge una volta, poi usa quelli
             restituiti dagli handler (che lo rigenerano a ogni richiesta) -->
        <input id="token" type="hidden" value="<?= htmlspecialchars($token) ?>">
    </div>
</body>
</html>