<?php
// =============================================
// registrazione.php
// Riceve i dati dal form e li SCRIVE nel database
// =============================================

include "db.php";

// FIX: $_POST invece di $_GET (il form usa method="post")
$nomeInCodice = $_POST["nomeInCodice"];
$email        = $_POST["email"];
$password     = $_POST["password"];

// --- Controlliamo se l'email è già registrata ---
$stmt = mysqli_prepare($conn, "SELECT id FROM cacciatori WHERE email = ?");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);

if (mysqli_stmt_num_rows($stmt) > 0) {
    mysqli_stmt_close($stmt);
    die("<p style='color:red'>Errore: questa email è già registrata.</p>
        <a href='registrazione.html'>Torna indietro</a>");
}
mysqli_stmt_close($stmt);

// --- Hash della password ---
$password_hash = password_hash($password, PASSWORD_DEFAULT);

// --- Inseriamo il nuovo utente ---
$stmt = mysqli_prepare($conn, "INSERT INTO cacciatori (nome_in_codice, email, password_hash) VALUES (?, ?, ?)");
mysqli_stmt_bind_param($stmt, "sss", $nomeInCodice, $email, $password_hash);
mysqli_stmt_execute($stmt);

if (mysqli_stmt_affected_rows($stmt) == 1) {
    $nuovo_id = mysqli_insert_id($conn);

    mysqli_stmt_close($stmt);
    mysqli_close($conn);

    session_start();
    $_SESSION["utente_id"]    = $nuovo_id;
    $_SESSION["utente_email"] = $email;

    header("Location: dashboard.php");
    exit(); // FIX: exit() mancante — senza di esso il codice sotto potrebbe eseguire
} else {
    echo "<p style='color:red'>Errore MySQL: " . mysqli_error($conn) . "</p>";
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>
