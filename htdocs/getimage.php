<?php
// foto.php — serve smiley.jpg dalla cartella "foto" fuori dalla document root
// Struttura:
//   www/
//   ├── htdocs/   ← qui sta questo file (document root)
//   └── foto/     ← qui sta smiley.jpg

// dirname(__DIR__) risale da htdocs a "www", poi entra in "foto"
$percorso = dirname(__DIR__) . '/foto/smiley.jpg';

if (!is_file($percorso)) {
    http_response_code(404);
    exit('File non trovato');
}

header('Content-Type: image/jpeg');
header('Content-Length: ' . filesize($percorso));
readfile($percorso);

?>