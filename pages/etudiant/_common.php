<?php
require_once __DIR__ . '/../../config.php';

if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
    header('Location: ' . BASE_URL . 'pages/login.php');
    exit;
}

if (($_SESSION['user']['role'] ?? '') !== 'etudiant') {
    header('Location: ' . BASE_URL . 'pages/dashboard.php');
    exit;
}

/**
 * Unifie les anciens enregistrements statut "en cours" (espace) vers en_cours (underscore), une fois par requete.
 */
function etu_normalize_legacy_emprunt_statut(PDO $pdo): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $pdo->exec("UPDATE emprunts SET statut = 'en_cours' WHERE statut = 'en cours'");
}

function etu_user_id(): int
{
    return (int) ($_SESSION['user']['id'] ?? 0);
}

function etu_set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function etu_get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function etu_categorie_col(PDO $pdo): string
{
    return 'categorie';
}

function etu_image_url(?string $value): string
{
    $raw = trim((string)$value);
    if ($raw === '') {
        return BASE_URL . 'images/library-reading.jpg';
    }
    if (preg_match('/^https?:\/\//i', $raw)) {
        return $raw;
    }
    $normalized = str_replace('\\', '/', $raw);
    if (str_starts_with($normalized, '/')) {
        return $normalized;
    }
    return BASE_URL . ltrim($normalized, '/');
}

if (isset($pdo) && $pdo instanceof PDO) {
    etu_normalize_legacy_emprunt_statut($pdo);
}

