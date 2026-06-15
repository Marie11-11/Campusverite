<?php
/**
 * CampusVérité — Fonctions utilitaires
 */

require_once __DIR__ . '/db.php';

const PETITION_THRESHOLD = 10;
const HIDE_THRESHOLD     = 5;

const CATEGORIES = [
    'pedagogie'      => 'Pédagogie',
    'infrastructure' => 'Infrastructure',
    'administration' => 'Administration',
    'equipements'    => 'Équipements',
];

const TYPES = [
    'coup_de_gueule' => 'Coup de Gueule',
    'suggestion'     => 'Suggestion',
];

/** Échappement HTML court */
function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Libellé lisible d'une catégorie (avec repli si valeur inconnue) */
function category_label(string $slug): string
{
    return CATEGORIES[$slug] ?? $slug;
}

/** Libellé lisible d'un type (avec repli si valeur inconnue) */
function type_label(string $slug): string
{
    return TYPES[$slug] ?? $slug;
}

/** Code court pour l'étiquette de catégorie (style "dossier") */
function category_code(string $slug): string
{
    $codes = [
        'pedagogie'      => 'PED',
        'infrastructure' => 'INF',
        'administration' => 'ADM',
        'equipements'    => 'EQU',
    ];

    return $codes[$slug] ?? strtoupper(substr($slug, 0, 3));
}

/** Formatage relatif d'une date SQLite ("il y a X") */
function time_elapsed(string $datetime): string
{
    $now = new DateTime('now', new DateTimeZone('UTC'));
    $then = new DateTime($datetime, new DateTimeZone('UTC'));
    $diff = $now->getTimestamp() - $then->getTimestamp();

    if ($diff < 60) {
        return 'à l\'instant';
    }
    if ($diff < 3600) {
        $m = intdiv($diff, 60);
        return 'il y a ' . $m . ' min';
    }
    if ($diff < 86400) {
        $h = intdiv($diff, 3600);
        return 'il y a ' . $h . ' h';
    }
    $d = intdiv($diff, 86400);
    return 'il y a ' . $d . ' j';
}

/** Redirige en conservant les filtres actifs */
function redirect_with_filters(): never
{
    $params = [];
    if (!empty($_GET['category']) && isset(CATEGORIES[$_GET['category']])) {
        $params['category'] = $_GET['category'];
    }
    if (!empty($_GET['type']) && isset(TYPES[$_GET['type']])) {
        $params['type'] = $_GET['type'];
    }
    $query = $params ? '?' . http_build_query($params) : '';
    header('Location: index.php' . $query);
    exit;
}
