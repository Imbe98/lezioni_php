<?php
// =============================================
// db.php — Connessione al database
// Viene incluso con include "db.php" negli altri file
// =============================================

$host     = "localhost";
$utente   = "root";
$password = "";           // XAMPP: di default nessuna password
$database = "lezione_db";

$conn = mysqli_connect($host, $utente, $password, $database);

if (!$conn) {
    die("Errore di connessione: " . mysqli_connect_error());
}


// se includo questo file in altri $conn diventa disponibile ed utilizzabile
?>