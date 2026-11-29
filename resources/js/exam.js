const LABELS = ['A', 'B', 'C', 'D', 'E'];
const SECTION_NAMES = { twk: 'TWK · Wawasan Kebangsaan', tiu: 'TIU · Intelegensia Umum', tkp: 'TKP · Karakteristik Pribadi' };

export function initExam(data) {
    const { questions, saveUrl } = data;
    const answers = new Map(Object.entries(data.answers).map(([id, option]) => [Number(id), Number(option)]));
    const flags = new Set(data.flags.map(Number));
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    let current = 0;

    const el = (id) => document.getElementById(id);
    const finishForm = el('finish-form');

    function renderQuestion() {
        const question = questions[current];
        el('q-number').textContent = current + 1;
        el('q-category').textContent = SECTION_NAMES[question.category];
        el('q-body').textContent = question.body;
        // Figures and picture options are SVG produced by the server-side seeder, never user input.
        el('q-figure').innerHTML = question.figure ?? '';
        el('q-figure').classList.toggle('hidden', !question.figure);
        el('btn-flag').checked = flags.has(question.id);
        el('btn-prev').disabled = current === 0;
        el('btn-next').disabled = current === questions.length - 1;

        const container = el('q-options');
        container.replaceChildren();
        question.options.forEach((text, index) => {
            const selected = answers.get(question.id) === index;
            const button = document.createElement('button');
            button.type = 'button';
            button.className = `flex w-full items-start gap-3 rounded-lg border px-4 py-3 text-left transition ${
                selected ? 'border-blue-700 bg-blue-50 ring-1 ring-blue-700' : 'border-slate-200 hover:bg-slate-50'
            }`;
            const badge = document.createElement('span');
            badge.className = `grid size-7 shrink-0 place-items-center rounded-full text-sm font-bold ${
                selected ? 'bg-blue-700 text-white' : 'bg-slate-100 text-slate-600'
            }`;
            badge.textContent = LABELS[index];
            const label = document.createElement('span');
            label.className = 'pt-0.5';
            if (text.startsWith('<svg')) {
                label.innerHTML = text;
            } else {
                label.textContent = text;
            }
            button.append(badge, label);
            button.addEventListener('click', () => {
                answers.set(question.id, index);
                save(question.id);
                renderQuestion();
            });
            container.append(button);
        });

        renderNav();
    }

    function renderNav() {
        const grid = el('nav-grid');
        grid.replaceChildren();
        let lastCategory = null;
        let row = null;

        questions.forEach((question, index) => {
            if (question.category !== lastCategory) {
                lastCategory = question.category;
                const heading = document.createElement('div');
                heading.className = 'text-xs font-semibold text-slate-500 uppercase';
                heading.textContent = question.category;
                row = document.createElement('div');
                row.className = 'mt-1 grid grid-cols-8 gap-1';
                const group = document.createElement('div');
                group.append(heading, row);
                grid.append(group);
            }

            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = index + 1;
            let style = 'border border-slate-300 bg-white text-slate-600';
            if (flags.has(question.id)) {
                style = 'bg-amber-400 text-amber-950';
            } else if (answers.has(question.id)) {
                style = 'bg-emerald-500 text-white';
            }
            const active = index === current ? 'ring-2 ring-blue-700 ring-offset-1' : '';
            button.className = `h-8 rounded text-xs font-semibold ${style} ${active}`;
            button.addEventListener('click', () => {
                current = index;
                renderQuestion();
            });
            row.append(button);
        });

        el('answered-count').textContent = answers.size;
    }

    async function save(questionId) {
        const status = el('save-status');
        status.textContent = 'Menyimpan…';
        try {
            const response = await fetch(saveUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({
                    question_id: questionId,
                    option: answers.has(questionId) ? answers.get(questionId) : null,
                    flagged: flags.has(questionId),
                }),
            });
            if (response.status === 409) {
                finishForm.submit();
                return;
            }
            status.textContent = response.ok ? 'Jawaban tersimpan' : 'Gagal menyimpan, coba lagi';
        } catch {
            status.textContent = 'Koneksi terputus — jawaban belum tersimpan';
        }
    }

    el('btn-prev').addEventListener('click', () => { current = Math.max(0, current - 1); renderQuestion(); });
    el('btn-next').addEventListener('click', () => { current = Math.min(questions.length - 1, current + 1); renderQuestion(); });
    el('btn-flag').addEventListener('change', (event) => {
        const id = questions[current].id;
        event.target.checked ? flags.add(id) : flags.delete(id);
        save(id);
        renderNav();
    });

    const modal = el('finish-modal');
    el('btn-finish').addEventListener('click', () => {
        const unanswered = questions.length - answers.size;
        el('finish-summary').textContent = `Anda telah menjawab ${answers.size} dari ${questions.length} soal`
            + (unanswered ? `, ${unanswered} soal belum dijawab` : '')
            + (flags.size ? ` dan ${flags.size} soal ditandai ragu-ragu.` : '.');
        modal.classList.replace('hidden', 'grid');
    });
    el('btn-cancel').addEventListener('click', () => modal.classList.replace('grid', 'hidden'));

    const deadline = Date.now() + data.remainingSeconds * 1000;
    const timer = el('timer');
    const tick = () => {
        const left = Math.max(0, Math.round((deadline - Date.now()) / 1000));
        const h = String(Math.floor(left / 3600)).padStart(2, '0');
        const m = String(Math.floor((left % 3600) / 60)).padStart(2, '0');
        const s = String(left % 60).padStart(2, '0');
        timer.textContent = `${h}:${m}:${s}`;
        timer.classList.toggle('text-red-300', left <= 300);
        if (left === 0) {
            clearInterval(interval);
            alert('Waktu habis! Jawaban Anda akan dikumpulkan.');
            finishForm.submit();
        }
    };
    const interval = setInterval(tick, 1000);
    tick();

    document.addEventListener('keydown', (event) => {
        if (event.target.tagName === 'INPUT' || !modal.classList.contains('hidden')) return;
        const index = LABELS.indexOf(event.key.toUpperCase());
        if (index >= 0 && index < questions[current].options.length) {
            answers.set(questions[current].id, index);
            save(questions[current].id);
            renderQuestion();
        } else if (event.key === 'ArrowRight') {
            el('btn-next').click();
        } else if (event.key === 'ArrowLeft') {
            el('btn-prev').click();
        }
    });

    renderQuestion();
}
