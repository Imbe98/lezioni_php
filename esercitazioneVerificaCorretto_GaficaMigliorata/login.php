<?php
// =============================================
// login.php
// Riceve i dati dal form e LEGGE il database
// per verificare se le credenziali sono corrette
// =============================================

include "db.php";

// FIX: $_POST invece di $_GET (il form usa method="post")
$nomeInCodice = $_POST["nomeInCodice"];
$email        = $_POST["email"];
$password     = $_POST["password"];

// --- Passo 1: cerchiamo l'utente per email ---
$stmt = mysqli_prepare($conn, "SELECT id, nome_in_codice, email, password_hash FROM cacciatori WHERE email = ?");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $id, $nome_in_codice_db, $email_db, $hash_db);
$trovato = mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);
mysqli_close($conn);

// --- Passo 2: verifichiamo la password con password_verify() ---
if ($trovato && password_verify($password, $hash_db)) {

    session_start();
    $_SESSION["utente_id"]    = $id;
    $_SESSION["utente_email"] = $email_db;

    header("Location: dashboard.php");
    exit();

} else {
    echo "<p style='color:red'>Email o password errati.</p>";
    echo "<a href='login.html'>Torna al login</a>";
}
?>
