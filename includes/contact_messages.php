<?php

/**
 * Nombre de messages contact non lus.
 */
function contact_messages_unread_count(PDO $pdo): int
{
    return (int) $pdo->query('SELECT COUNT(*) FROM contact_messages WHERE lu = 0')->fetchColumn();
}

/**
 * Liste des messages contact les plus recents.
 * @return array<int, array<string, mixed>>
 */
function contact_messages_recent(PDO $pdo, int $limit = 50): array
{
    $limit = max(1, min(200, $limit));
    $stmt = $pdo->query("SELECT id, nom, email, contenu, lu, created_at FROM contact_messages ORDER BY created_at DESC LIMIT $limit");

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Marque un message comme lu.
 */
function contact_message_mark_read(PDO $pdo, int $id): void
{
    $stmt = $pdo->prepare('UPDATE contact_messages SET lu = 1 WHERE id = ?');
    $stmt->execute([$id]);
}
