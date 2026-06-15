<?php
/**
 * CampusVérité — Connexion base de données (SQLite)
 * Aucune information identifiante n'est jamais stockée ici.
 */

define('DB_PATH', __DIR__ . '/../data/campusverite.db');

function get_db(): PDO
{
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $dataDir = dirname(DB_PATH);
    if (!is_dir($dataDir)) {
        mkdir($dataDir, 0775, true);
    }

    $pdo = new PDO('sqlite:' . DB_PATH);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS avis (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            category    TEXT NOT NULL,
            type        TEXT NOT NULL,
            content     TEXT NOT NULL,
            votes       INTEGER NOT NULL DEFAULT 0,
            reports     INTEGER NOT NULL DEFAULT 0,
            is_petition INTEGER NOT NULL DEFAULT 0,
            hidden      INTEGER NOT NULL DEFAULT 0,
            created_at  TEXT NOT NULL DEFAULT (datetime('now'))
        )
    ");

    return $pdo;
}
