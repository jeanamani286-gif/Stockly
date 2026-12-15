document.addEventListener('DOMContentLoaded', () => {

    const form = document.getElementById('ai-form');
    const question = document.getElementById('ai-question');
    const send = document.getElementById('ai-send');
    const loading = document.getElementById('ai-loading');

    if (!form || !question || !send || !loading) {
        return;
    }

    // Ajustement automatique de la zone de saisie
    function resizeTextarea() {
        question.style.height = 'auto';
        question.style.height =
            Math.min(question.scrollHeight, 200) + 'px';
    }

    question.addEventListener('input', resizeTextarea);

    resizeTextarea();

    // Suggestions de questions
    document.querySelectorAll('.ai-suggestion')
        .forEach(button => {

            button.addEventListener('click', () => {

                question.value = button.dataset.question;

                resizeTextarea();

                question.focus();

            });

        });

    // Entrée pour envoyer
    // Maj + Entrée pour revenir à la ligne
    question.addEventListener('keydown', event => {

        if (
            event.key === 'Enter' &&
            !event.shiftKey &&
            !event.isComposing
        ) {
            event.preventDefault();

            if (!send.disabled) {
                form.requestSubmit();
            }
        }

    });

    // Indicateur de génération
    form.addEventListener('submit', event => {

        if (!question.value.trim() || send.disabled) {
            event.preventDefault();
            return;
        }

        send.disabled = true;

        send.textContent = 'Génération...';

        loading.hidden = false;

        loading.scrollIntoView({
            behavior: 'smooth',
            block: 'nearest'
        });

    });

    // Copier une réponse
    document.querySelectorAll('.ai-copy')
        .forEach(button => {

            button.addEventListener('click', async () => {

                const answer = document.getElementById(
                    button.dataset.target
                );

                if (!answer) {
                    return;
                }

                try {

                    await navigator.clipboard.writeText(
                        answer.innerText
                    );

                    button.textContent = 'Copié !';

                    setTimeout(() => {
                        button.textContent = 'Copier';
                    }, 2000);

                } catch {

                    button.textContent = 'Copie impossible';

                }

            });

        });
        /* ==========================================
   STOCKLY AI - GESTION DES CONVERSATIONS
========================================== */

document.addEventListener('DOMContentLoaded', () => {

    const messages = document.getElementById('ai-messages');

    const dialog = document.getElementById('ai-rename-dialog');

    const renameId = document.getElementById('ai-rename-id');

    const renameTitle = document.getElementById('ai-rename-title');

    const cancel = document.getElementById('ai-rename-cancel');

    // Descendre automatiquement au dernier message
    if (messages) {
        messages.scrollTop = messages.scrollHeight;
    }

    // Renommer une conversation
    document.querySelectorAll('.ai-rename')
        .forEach(button => {

            button.addEventListener('click', () => {

                if (!dialog || !renameId || !renameTitle) {
                    return;
                }

                renameId.value = button.dataset.id;

                renameTitle.value = button.dataset.title;

                button.closest('details')
                    ?.removeAttribute('open');

                dialog.showModal();

                renameTitle.focus();

                renameTitle.select();

            });

        });

    // Fermer la fenêtre de renommage
    if (cancel && dialog) {

        cancel.addEventListener('click', () => {

            dialog.close();

        });

    }

    // Confirmation avant suppression
    document.querySelectorAll('.ai-delete-form')
        .forEach(form => {

            form.addEventListener('submit', event => {

                const confirmation = window.confirm(
                    'Voulez-vous vraiment supprimer cette discussion ?\n\n' +
                    'Tous ses messages seront définitivement supprimés.'
                );

                if (!confirmation) {
                    event.preventDefault();
                }

            });

        });

    // Fermer les menus lors d'un clic extérieur
    document.addEventListener('click', event => {

        document.querySelectorAll('.ai-history-menu[open]')
            .forEach(menu => {

                if (!menu.contains(event.target)) {
                    menu.removeAttribute('open');
                }

            });

    });

    // Un seul menu ouvert à la fois
    document.querySelectorAll('.ai-history-menu')
        .forEach(menu => {

            menu.addEventListener('toggle', () => {

                if (!menu.open) {
                    return;
                }

                document.querySelectorAll('.ai-history-menu[open]')
                    .forEach(other => {

                        if (other !== menu) {
                            other.removeAttribute('open');
                        }

                    });

            });

        });

});

});