<?php
// =============================================
// dashboard.php — Pagina protetta
// =============================================

session_start();

if (!isset($_SESSION["utente_id"])) {
    header("Location: login.html");
    exit();
}

$utente_id    = $_SESSION["utente_id"];
$utente_email = $_SESSION["utente_email"];

include "db.php";

$messaggio = "";

// --- INSERT nuova taglia ---
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["action"]) && $_POST["action"] === "insert") {
    $nomeRicercato   = trim($_POST["nomeRicercatoLocal"]);
    $tagliaRicercato = $_POST["tagliaRicercatoLocal"];

    if ($nomeRicercato !== "" && $tagliaRicercato >= 0) {
        $stmt = mysqli_prepare($conn, "INSERT INTO taglie (cacciatore_id, nome_ricercato, ricompensa) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "iss", $utente_id, $nomeRicercato, $tagliaRicercato);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $messaggio = "success:Taglia inserita con successo.";
    } else {
        $messaggio = "error:Dati non validi.";
    }
}

// --- DELETE taglia (solo se appartiene all'utente) ---
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["action"]) && $_POST["action"] === "delete") {
    $del_id = (int)$_POST["taglia_id"];
    $stmt = mysqli_prepare($conn, "DELETE FROM taglie WHERE id = ? AND cacciatore_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $del_id, $utente_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $messaggio = "success:Taglia eliminata.";
}

// --- TOGGLE stato cattura ---
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["action"]) && $_POST["action"] === "toggle") {
    $tog_id = (int)$_POST["taglia_id"];
    $stmt = mysqli_prepare($conn, "
        UPDATE taglie
        SET stato_cattura = IF(stato_cattura = 'catturato', 'in_corso', 'catturato')
        WHERE id = ? AND cacciatore_id = ?
    ");
    mysqli_stmt_bind_param($stmt, "ii", $tog_id, $utente_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

// --- SELECT tutte le taglie ---
$stmt = mysqli_prepare($conn, "
    SELECT id, nome_ricercato, ricompensa, stato_cattura, data_assegnazione
    FROM taglie
    WHERE cacciatore_id = ?
    ORDER BY data_assegnazione DESC
");
mysqli_stmt_bind_param($stmt, "i", $utente_id);
mysqli_stmt_execute($stmt);
$risultato = mysqli_stmt_get_result($stmt);

$taglie = [];
$totale_ricompense = 0;
$catturati = 0;
while ($r = mysqli_fetch_assoc($risultato)) {
    $taglie[] = $r;
    $totale_ricompense += (float)$r["ricompensa"];
    if ($r["stato_cattura"] === "catturato") $catturati++;
}
mysqli_stmt_close($stmt);
mysqli_close($conn);

$totale = count($taglie);
$in_corso = $totale - $catturati;
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bounty Tracker — Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Mono:wght@400;500&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,300&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg:        #0d0d0f;
            --surface:   #141417;
            --surface2:  #1a1a1f;
            --border:    #2a2a30;
            --gold:      #c9a84c;
            --gold-dim:  #8a6e2f;
            --red:       #c0392b;
            --green:     #27ae60;
            --text:      #e8e4d9;
            --muted:     #6b6860;
            --mono:      'DM Mono', monospace;
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            background: var(--bg);
            color: var(--text);
            font-family: 'DM Sans', sans-serif;
            min-height: 100vh;
        }

        /* Grid overlay */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(rgba(201,168,76,.025) 1px, transparent 1px),
                linear-gradient(90deg, rgba(201,168,76,.025) 1px, transparent 1px);
            background-size: 40px 40px;
            pointer-events: none;
            z-index: 0;
        }

        /* ── TOP BAR ── */
        header {
            position: sticky;
            top: 0;
            z-index: 100;
            background: rgba(13,13,15,.92);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border);
            padding: 0 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 60px;
        }

        .logo {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 1.7rem;
            letter-spacing: .12em;
            color: var(--gold);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .user-badge {
            font-family: var(--mono);
            font-size: .72rem;
            color: var(--muted);
            letter-spacing: .05em;
        }
        .user-badge span { color: var(--text); }

        .btn-logout {
            font-family: 'Bebas Neue', sans-serif;
            font-size: .9rem;
            letter-spacing: .1em;
            color: var(--muted);
            text-decoration: none;
            padding: 6px 14px;
            border: 1px solid var(--border);
            transition: color .2s, border-color .2s;
        }
        .btn-logout:hover { color: var(--red); border-color: var(--red); }

        /* ── MAIN ── */
        main {
            position: relative;
            z-index: 1;
            max-width: 900px;
            margin: 0 auto;
            padding: 40px 24px 80px;
        }

        /* ── TOAST ── */
        #toast {
            display: none;
            position: fixed;
            bottom: 32px;
            right: 32px;
            z-index: 999;
            padding: 12px 20px;
            font-family: var(--mono);
            font-size: .8rem;
            letter-spacing: .05em;
            border-left: 3px solid;
            animation: slideIn .3s ease;
        }
        #toast.success { background: #0e1f13; border-color: var(--green); color: var(--green); }
        #toast.error   { background: #1f0e0e; border-color: var(--red);   color: var(--red); }

        @keyframes slideIn {
            from { transform: translateX(30px); opacity: 0; }
            to   { transform: translateX(0);    opacity: 1; }
        }

        /* ── STATS ROW ── */
        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 36px;
        }

        .stat-card {
            background: var(--surface);
            border: 1px solid var(--border);
            padding: 20px 24px;
            position: relative;
            overflow: hidden;
        }

        .stat-card::after {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 2px;
            background: linear-gradient(90deg, var(--gold), transparent);
        }

        .stat-label {
            font-family: var(--mono);
            font-size: .65rem;
            letter-spacing: .2em;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 8px;
        }

        .stat-value {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 2.2rem;
            letter-spacing: .06em;
            color: var(--gold);
            line-height: 1;
        }

        .stat-sub {
            font-size: .75rem;
            color: var(--muted);
            margin-top: 4px;
        }

        /* ── FORM PANEL ── */
        .panel {
            background: var(--surface);
            border: 1px solid var(--border);
            padding: 28px 28px;
            margin-bottom: 32px;
            position: relative;
        }

        .panel-title {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 1.2rem;
            letter-spacing: .12em;
            color: var(--gold);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .panel-title::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 180px auto;
            gap: 12px;
            align-items: end;
        }

        .field label {
            display: block;
            font-family: var(--mono);
            font-size: .65rem;
            letter-spacing: .15em;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 6px;
        }

        .field input {
            width: 100%;
            background: var(--bg);
            border: 1px solid var(--border);
            color: var(--text);
            font-family: var(--mono);
            font-size: .88rem;
            padding: 10px 12px;
            outline: none;
            transition: border-color .2s, box-shadow .2s;
        }
        .field input:focus {
            border-color: var(--gold-dim);
            box-shadow: 0 0 0 3px rgba(201,168,76,.07);
        }
        .field input::placeholder { color: var(--muted); }

        .btn-insert {
            padding: 10px 22px;
            background: var(--gold);
            color: #0d0d0f;
            font-family: 'Bebas Neue', sans-serif;
            font-size: 1rem;
            letter-spacing: .12em;
            border: none;
            cursor: pointer;
            white-space: nowrap;
            transition: background .2s, transform .1s;
        }
        .btn-insert:hover  { background: #d4b255; }
        .btn-insert:active { transform: scale(.97); }

        /* ── SEARCH / FILTER BAR ── */
        .controls {
            display: flex;
            gap: 12px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .search-wrap {
            flex: 1;
            min-width: 200px;
            position: relative;
        }

        .search-wrap svg {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--muted);
            pointer-events: none;
        }

        #search {
            width: 100%;
            background: var(--surface);
            border: 1px solid var(--border);
            color: var(--text);
            font-family: var(--mono);
            font-size: .85rem;
            padding: 9px 12px 9px 36px;
            outline: none;
            transition: border-color .2s;
        }
        #search:focus { border-color: var(--gold-dim); }
        #search::placeholder { color: var(--muted); }

        .filter-btn {
            padding: 9px 16px;
            background: var(--surface);
            border: 1px solid var(--border);
            color: var(--muted);
            font-family: var(--mono);
            font-size: .72rem;
            letter-spacing: .1em;
            text-transform: uppercase;
            cursor: pointer;
            transition: color .2s, border-color .2s;
        }
        .filter-btn:hover,
        .filter-btn.active { color: var(--gold); border-color: var(--gold-dim); }

        /* ── TABLE ── */
        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead th {
            font-family: var(--mono);
            font-size: .65rem;
            letter-spacing: .15em;
            text-transform: uppercase;
            color: var(--muted);
            padding: 10px 14px;
            border-bottom: 1px solid var(--border);
            text-align: left;
            white-space: nowrap;
        }

        tbody tr {
            border-bottom: 1px solid rgba(42,42,48,.7);
            transition: background .15s;
        }
        tbody tr:hover { background: var(--surface2); }

        tbody td {
            padding: 13px 14px;
            font-size: .88rem;
        }

        .td-id {
            font-family: var(--mono);
            font-size: .72rem;
            color: var(--muted);
        }

        .td-nome { font-weight: 500; }

        .td-ricompensa {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 1.05rem;
            letter-spacing: .05em;
            color: var(--gold);
        }

        .td-data {
            font-family: var(--mono);
            font-size: .72rem;
            color: var(--muted);
        }

        /* Status badge */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            font-family: var(--mono);
            font-size: .65rem;
            letter-spacing: .1em;
            text-transform: uppercase;
            border: 1px solid;
            cursor: default;
        }
        .badge.catturato { color: var(--green);  border-color: var(--green);  background: rgba(39,174,96,.08); }
        .badge.in-corso  { color: #e67e22;        border-color: #e67e22;        background: rgba(230,126,34,.08); }
        .badge-dot {
            width: 5px; height: 5px;
            border-radius: 50%;
            background: currentColor;
        }

        /* Row actions */
        .td-actions { white-space: nowrap; }

        .btn-toggle {
            background: none;
            border: 1px solid var(--border);
            color: var(--muted);
            font-family: var(--mono);
            font-size: .65rem;
            letter-spacing: .08em;
            padding: 4px 10px;
            cursor: pointer;
            transition: color .2s, border-color .2s;
            text-transform: uppercase;
        }
        .btn-toggle:hover { color: var(--gold); border-color: var(--gold-dim); }

        .btn-delete {
            background: none;
            border: 1px solid transparent;
            color: var(--muted);
            font-size: 1rem;
            padding: 4px 8px;
            cursor: pointer;
            transition: color .2s;
            margin-left: 6px;
        }
        .btn-delete:hover { color: var(--red); }

        /* Empty state */
        .empty {
            text-align: center;
            padding: 60px 20px;
            color: var(--muted);
        }
        .empty-icon {
            font-size: 3rem;
            margin-bottom: 12px;
            opacity: .4;
        }
        .empty p {
            font-family: var(--mono);
            font-size: .8rem;
            letter-spacing: .1em;
        }

        /* Sort indicator */
        .sort-btn {
            background: none;
            border: none;
            color: inherit;
            font: inherit;
            cursor: pointer;
            padding: 0;
            letter-spacing: inherit;
            text-transform: inherit;
            display: flex; align-items: center; gap: 4px;
        }
        .sort-btn:hover { color: var(--gold); }

        /* Responsive */
        @media (max-width: 620px) {
            .stats { grid-template-columns: 1fr 1fr; }
            .form-row { grid-template-columns: 1fr; }
            header { padding: 0 16px; }
            main { padding: 24px 14px 60px; }
        }
    </style>
</head>
<body>

<?php
// Toast message
$toast_type = $toast_text = "";
if ($messaggio) {
    [$toast_type, $toast_text] = explode(":", $messaggio, 2);
}
?>

<header>
    <div class="logo">Bounty Tracker</div>
    <div class="user-info">
        <div class="user-badge">
            Agente: <span><?php echo htmlspecialchars($utente_email); ?></span>
        </div>
        <a class="btn-logout" href="logout.php">Esci</a>
    </div>
</header>

<main>

    <!-- Stats -->
    <div class="stats">
        <div class="stat-card">
            <div class="stat-label">Ricercati totali</div>
            <div class="stat-value"><?php echo $totale; ?></div>
            <div class="stat-sub">assegnati a te</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">In corso</div>
            <div class="stat-value" style="color:#e67e22"><?php echo $in_corso; ?></div>
            <div class="stat-sub">da catturare</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Ricompense totali</div>
            <div class="stat-value">€<?php echo number_format($totale_ricompense, 0, ',', '.'); ?></div>
            <div class="stat-sub"><?php echo $catturati; ?> già riscossi</div>
        </div>
    </div>

    <!-- Insert form -->
    <div class="panel">
        <div class="panel-title">Nuova taglia</div>
        <form method="post" action="dashboard.php">
            <input type="hidden" name="action" value="insert">
            <div class="form-row">
                <div class="field">
                    <label>Nome ricercato</label>
                    <input type="text" name="nomeRicercatoLocal" placeholder="es. Jesse James" required>
                </div>
                <div class="field">
                    <label>Ricompensa (€)</label>
                    <input type="number" name="tagliaRicercatoLocal" min="0" placeholder="5000" required>
                </div>
                <button type="submit" class="btn-insert">+ Inserisci</button>
            </div>
        </form>
    </div>

    <!-- List -->
    <div class="panel-title" style="margin-bottom:16px">
        Lista ricercati
    </div>

    <!-- Controls -->
    <div class="controls">
        <div class="search-wrap">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <input type="text" id="search" placeholder="Cerca per nome…">
        </div>
        <button class="filter-btn active" data-filter="all">Tutti</button>
        <button class="filter-btn" data-filter="in_corso">In corso</button>
        <button class="filter-btn" data-filter="catturato">Catturati</button>
    </div>

    <?php if ($totale === 0): ?>
        <div class="empty">
            <div class="empty-icon">🎯</div>
            <p>Nessuna taglia assegnata</p>
        </div>
    <?php else: ?>
    <div class="table-wrap">
        <table id="taglie-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th><button class="sort-btn" data-col="nome">Nome <span>↕</span></button></th>
                    <th><button class="sort-btn" data-col="ricompensa">Ricompensa <span>↕</span></button></th>
                    <th>Stato</th>
                    <th><button class="sort-btn" data-col="data">Data <span>↕</span></button></th>
                    <th>Azioni</th>
                </tr>
            </thead>
            <tbody id="table-body">
                <?php foreach ($taglie as $r): ?>
                <?php
                    $data   = date("d/m/Y H:i", strtotime($r["data_assegnazione"]));
                    $stato  = $r["stato_cattura"] === "catturato" ? "catturato" : "in_corso";
                    $badgeCls  = $stato === "catturato" ? "catturato" : "in-corso";
                    $badgeTxt  = $stato === "catturato" ? "Catturato" : "In corso";
                    $toggleTxt = $stato === "catturato" ? "Riapri" : "Catturato";
                ?>
                <tr data-stato="<?php echo $stato; ?>" data-nome="<?php echo strtolower(htmlspecialchars($r["nome_ricercato"])); ?>">
                    <td class="td-id"><?php echo (int)$r["id"]; ?></td>
                    <td class="td-nome"><?php echo htmlspecialchars($r["nome_ricercato"]); ?></td>
                    <td class="td-ricompensa">€ <?php echo number_format((float)$r["ricompensa"], 0, ',', '.'); ?></td>
                    <td>
                        <span class="badge <?php echo $badgeCls; ?>">
                            <span class="badge-dot"></span><?php echo $badgeTxt; ?>
                        </span>
                    </td>
                    <td class="td-data"><?php echo $data; ?></td>
                    <td class="td-actions">
                        <!-- Toggle stato -->
                        <form method="post" action="dashboard.php" style="display:inline">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="taglia_id" value="<?php echo (int)$r["id"]; ?>">
                            <button type="submit" class="btn-toggle"><?php echo $toggleTxt; ?></button>
                        </form>
                        <!-- Delete -->
                        <form method="post" action="dashboard.php" style="display:inline" onsubmit="return confirm('Eliminare questa taglia?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="taglia_id" value="<?php echo (int)$r["id"]; ?>">
                            <button type="submit" class="btn-delete" title="Elimina">✕</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

</main>

<!-- Toast -->
<?php if ($toast_text): ?>
<div id="toast" class="<?php echo $toast_type; ?>"><?php echo htmlspecialchars($toast_text); ?></div>
<script>
    const t = document.getElementById('toast');
    t.style.display = 'block';
    setTimeout(() => { t.style.opacity = '0'; t.style.transition = 'opacity .4s'; }, 2800);
    setTimeout(() => t.remove(), 3200);
</script>
<?php endif; ?>

<script>
// ── Search & Filter ──
const searchInput  = document.getElementById('search');
const filterBtns   = document.querySelectorAll('.filter-btn');
const rows         = document.querySelectorAll('#table-body tr');

let activeFilter = 'all';

function applyFilters() {
    const q = searchInput ? searchInput.value.toLowerCase().trim() : '';
    rows.forEach(row => {
        const stato = row.dataset.stato;
        const nome  = row.dataset.nome || '';
        const filterOk = activeFilter === 'all' || stato === activeFilter;
        const searchOk = nome.includes(q);
        row.style.display = filterOk && searchOk ? '' : 'none';
    });
}

if (searchInput) searchInput.addEventListener('input', applyFilters);

filterBtns.forEach(btn => {
    btn.addEventListener('click', () => {
        filterBtns.forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        activeFilter = btn.dataset.filter;
        applyFilters();
    });
});

// ── Sort ──
let sortState = {};

document.querySelectorAll('.sort-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const col = btn.dataset.col;
        sortState[col] = sortState[col] === 'asc' ? 'desc' : 'asc';
        const dir = sortState[col];

        const tbody = document.getElementById('table-body');
        const rowsArr = Array.from(tbody.querySelectorAll('tr'));

        rowsArr.sort((a, b) => {
            let va, vb;
            if (col === 'nome') {
                va = a.dataset.nome; vb = b.dataset.nome;
                return dir === 'asc' ? va.localeCompare(vb) : vb.localeCompare(va);
            }
            if (col === 'ricompensa') {
                va = parseFloat(a.cells[2].textContent.replace(/[^0-9.]/g, ''));
                vb = parseFloat(b.cells[2].textContent.replace(/[^0-9.]/g, ''));
                return dir === 'asc' ? va - vb : vb - va;
            }
            if (col === 'data') {
                va = a.cells[4].textContent;
                vb = b.cells[4].textContent;
                return dir === 'asc' ? va.localeCompare(vb) : vb.localeCompare(va);
            }
        });

        rowsArr.forEach(r => tbody.appendChild(r));

        // Update indicator
        document.querySelectorAll('.sort-btn').forEach(b => {
            b.querySelector('span').textContent = '↕';
        });
        btn.querySelector('span').textContent = dir === 'asc' ? '↑' : '↓';
    });
});
</script>

</body>
</html>