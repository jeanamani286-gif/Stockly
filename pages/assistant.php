<?php

if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

if (!$u || !$manager) {
    http_response_code(403);
    exit('Accès refusé.');
}

// Mise en forme limitée et sécurisée des réponses
function renderAIText(string $text): string
{
    $text = h($text);

    // Titres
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

    // Texte en gras
    $text = preg_replace(
        '/\*\*(.+?)\*\*/',
        '<strong>$1</strong>',
        $text
    );

    // Séparateurs
    $text = preg_replace(
        '/^---\s*$/m',
        '<hr>',
        $text
    );

    return nl2br($text);
}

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

        <span class="ai-local">
            ● IA locale
        </span>

    </header>

    <section class="ai-chat">

        <div class="ai-messages">

            <?php if (empty($aiAnswer)): ?>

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

                        <button
                            type="button"
                            class="ai-suggestion"
                            data-question="Analyse mes ventes et mon chiffre d'affaires."
                        >
                            <strong>📊 Analyser mes ventes</strong>
                            <small>
                                Chiffre d'affaires et performances
                            </small>
                        </button>

                        <button
                            type="button"
                            class="ai-suggestion"
                            data-question="Quels produits dois-je réapprovisionner en priorité ?"
                        >
                            <strong>📦 Optimiser mes stocks</strong>
                            <small>
                                Ruptures et réapprovisionnement
                            </small>
                        </button>

                        <button
                            type="button"
                            class="ai-suggestion"
                            data-question="Analyse mes fournisseurs et leurs délais de livraison."
                        >
                            <strong>🚚 Mes fournisseurs</strong>
                            <small>
                                Approvisionnement et délais
                            </small>
                        </button>

                        <button
                            type="button"
                            class="ai-suggestion"
                            data-question="Analyse les performances de mon équipe."
                        >
                            <strong>👥 Mon équipe</strong>
                            <small>
                                Performances des vendeurs
                            </small>
                        </button>

                        <button
                            type="button"
                            class="ai-suggestion"
                            data-question="Analyse mes marges commerciales."
                        >
                            <strong>📈 Ma rentabilité</strong>
                            <small>
                                Marges et recommandations
                            </small>
                        </button>

                        <button
                            type="button"
                            class="ai-suggestion"
                            data-question="Fais un bilan complet de mon activité commerciale."
                        >
                            <strong>📋 Bilan commercial</strong>
                            <small>
                                Synthèse de mon activité
                            </small>
                        </button>

                    </div>

                </div>

            <?php else: ?>

                <div class="ai-message ai-message-user">

                    <div class="ai-user-bubble"><?= h($aiQuestion) ?></div>

                </div>

                <div class="ai-message">

                    <div class="ai-avatar">✦</div>

                    <div class="ai-answer">

                        <div class="ai-answer-name">
                            Stockly AI
                        </div>

                        <div
                            class="ai-answer-content"
                            id="ai-response"
                        >
                            <?= renderAIText($aiAnswer) ?>
                        </div>

                        <button
                            type="button"
                            class="ai-copy"
                            data-target="ai-response"
                        >
                            Copier
                        </button>

                    </div>

                </div>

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

        <div class="ai-composer">

            <form
                method="post"
                action="?page=assistant"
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

<script src="<?= h($base) ?>assets/js/assistant.js?v=1"
        defer></script>