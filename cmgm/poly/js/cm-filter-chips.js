document.addEventListener('DOMContentLoaded', () => {
    const viewMode = document.getElementById('view_mode');
    const filters = document.getElementById('cm_filters');
    const includeInput = document.getElementById('cm_includes');
    const excludeInput = document.getElementById('cm_excludes');
    if (!viewMode || !filters || !includeInput || !excludeInput) return;

    const pills = [...filters.querySelectorAll('.chip-btn')];
    const syncMode = () => {
        const isCm = viewMode.value === 'cm';
        filters.style.display = isCm ? '' : 'none';
        for (const pill of pills) pill.disabled = !isCm;
        for (const id of ['newest_date', 'cells_quantity']) {
            const input = document.getElementById(id);
            if (input) input.disabled = viewMode.value === 'cells';
        }
    };

    viewMode.addEventListener('change', syncMode);
    syncMode();

    for (const pill of pills) {
        pill.addEventListener('click', () => {
            if (pill.disabled) return;
            const state = pill.dataset.state;
            pill.dataset.state = state === 'neutral' ? 'include' : state === 'include' ? 'exclude' : 'neutral';
            const selected = state => pills.filter(item => item.dataset.state === state).map(item => item.dataset.value).join(',');
            includeInput.value = selected('include');
            excludeInput.value = selected('exclude');
            // The map listens for live changes. The GUI sends the inputs when View is submitted.
            includeInput.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }
});
