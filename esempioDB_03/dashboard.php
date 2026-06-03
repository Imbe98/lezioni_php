<?php
// =============================================
// dashboard.php
// Pagina protetta: accessibile solo se loggati
// =============================================

// =============================================
// session_start() VA SEMPRE come prima istruzione
// Senza di essa $_SESSION è vuoto e il controllo sotto fallisce sempre
// =============================================
session_start();

// --- Protezione della pagina ---
// Se $_SESSION["utente_id"] non esiste, l'utente non ha fatto il login.
// Lo reindirizziamo al form di login.
if (!isset($_SESSION["utente_id"])) {
    header("Location: login.html");
    exit();
}

// Da qui in poi siamo certi che l'utente è autenticato.
// Recuperiamo i suoi dati dalla sessione (senza toccare il DB).
$utente_id    = $_SESSION["utente_id"];
$utente_email = $_SESSION["utente_email"];

// --- Carichiamo gli ultimi 5 ordini dell'utente ---
include "db.php";

// =============================================
// ORDER BY data_ordine DESC → dal più recente al più vecchio
// LIMIT 5                   → solo i primi 5 risultati
// WHERE utente_id = ?       → solo gli ordini di questo utente
// =============================================
$stmt = mysqli_prepare($conn, "
    SELECT id, prodotto, quantita, prezzo_totale, data_ordine
    FROM ordini
    WHERE utente_id = ?
    ORDER BY data_ordine DESC
    LIMIT 5
");
mysqli_stmt_bind_param($stmt, "i", $utente_id);
//                             ^
//             "i" = integer: utente_id è un numero intero
mysqli_stmt_execute($stmt);
$risultato = mysqli_stmt_get_result($stmt);
//           ^^^^^^^^^^^^^^^^^^^^^^^
// get_result() restituisce un oggetto risultato "classico",
// così possiamo usare il comodo fetch_assoc() nel loop sotto
mysqli_stmt_close($stmt);
mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Dashboard</title>
    <style>
        body       { font-family: Arial, sans-serif; max-width: 700px; margin: 60px auto; }
        h2         { color: #333; }
        .info      { background: #e8f5e9; border: 2px solid #4CAF50; padding: 16px; border-radius: 8px; margin-bottom: 24px; }
        table      { width: 100%; border-collapse: collapse; }
        th, td     { padding: 10px 14px; border: 1px solid #ddd; text-align: left; }
        th         { background: #f5f5f5; }
        tr:hover   { background: #fafafa; }
        .nessuno   { color: #888; font-style: italic; }
        .logout    { display: inline-block; margin-top: 24px; color: #c00; text-decoration: none; }
        .logout:hover { text-decoration: underline; }
    </style>
</head>
<body>

    <div class="info">
        <strong>✅ Sei loggato come:</strong> <?php echo $utente_email; ?><br>
        <small>ID utente: <?php echo $utente_id; ?></small>
    </div>

    <h2>I tuoi ultimi ordini</h2>

    <?php if (mysqli_num_rows($risultato) == 0): ?>

        <p class="nessuno">Non hai ancora effettuato nessun ordine.</p>

    <?php else: ?>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Prodotto</th>
                    <th>Quantità</th>
                    <th>Totale (€)</th>
                    <th>Data</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($ordine = mysqli_fetch_assoc($risultato)): ?>
                    <?php
                        // Formattiamo la data da "2024-05-18 14:30:00" a "18/05/2024 14:30"
                        $data = date("d/m/Y H:i", strtotime($ordine["data_ordine"]));
                    ?>
                    <tr>
                        <td><?php echo $ordine["id"]; ?></td>
                        <td><?php echo $ordine["prodotto"]; ?></td>
                        <td><?php echo $ordine["quantita"]; ?></td>
                        <td><?php echo number_format($ordine["prezzo_totale"], 2); ?></td>
                        <td><?php echo $data; ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

    <?php endif; ?>

    <?php
    // =============================================
    // Logout: distruggiamo la sessione
    // =============================================
    // session_destroy() cancella il file di sessione sul server.
    // Il browser non avrà più un PHPSESSID valido,
    // quindi il prossimo accesso a dashboard.php verrà bloccato.
    // Lo gestiamo tramite logout.php (file separato).
    ?>
    <a class="logout" href="logout.php">Esci →</a>

</body>
</html>