<?php
// =============================================
// login.php
// Riceve i dati dal form e LEGGE il database
// per verificare se le credenziali sono corrette
// =============================================

include "db.php";

$email    = $_POST["email"];
$password = $_POST["password"];

// --- Passo 1: cerchiamo l'utente per email ---
$stmt = mysqli_prepare($conn, "SELECT id, email, password FROM utenti WHERE email = ?");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $id, $email_db, $hash_db);
$trovato = mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);
mysqli_close($conn);

// --- Passo 2: verifichiamo la password con password_verify() ---
if ($trovato && password_verify($password, $hash_db)) {

    // =============================================
    // NOVITÀ: Sessione PHP
    // =============================================
    // session_start() attiva il sistema delle sessioni.
    // PHP crea un file temporaneo sul server e manda al browser
    // un cookie con un ID univoco (es. PHPSESSID=abc123...).
    // Ad ogni richiesta successiva il browser rimanda quel cookie,
    // e PHP sa a quale sessione appartiene.
    //
    // $_SESSION è un array speciale: quello che scrivi qui
    // è disponibile in TUTTI i file PHP finché la sessione è attiva.
    // =============================================
    session_start();
    $_SESSION["utente_id"]    = $id;
    $_SESSION["utente_email"] = $email_db;
    //         ^^^^^^^^^^^^^
    //  chiave che useremo in dashboard.php per sapere chi è loggato

    // Login riuscito: reindirizziamo alla dashboard
    // header("Location: ...") dice al browser di andare su un'altra pagina.
    // exit() è fondamentale: ferma l'esecuzione del resto del file.
    header("Location: dashboard.php");
    exit();

} else {
    echo "<p style='color:red'>Email o password errati.</p>";
    echo "<a href='login.html'>Torna al login</a>";
}
?>