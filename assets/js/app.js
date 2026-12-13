document.addEventListener('DOMContentLoaded', () => {
    const timerEl = document.getElementById('restTimer');
    const startBtn = document.getElementById('startRestBtn');
    const pauseBtn = document.getElementById('pauseRestBtn');
    const resetBtn = document.getElementById('resetRestBtn');

    let defaultRest = parseInt(timerEl?.dataset.defaultRest || '90', 10);
    let remaining = defaultRest;
    let intervalId = null;

    function renderTimer() {
        if (!timerEl) return;
        const mins = String(Math.floor(remaining / 60)).padStart(2, '0');
        const secs = String(remaining % 60).padStart(2, '0');
        timerEl.textContent = `${mins}:${secs}`;
    }

    renderTimer();

    startBtn?.addEventListener('click', () => {
        if (intervalId) return;
        intervalId = setInterval(() => {
            if (remaining > 0) {
                remaining -= 1;
                renderTimer();
            } else {
                clearInterval(intervalId);
                intervalId = null;
                timerEl.classList.add('badge-cyan');
            }
        }, 1000);
    });

    pauseBtn?.addEventListener('click', () => {
        clearInterval(intervalId);
        intervalId = null;
    });

    resetBtn?.addEventListener('click', () => {
        clearInterval(intervalId);
        intervalId = null;
        remaining = defaultRest;
        timerEl?.classList.remove('badge-cyan');
        renderTimer();
    });

    const weightInput = document.getElementById('setWeight');
    const repsInput = document.getElementById('setReps');
    const calcOutput = document.getElementById('liveCalcOutput');

    function updateSetTelemetry() {
        if (!weightInput || !repsInput || !calcOutput) return;
        const w = parseFloat(weightInput.value) || 0;
        const r = parseInt(repsInput.value, 10) || 0;
        const volume = (w * r).toFixed(1);
        const est1rm = r <= 1 ? w.toFixed(1) : (w * (1 + r / 30)).toFixed(1);
        calcOutput.textContent = `Volume Set: ${volume} | Est. 1RM: ${est1rm}`;
    }

    weightInput?.addEventListener('input', updateSetTelemetry);
    repsInput?.addEventListener('input', updateSetTelemetry);
    updateSetTelemetry();

    const filterButtons = document.querySelectorAll('[data-filter-status]');
    const sessionRows = document.querySelectorAll('[data-session-status]');

    filterButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = btn.dataset.filterStatus;
            sessionRows.forEach((row) => {
                const status = row.dataset.sessionStatus;
                row.style.display = (target === 'ALL' || status === target) ? '' : 'none';
            });
        });
    });

    const unitSelect = document.getElementById('cookieUnitSelect');
    unitSelect?.addEventListener('change', () => {
        document.cookie = `apex_unit=${unitSelect.value}; path=/; max-age=${86400 * 30}`;
        window.location.reload();
    });

    const viewToggleBtn = document.getElementById('toggleViewBtn');
    viewToggleBtn?.addEventListener('click', () => {
        const isCompact = document.body.classList.toggle('view-compact');
        const mode = isCompact ? 'COMPACT' : 'TACTICAL';
        document.cookie = `apex_view=${mode}; path=/; max-age=${86400 * 30}`;
    });

    const modal = document.getElementById('editSessionModal');
    const closeModalBtn = document.getElementById('closeEditModal');
    document.querySelectorAll('.edit-session-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!modal) return;
            document.getElementById('editSessionId').value = btn.dataset.id;
            document.getElementById('editSessionTitle').value = btn.dataset.title;
            document.getElementById('editSessionDate').value = btn.dataset.date;
            document.getElementById('editSessionStatus').value = btn.dataset.status;
            document.getElementById('editSessionNotes').value = btn.dataset.notes;
            modal.classList.add('open');
        });
    });

    closeModalBtn?.addEventListener('click', () => modal?.classList.remove('open'));
    modal?.addEventListener('click', (e) => {
        if (e.target === modal) modal.classList.remove('open');
    });
});
