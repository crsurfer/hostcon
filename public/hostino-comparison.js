const comparison = document.querySelector('[data-comparison]');

if (comparison) {
    const nav = comparison.querySelector('[data-comparison-nav]');
    const tabs = [...nav.querySelectorAll('a')];
    const panels = tabs.map(tab => document.getElementById(tab.hash.slice(1)));

    const viewport = comparison.querySelector('.comparison-viewport');
    const controls = comparison.querySelector('.slide-controls');
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    let active = -1;
    let transitions = [];

    function selectTab(index, focus = false, direction = Math.sign(index - active)) {
        const previous = panels[active];
        for (const animation of transitions) {
            animation.onfinish = null;
            animation.cancel();
        }
        transitions = [];
        active = index;
        tabs.forEach((tab, position) => {
            const selected = index === position;
            tab.setAttribute('aria-selected', String(selected));
            tab.tabIndex = selected ? 0 : -1;
            panels[position].hidden = !selected;
            panels[position].classList.remove('leaving');
            panels[position].inert = false;
        });
        if (focus) tabs[index].focus({ preventScroll: true });

        if (!previous || previous === panels[index] || motion.matches) return;
        const current = panels[index];
        const timing = { duration: 420, easing: 'cubic-bezier(.22,.75,.2,1)' };

        previous.hidden = false;
        previous.inert = true;
        previous.classList.add('leaving');
        const outgoing = previous.animate([
            { transform: 'translateX(0)' },
            { transform: 'translateX(' + (-direction * 103) + '%)' },
        ], timing);
        outgoing.onfinish = () => {
            previous.hidden = true;
            previous.classList.remove('leaving');
            previous.inert = false;
        };
        const incoming = current.animate([
            { transform: 'translateX(' + (direction * 103) + '%)' },
            { transform: 'translateX(0)' },
        ], timing);
        transitions = [outgoing, incoming];
    }

    function tabFromHash() {
        return tabs.findIndex(tab => tab.hash === location.hash);
    }

    function move(step) {
        selectTab((active + step + tabs.length) % tabs.length, false, step);
    }

    controls.hidden = false;
    controls.querySelectorAll('button').forEach(button => {
        button.addEventListener('click', () => move(Number(button.dataset.step)));
    });

    let start;
    viewport.addEventListener('pointerdown', event => {
        if (!event.isPrimary || event.pointerType === 'mouse') return;
        start = { x: event.clientX, y: event.clientY, id: event.pointerId };
    });
    viewport.addEventListener('pointercancel', () => { start = null; });
    viewport.addEventListener('pointerup', event => {
        if (!start || start.id !== event.pointerId) return;
        const dx = event.clientX - start.x;
        const dy = event.clientY - start.y;
        start = null;
        if (Math.abs(dx) > Math.max(40, Math.abs(dy) * 1.5)) move(dx < 0 ? 1 : -1);
    });

    new IntersectionObserver(([entry]) => {
        viewport.classList.toggle('in-view', entry.isIntersecting);
    }).observe(viewport);

    nav.setAttribute('role', 'tablist');
    tabs.forEach((tab, index) => {
        tab.setAttribute('role', 'tab');
        tab.setAttribute('aria-controls', panels[index].id);
        panels[index].setAttribute('role', 'tabpanel');
        panels[index].setAttribute('aria-labelledby', tab.id);
        panels[index].tabIndex = 0;
        tab.addEventListener('click', event => {
            event.preventDefault();
            selectTab(index, true);
        });
        tab.addEventListener('keydown', event => {
            const next = {
                ArrowLeft: (index - 1 + tabs.length) % tabs.length,
                ArrowRight: (index + 1) % tabs.length,
                Home: 0,
                End: tabs.length - 1,
                ' ': index,
            }[event.key];
            if (next === undefined) return;
            event.preventDefault();
            const step = { ArrowLeft: -1, ArrowRight: 1 }[event.key];
            selectTab(next, true, step);
        });
    });
    window.addEventListener('hashchange', () => {
        const target = tabFromHash();
        if (target >= 0) selectTab(target);
    });
    selectTab(Math.max(0, tabFromHash()));
}
