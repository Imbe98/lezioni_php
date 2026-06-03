<?php
// =============================================
// registrazione.php
// Riceve i dati dal form e li SCRIVE nel database
// =============================================

include "db.php";   // da qui in poi $conn è disponibile

// $_POST è un array con tutti i valori inviati dal form
$email    = $_POST["email"];
$password = $_POST["password"];


// =============================================
// NOVITÀ: Prepared Statement per il controllo email
// =============================================
// Invece di costruire la query con la variabile dentro la stringa,
// usiamo un segnaposto "?" e passiamo il valore separatamente.
// Così MySQL tratta $email come un dato puro, mai come codice SQL.
// Un attaccante non può "iniettare" istruzioni SQL tramite il form.
// =============================================

// --- Controlliamo se l'email è già registrata (LETTURA dal db) ---
$stmt = mysqli_prepare($conn, "SELECT id FROM utenti WHERE email = ?");
//                                                                 ^
//                                              segnaposto: il valore arriva dopo
mysqli_stmt_bind_param($stmt, "s", $email);
//                             ^
//              "s" = string: diciamo a MySQL che tipo di dato aspettarsi
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);    // necessario per poter usare num_rows

if (mysqli_stmt_num_rows($stmt) > 0) {
    mysqli_stmt_close($stmt);
    die("<p style='color:red'>Errore: questa email è già registrata.</p>
        <a href='registrazione.html'>Torna indietro</a>");
}
mysqli_stmt_close($stmt);

// =============================================
// NOVITÀ: Hashing della password
// =============================================
// Non salviamo mai la password in chiaro nel database!
// password_hash() genera una stringa cifrata tipo:
//   $2y$10$abc123...xyz  (algoritmo bcrypt, cambia ad ogni chiamata)
// Anche se qualcuno ruba il database, non può ricavare la password originale.
// =============================================

$password_hash = password_hash($password, PASSWORD_DEFAULT);
//                                         ^^^^^^^^^^^^^^^^
//              PHP sceglie automaticamente il miglior algoritmo disponibile


// --- Inseriamo il nuovo utente (SCRITTURA nel db) con prepared statement ---
$stmt = mysqli_prepare($conn, "INSERT INTO utenti (email, password) VALUES (?, ?)");
mysqli_stmt_bind_param($stmt, "ss", $email, $password_hash);
//                             ^^
//                 due stringhe: email e l'hash (non la password originale!)
mysqli_stmt_execute($stmt);

if (mysqli_stmt_affected_rows($stmt) == 1) {
    // insert_id restituisce l'id appena assegnato automaticamente dal db
    $nuovo_id = mysqli_insert_id($conn);
   // echo "<p style='color:green'>Registrazione riuscita! Il tuo ID è: <strong>$nuovo_id</strong></p>";
   // echo "<a href='login.html'>Vai al login</a>";
   session_start();
    $_SESSION["utente_id"]    = $nuovo_id;
    $_SESSION["utente_email"] = $email;
    //         ^^^^^^^^^^^^^
    //  chiave che useremo in dashboard.php per sapere chi è loggato

    // Login riuscito: reindirizziamo alla dashboard
    // header("Location: ...") dice al browser di andare su un'altra pagina.
    // exit() è fondamentale: ferma l'esecuzione del resto del file.
    header("Location: dashboard.php");
} else {
    echo "<p style='color:red'>Errore MySQL: " . mysqli_error($conn) . "</p>";
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>