<?php

if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

if (!$u || !$manager) {
    http_response_code(403);
    exit('Accès refusé.');
}

require_once __DIR__ . '/../includes/ai_history.php';

// Utilisateur connecté
$userId = (int) $u['id'];

// Conversation sélectionnée
$conversationId = filter_var(
    $_GET['conversation_id'] ?? 0,
    FILTER_VALIDATE_INT
);

// Variables de la page
$conversation = null;
$messages = [];

// Chargement de l'historique personnel
$conversations = aiGetConversations($userId);

// Chargement de la conversation sélectionnée
try {

    if ($conversationId === false || $conversationId < 0) {
        throw new RuntimeException('Conversation invalide.');
    }

    if ($conversationId > 0) {

        $conversation = aiGetConversation(
            $conversationId,
            $userId
        );

        $messages = aiGetMessages(
            $conversationId,
            $userId
        );
    }

} catch (RuntimeException $e) {

    $conversationId = 0;
    $conversation = null;
    $messages = [];

    echo '<div class="error">'
        . h($e->getMessage())
        . '</div>';
}

// Mise en forme sécurisée des réponses
function renderAIText(string $text): string
{
    $text = h($text);

    $text = preg_replace(
        '/^#{1,2}\s+(.+)$/m',
        '<h3>$1</h3>',
        $text
    );

    $text = preg_replace(
        '/^#{3,6}\s+(.+)$/m',
        '<h4>$1</h4>',
        $text
    );

    $text = preg_replace(
        '/\*\*(.+?)\*\*/',
        '<strong>$1</strong>',
        $text
    );

    $text = preg_replace(
        '/^---\s*$/m',
        '<hr>',
        $text
    );

    return nl2br($text);
}

// Suggestions de questions
$suggestions = [
    [
        'titre' => '📊 Analyser mes ventes',
        'description' => "Chiffre d'affaires et performances",
        'question' => "Analyse mes ventes et mon chiffre d'affaires."
    ],
    [
        'titre' => '📦 Optimiser mes stocks',
        'description' => 'Ruptures et réapprovisionnement',
        'question' => 'Quels produits dois-je réapprovisionner en priorité ?'
    ],
    [
        'titre' => '🚚 Mes fournisseurs',
        'description' => 'Approvisionnement et délais',
        'question' => 'Analyse mes fournisseurs et leurs délais de livraison.'
    ],
    [
        'titre' => '👥 Mon équipe',
        'description' => 'Performances des vendeurs',
        'question' => 'Analyse les performances de mon équipe.'
    ],
    [
        'titre' => '📈 Ma rentabilité',
        'description' => 'Marges et recommandations',
        'question' => 'Analyse mes marges commerciales.'
    ],
    [
        'titre' => '📋 Bilan commercial',
        'description' => 'Synthèse de mon activité',
        'question' => 'Fais un bilan complet de mon activité commerciale.'
    ]
];

?>

<div class="stockly-ai">

    <header class="ai-header">

        <div class="ai-brand">

            <div class="ai-logo">✦</div>

            <div>
                <h1>Stockly AI</h1>
                <p>Votre assistant intelligent de gestion</p>
            </div>

        </div>

        <span class="ai-local">● IA locale</span>

    </header>

    <div class="ai-workspace">

        <!-- HISTORIQUE DES CONVERSATIONS -->

        <aside class="ai-history">

            <a
                href="?page=assistant"
                class="ai-new-chat"
            >
                + Nouvelle discussion
            </a>

            <div class="ai-history-heading">
                Conversations
            </div>

            <div class="ai-history-list">

                <?php if (empty($conversations)): ?>

                    <p class="ai-history-empty">
                        Aucune discussion enregistrée.
                    </p>

                <?php endif; ?>

                <?php foreach ($conversations as $item): ?>

                    <?php
                    $id = (int) $item['id'];
                    $active = $id === $conversationId;
                    ?>

                    <div class="ai-history-item <?= $active ? 'is-active' : '' ?>">

                        <a
                            class="ai-history-link"
                            href="?page=assistant&amp;conversation_id=<?= $id ?>"
                            title="<?= h($item['titre']) ?>"
                        >
                            <span class="ai-history-icon">▤</span>

                            <span class="ai-history-title">
                                <?= h($item['titre']) ?>
                            </span>
                        </a>

                        <details class="ai-history-menu">

                            <summary aria-label="Options de la discussion">
                                ⋯
                            </summary>

                            <div class="ai-menu-dropdown">

                                <button
                                    type="button"
                                    class="ai-rename"
                                    data-id="<?= $id ?>"
                                    data-title="<?= h($item['titre']) ?>"
                                >
                                    Renommer
                                </button>

                                <form
                                    method="post"
                                    action="?page=assistant&amp;conversation_id=<?= $id ?>"
                                    class="ai-delete-form"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf"
                                        value="<?= h($_SESSION['csrf']) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="conversation"
                                    >

                                    <input
                                        type="hidden"
                                        name="operation"
                                        value="delete"
                                    >

                                    <input
                                        type="hidden"
                                        name="conversation_id"
                                        value="<?= $id ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="ai-delete"
                                    >
                                        Supprimer
                                    </button>

                                </form>

                            </div>

                        </details>

                    </div>

                <?php endforeach; ?>

            </div>

            <div class="ai-history-footer">
                🔒 Vos discussions sont personnelles.
            </div>

        </aside>

        <!-- ESPACE CONVERSATIONNEL -->

        <section class="ai-chat">

            <?php if ($conversation): ?>

                <div class="ai-chat-heading">
                    <?= h($conversation['titre']) ?>
                </div>

            <?php endif; ?>

            <div class="ai-messages" id="ai-messages">

                <?php if (empty($messages)): ?>

                    <div class="ai-welcome">

                        <div class="ai-welcome-icon">✦</div>

                        <h2>
                            Bonjour <?= h($u['prenoms']) ?>,
                            comment puis-je vous aider ?
                        </h2>

                        <p>
                            Analysez vos ventes, optimisez vos stocks
                            et prenez de meilleures décisions grâce
                            à votre assistant intelligent.
                        </p>

                        <div class="ai-suggestions">

                            <?php foreach ($suggestions as $suggestion): ?>

                                <button
                                    type="button"
                                    class="ai-suggestion"
                                    data-question="<?= h($suggestion['question']) ?>"
                                >

                                    <strong>
                                        <?= h($suggestion['titre']) ?>
                                    </strong>

                                    <small>
                                        <?= h($suggestion['description']) ?>
                                    </small>

                                </button>

                            <?php endforeach; ?>

                        </div>

                    </div>

                <?php else: ?>

                    <?php foreach ($messages as $message): ?>

                        <?php if ($message['role'] === 'user'): ?>

                            <div class="ai-message ai-message-user">

                                <div class="ai-user-bubble"><?= h($message['contenu']) ?></div>

                            </div>

                        <?php else: ?>

                            <div class="ai-message">

                                <div class="ai-avatar">✦</div>

                                <div class="ai-answer">

                                    <div class="ai-answer-name">
                                        Stockly AI
                                    </div>

                                    <div
                                        class="ai-answer-content"
                                        id="ai-response-<?= (int) $message['id'] ?>"
                                    >
                                        <?= renderAIText($message['contenu']) ?>
                                    </div>

                                    <button
                                        type="button"
                                        class="ai-copy"
                                        data-target="ai-response-<?= (int) $message['id'] ?>"
                                    >
                                        Copier
                                    </button>

                                </div>

                            </div>

                        <?php endif; ?>

                    <?php endforeach; ?>

                <?php endif; ?>

                <div
                    id="ai-loading"
                    class="ai-loading"
                    role="status"
                    hidden
                >

                    <div class="ai-spinner"></div>

                    Stockly AI analyse vos données...

                </div>

            </div>

            <!-- ZONE DE SAISIE -->

            <div class="ai-composer">

                <form
                    method="post"
                    action="?page=assistant&amp;conversation_id=<?= (int) $conversationId ?>"
                    id="ai-form"
                >

                    <input
                        type="hidden"
                        name="csrf"
                        value="<?= h($_SESSION['csrf']) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="assistant"
                    >

                    <input
                        type="hidden"
                        name="conversation_id"
                        value="<?= (int) $conversationId ?>"
                    >

                    <div class="ai-input-box">

                        <textarea
                            id="ai-question"
                            name="question"
                            rows="2"
                            maxlength="1000"
                            aria-label="Votre question"
                            placeholder="Posez votre question à Stockly AI..."
                            required
                        ></textarea>

                        <div class="ai-input-actions">

                            <span class="ai-model">
                                Qwen3 8B · Ollama
                            </span>

                            <button
                                type="submit"
                                class="ai-send"
                                id="ai-send"
                            >
                                Envoyer ↑
                            </button>

                        </div>

                    </div>

                </form>

                <p class="ai-disclaimer">
                    Stockly AI peut commettre des erreurs.
                    Vérifiez les informations importantes.
                </p>

            </div>

        </section>

    </div>

    <!-- FORMULAIRE DE RENOMMAGE -->

    <dialog id="ai-rename-dialog" class="ai-dialog">

        <form method="post" action="?page=assistant">

            <h2>Renommer la discussion</h2>

            <p>Choisissez un nouveau titre.</p>

            <input
                type="hidden"
                name="csrf"
                value="<?= h($_SESSION['csrf']) ?>"
            >

            <input
                type="hidden"
                name="action"
                value="conversation"
            >

            <input
                type="hidden"
                name="operation"
                value="rename"
            >

            <input
                type="hidden"
                name="conversation_id"
                id="ai-rename-id"
            >

            <input
                type="text"
                name="titre"
                id="ai-rename-title"
                maxlength="150"
                aria-label="Nouveau titre"
                required
            >

            <div class="ai-dialog-actions">

                <button
                    type="button"
                    id="ai-rename-cancel"
                    class="ai-cancel"
                >
                    Annuler
                </button>

                <button type="submit" class="ai-send">
                    Enregistrer
                </button>

            </div>

        </form>

    </dialog>

</div>

<script
    src="<?= h($base) ?>assets/js/assistant.js?v=2"
    defer
></script>