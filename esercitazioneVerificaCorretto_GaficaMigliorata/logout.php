<?php
// =============================================
// logout.php
// Distrugge la sessione e reindirizza al login
// =============================================

session_start();        // dobbiamo aprire la sessione prima di poterla distruggere

$_SESSION = [];         // svuotiamo l'array (rimuove tutti i dati: id, email, ecc.)
session_destroy();      // cancella il file di sessione sul server

header("Location: login.html");
exit();
?>