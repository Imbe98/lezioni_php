<?php
// =============================================
// login.php
// Riceve i dati dal form e LEGGE il database
// per verificare se le credenziali sono corrette
// =============================================

include "db.php";

$email    = $_POST["email"];
$password = $_POST["password"];

// --- Cerchiamo l'utente nel database (LETTURA) ---
// La query restituisce una riga solo se email E password sono entrambe corrette
$query     = "SELECT id, email FROM utenti WHERE email = '$email' AND password = '$password'";
$risultato = mysqli_query($conn, $query);

if (mysqli_num_rows($risultato) == 1) {

    // fetch_assoc() trasforma la riga del db in un array PHP associativo
    // Es: $utente["id"] = 3, $utente["email"] = "mario@rossi.it"
    $utente = mysqli_fetch_assoc($risultato);

    // Login riuscito: mostriamo direttamente la landing page
    echo "<!DOCTYPE html>
    <html lang='it'>
    <head>
        <meta charset='UTF-8'>
        <title>Benvenuto</title>
        <style>
            body { font-family: Arial, sans-serif; max-width: 500px; margin: 60px auto; text-align: center; }
            .box { background: #e8f5e9; border: 2px solid #4CAF50; padding: 40px; border-radius: 8px; }
        </style>
    </head>
    <body>
        <div class='box'>
            <h1>✅ Login riuscito!</h1>
            <p>Benvenuto, <strong>" . $utente["email"] . "</strong></p>
            <p>Il tuo ID è: <strong>" . $utente["id"] . "</strong></p>
            <br>
            <a href='login.html'>Esci</a>
        </div>
    </body>
    </html>";

} else {
    // Nessun utente trovato con quelle credenziali
    echo "<p style='color:red'>Email o password errati.</p>";
    echo "<a href='login.html'>Torna al login</a>";
}

mysqli_close($conn);
?>