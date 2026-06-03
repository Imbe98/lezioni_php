CREATE TABLE IF NOT EXISTS utenti (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    email    VARCHAR(100) NOT NULL,
    password VARCHAR(100) NOT NULL
);


-- =============================================
-- Tabella ordini
-- Esegui questo script in phpMyAdmin dopo aver
-- già creato la tabella "utenti"
-- =============================================

CREATE TABLE IF NOT EXISTS ordini (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    utente_id      INT          NOT NULL,
    prodotto       VARCHAR(150) NOT NULL,
    quantita       INT          NOT NULL DEFAULT 1,
    prezzo_totale  DECIMAL(10,2) NOT NULL,
    data_ordine    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    -- Chiave esterna: utente_id deve esistere nella tabella utenti
    -- Se un utente viene eliminato, anche i suoi ordini vengono eliminati (CASCADE)
    FOREIGN KEY (utente_id) REFERENCES utenti(id) ON DELETE CASCADE
);

-- =============================================
-- Dati di esempio per testare la dashboard
-- (sostituisci 1 con l'id reale del tuo utente di test)
-- =============================================
INSERT INTO ordini (utente_id, prodotto, quantita, prezzo_totale) VALUES
(1, 'Tastiera meccanica',  1,  89.99),
(1, 'Mouse wireless',      2,  45.00),
(3, 'Monitor 24"',         1, 199.00),
(3, 'Cavo HDMI 2m',        3,  12.50),
(3, 'Hub USB-C',           1,  34.90),
(1, 'Webcam Full HD',      1,  59.00);
-- Il sesto ordine non apparirà in dashboard (LIMIT 5), utile per testare