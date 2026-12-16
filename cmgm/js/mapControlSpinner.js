(function (global) {
    'use strict';

    global.createMapControlSpinner = function () {
        let container = null;
        let activeTasks = 0;
        let scheduled = false;
        let finishPending = false;

        const hasWork = () => scheduled || activeTasks > 0;

        function sync() {
            if (!container) return;

            if (hasWork()) {
                container.classList.add('is-loading');
                container.setAttribute('aria-busy', 'true');
                return;
            }

            if (!container.classList.contains('is-loading')) {
                container.setAttribute('aria-busy', 'false');
                return;
            }

            if (finishPending) return;
            finishPending = true;
            const svg = container.querySelector('svg');
            let finishFallback;
            const finishRotation = () => {
                clearTimeout(finishFallback);
                finishPending = false;
                if (hasWork()) return;

                container.classList.remove('is-loading');
                container.setAttribute('aria-busy', 'false');
            };

            if (svg) svg.addEventListener('animationiteration', finishRotation, { once: true });
            finishFallback = setTimeout(finishRotation, 1400);
        }

        return {
            attach(element) {
                container = element;
                container.classList.add('map-control-spinner');
                sync();
            },
            begin() {
                activeTasks++;
                sync();
                let finished = false;
                return () => {
                    if (finished) return;
                    finished = true;
                    activeTasks = Math.max(0, activeTasks - 1);
                    sync();
                };
            },
            setScheduled(value) {
                scheduled = Boolean(value);
                sync();
            }
        };
    };
})(window);
