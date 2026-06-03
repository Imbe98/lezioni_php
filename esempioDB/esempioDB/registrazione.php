<?php
// =============================================
// registrazione.php
// Riceve i dati dal form e li SCRIVE nel database
// =============================================

include "db.php";   // da qui in poi $conn è disponibile

// $_POST è un array con tutti i valori inviati dal form
$email    = $_POST["email"];
$password = $_POST["password"];

// --- Controllo campi vuoti ---
if (empty($email) || empty($password)) {
    die("<p style='color:red'>Errore: compila tutti i campi.</p>");
}

// --- Controlliamo se l'email è già registrata (LETTURA dal db) ---
$query_check = "SELECT id FROM utenti WHERE email = '$email'";
$risultato   = mysqli_query($conn, $query_check);

if (mysqli_num_rows($risultato) > 0) {
    // num_rows conta le righe restituite: se > 0, l'email esiste già
    die("<p style='color:red'>Errore: questa email è già registrata.</p>
        <a href='registrazione.html'>Torna indietro</a>");
}

// --- Inseriamo il nuovo utente (SCRITTURA nel db) ---
$query_insert = "INSERT INTO utenti (email, password) VALUES ('$email', '$password')";
$eseguita     = mysqli_query($conn, $query_insert);

if ($eseguita) {
    // insert_id restituisce l'id appena assegnato automaticamente dal db
    $nuovo_id = mysqli_insert_id($conn);
    echo "<p style='color:green'>Registrazione riuscita! Il tuo ID è: <strong>$nuovo_id</strong></p>";
    echo "<a href='login.html'>Vai al login</a>";
} else {
    echo "<p style='color:red'>Errore MySQL: " . mysqli_error($conn) . "</p>";
}

mysqli_close($conn);
?>