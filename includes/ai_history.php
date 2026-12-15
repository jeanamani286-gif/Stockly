<?php

if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

// Vérifier qu'une conversation appartient
// bien à l'utilisateur connecté
function aiGetConversation(
    int $conversationId,
    int $userId
): array {
    $conversation = q("
        SELECT *
        FROM ai_conversations
        WHERE id = ?
        AND utilisateur_id = ?
    ", [
        $conversationId,
        $userId
    ])->fetch(PDO::FETCH_ASSOC);

    if (!$conversation) {
        throw new RuntimeException(
            'Conversation introuvable ou accès refusé.'
        );
    }

    return $conversation;
}


// Créer une nouvelle conversation
function aiCreateConversation(
    int $userId,
    string $question
): int {
    global $db;

    // Génération du titre à partir de la question
    $titre = trim($question);

    $titre = preg_replace('/\s+/u', ' ', $titre);

    if (mb_strlen($titre) > 60) {
        $titre = mb_substr($titre, 0, 60) . '...';
    }

    q("
        INSERT INTO ai_conversations (
            utilisateur_id,
            titre
        )
        VALUES (?, ?)
    ", [
        $userId,
        $titre
    ]);

    return (int) $db->lastInsertId();
}


// Récupérer les conversations d'un utilisateur
function aiGetConversations(int $userId): array
{
    return q("
        SELECT
            id,
            titre,
            date_creation,
            date_modification
        FROM ai_conversations
        WHERE utilisateur_id = ?
        ORDER BY date_modification DESC, id DESC
    ", [
        $userId
    ])->fetchAll(PDO::FETCH_ASSOC);
}


// Récupérer tous les messages d'une conversation
function aiGetMessages(
    int $conversationId,
    int $userId
): array {
    aiGetConversation($conversationId, $userId);

    return q("
        SELECT
            id,
            role,
            contenu,
            date_creation
        FROM ai_messages
        WHERE conversation_id = ?
        ORDER BY id ASC
    ", [
        $conversationId
    ])->fetchAll(PDO::FETCH_ASSOC);
}


// Enregistrer un message
function aiSaveMessage(
    int $conversationId,
    int $userId,
    string $role,
    string $contenu
): void {
    aiGetConversation($conversationId, $userId);

    if (!in_array($role, ['user', 'assistant'], true)) {
        throw new RuntimeException('Rôle invalide.');
    }

    q("
        INSERT INTO ai_messages (
            conversation_id,
            role,
            contenu
        )
        VALUES (?, ?, ?)
    ", [
        $conversationId,
        $role,
        $contenu
    ]);

    q("
        UPDATE ai_conversations
        SET date_modification = NOW()
        WHERE id = ?
        AND utilisateur_id = ?
    ", [
        $conversationId,
        $userId
    ]);
}


// Récupérer les derniers échanges pour Qwen3
function aiGetContextMessages(
    int $conversationId,
    int $userId
): array {
    aiGetConversation($conversationId, $userId);

    $messages = q("
        SELECT role, contenu
        FROM ai_messages
        WHERE conversation_id = ?
        ORDER BY id DESC
        LIMIT 6
    ", [
        $conversationId
    ])->fetchAll(PDO::FETCH_ASSOC);

    $messages = array_reverse($messages);

    $context = [];

    foreach ($messages as $message) {
        $context[] = [
            'role' => $message['role'],
            'content' => mb_substr(
                $message['contenu'],
                0,
                800
            )
        ];
    }

    return $context;
}


// Renommer une conversation
function aiRenameConversation(
    int $conversationId,
    int $userId,
    string $titre
): void {
    aiGetConversation($conversationId, $userId);

    $titre = trim($titre);

    if ($titre === '' || mb_strlen($titre) > 150) {
        throw new RuntimeException('Titre invalide.');
    }

    q("
        UPDATE ai_conversations
        SET titre = ?
        WHERE id = ?
        AND utilisateur_id = ?
    ", [
        $titre,
        $conversationId,
        $userId
    ]);
}


// Supprimer une conversation
function aiDeleteConversation(
    int $conversationId,
    int $userId
): void {
    aiGetConversation($conversationId, $userId);

    q("
        DELETE FROM ai_conversations
        WHERE id = ?
        AND utilisateur_id = ?
    ", [
        $conversationId,
        $userId
    ]);
}