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

});