<?php

if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

// Vérification des autorisations
if (!$u || !$manager) {
    http_response_code(403);
    exit('Accès refusé.');
}

require_once __DIR__ . '/../includes/ai_history.php';

$userId = (int) $u['id'];

// Vérification de la conversation
$conversationId = filter_var(
    $_POST['conversation_id'] ?? 0,
    FILTER_VALIDATE_INT
);

if ($conversationId === false || $conversationId <= 0) {
    throw new Exception('Conversation invalide.');
}

// Vérification du propriétaire
aiGetConversation($conversationId, $userId);

// Récupération de l'opération demandée
$operation = $_POST['operation'] ?? '';

// Renommage
if ($operation === 'rename') {

    $titre = $_POST['titre'] ?? '';

    if (!is_string($titre)) {
        throw new Exception('Titre invalide.');
    }

    aiRenameConversation(
        $conversationId,
        $userId,
        $titre
    );

    header(
        'Location: ?page=assistant&conversation_id='
        . $conversationId,
        true,
        303
    );

    exit;
}

// Suppression
if ($operation === 'delete') {

    aiDeleteConversation(
        $conversationId,
        $userId
    );

    header('Location: ?page=assistant', true, 303);

    exit;
}

throw new Exception('Opération inconnue.');