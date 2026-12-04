(function () {
    const list = document.getElementById('questions');
    if (!list) return;

    const questionTpl = document.getElementById('tpl-question').innerHTML;
    const optionTpl = document.getElementById('tpl-option').innerHTML;
    const MIN_OPTIONS = 2;
    const MAX_OPTIONS = 6;
    let nextQuestion = Number(list.dataset.next);

    // Показываем только блоки, нужные для выбранного типа; скрытые поля отключаем, чтобы они не отправлялись
    function applyType(question) {
        const type = question.querySelector('.js-type').value;
        const rules = [
            ['.q-scale', type === 'scale'],
            ['.q-options', type === 'single' || type === 'multiple'],
            ['.q-multiple', type === 'multiple'], // вложен в .q-options, поэтому идёт последним
        ];
        rules.forEach(([selector, visible]) => {
            const box = question.querySelector(selector);
            box.hidden = !visible;
            box.querySelectorAll('input, select').forEach((el) => { el.disabled = !visible; });
        });
    }

    function refreshOptions(question) {
        const rows = question.querySelectorAll('.option-row');
        question.querySelectorAll('.js-remove-option').forEach((b) => { b.disabled = rows.length <= MIN_OPTIONS; });
        question.querySelector('.js-add-option').disabled = rows.length >= MAX_OPTIONS;
    }

    function refreshQuestions() {
        const items = list.querySelectorAll('.question');
        items.forEach((q, n) => { q.querySelector('.q-number').textContent = n + 1; });
        list.querySelectorAll('.js-remove-question').forEach((b) => { b.disabled = items.length <= 1; });
    }

    function setup(question) {
        applyType(question);
        refreshOptions(question);
    }

    document.getElementById('add-question').addEventListener('click', () => {
        list.insertAdjacentHTML('beforeend', questionTpl.replaceAll('__Q__', nextQuestion++));
        setup(list.lastElementChild);
        refreshQuestions();
    });

    list.addEventListener('click', (event) => {
        const question = event.target.closest('.question');
        if (!question) return;

        if (event.target.closest('.js-remove-question')) {
            question.remove();
            refreshQuestions();
        } else if (event.target.closest('.js-add-option')) {
            const index = Number(question.dataset.nextOption);
            question.dataset.nextOption = index + 1;
            const html = optionTpl.replaceAll('__Q__', question.dataset.index).replaceAll('__O__', index);
            question.querySelector('.options-list').insertAdjacentHTML('beforeend', html);
            refreshOptions(question);
        } else if (event.target.closest('.js-remove-option')) {
            event.target.closest('.option-row').remove();
            refreshOptions(question);
        }
    });

    list.addEventListener('change', (event) => {
        if (event.target.classList.contains('js-type')) {
            applyType(event.target.closest('.question'));
        }
    });

    list.querySelectorAll('.question').forEach(setup);
    refreshQuestions();
})();