<?php
// =============================================
// login.php
// Riceve i dati dal form e LEGGE il database
// per verificare se le credenziali sono corrette
// =============================================

include "db.php";

$email    = $_POST["email"];
$password = $_POST["password"];

// =============================================
// NOVITÀ: Prepared Statement + verifica hash in due fasi
// =============================================
// Prima cercavamo: WHERE email = '...' AND password = '...'
// Ora NON possiamo più confrontare la password nel SQL, perché nel
// database c'è l'hash (es. $2y$10$abc...), non la password originale.
//
// La nuova strategia è:
//   1. Cerchiamo l'utente SOLO per email (con prepared statement)
//   2. Se esiste, confrontiamo la password con password_verify() in PHP
// =============================================

// --- Passo 1: cerchiamo l'utente per email ---
$stmt = mysqli_prepare($conn, "SELECT id, email, password FROM utenti WHERE email = ?");


mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);

// Recuperiamo il risultato in variabili PHP
mysqli_stmt_bind_result($stmt, $id, $email_db, $hash_db);
$trovato = mysqli_stmt_fetch($stmt);    // true se esiste almeno una riga



mysqli_stmt_close($stmt);

// --- Passo 2: verifichiamo la password con password_verify() ---
// =============================================
// password_verify($password_inserita, $hash_dal_db)
//   → restituisce TRUE se la password corrisponde all'hash
//   → restituisce FALSE altrimenti
// Internamente capisce da solo che algoritmo usare leggendo l'hash.
// =============================================

if ($trovato && password_verify($password, $hash_db)) {

    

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
            <p>Benvenuto, <strong>" . $email_db . "</strong></p>
            <p>Il tuo ID è: <strong>" . $id . "</strong></p>
            <br>
            <a href='login.html'>Esci</a>
        </div>
    </body>
    </html>";

} else {
    // Nessun utente trovato, oppure password errata
    // Nota: non diciamo quale dei due è sbagliato (email o password)
    // per non dare informazioni utili a chi tenta di accedere al sistema con intenzioni malevole
    echo "<p style='color:red'>Email o password errati.</p>";
    echo "<a href='login.html'>Torna al login</a>";
}

mysqli_close($conn);
?>