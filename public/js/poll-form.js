(function () {
    const list = document.getElementById('questions');
    if (!list) return;

    const questionTplEl = document.getElementById('tpl-question');
    const optionTplEl = document.getElementById('tpl-option');
    const questionTpl = questionTplEl ? questionTplEl.innerHTML : '';
    const optionTpl = optionTplEl ? optionTplEl.innerHTML : '';
    const MIN_OPTIONS = 2;
    const MAX_OPTIONS = 6;
    let nextQuestion = Number(list.dataset.next);

    // Показываем только блоки нужного типа; скрытые поля отключаем, чтобы они не отправлялись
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
        const add = question.querySelector('.js-add-option');
        if (add) add.disabled = rows.length >= MAX_OPTIONS;
    }

    function refreshQuestions() {
        const items = list.querySelectorAll('.question');
        items.forEach((q, n) => {
            q.querySelector('.q-number').textContent = n + 1;
            const up = q.querySelector('.js-move-up');
            const down = q.querySelector('.js-move-down');
            if (up) up.disabled = n === 0;
            if (down) down.disabled = n === items.length - 1;
        });
        list.querySelectorAll('.js-remove-question').forEach((b) => { b.disabled = items.length <= 1; });
    }

    function setup(question) {
        applyType(question);
        refreshOptions(question);
    }

    const addQuestion = document.getElementById('add-question');
    if (addQuestion) {
        addQuestion.addEventListener('click', () => {
            list.insertAdjacentHTML('beforeend', questionTpl.replaceAll('__Q__', nextQuestion++));
            setup(list.lastElementChild);
            refreshQuestions();
        });
    }

    list.addEventListener('click', (event) => {
        const question = event.target.closest('.question');
        if (!question) return;

        if (event.target.closest('.js-remove-question')) {
            question.remove();
            refreshQuestions();
        } else if (event.target.closest('.js-move-up')) {
            const prev = question.previousElementSibling;
            if (prev) list.insertBefore(question, prev);
            refreshQuestions();
        } else if (event.target.closest('.js-move-down')) {
            const next = question.nextElementSibling;
            if (next) list.insertBefore(next, question);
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