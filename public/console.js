const rail = document.querySelector('#rail');
const menuButton = document.querySelector('.bar [data-menu]');
const narrowScreen = window.matchMedia('(max-width: 850px)');
narrowScreen.addEventListener('change', () => {
    if (document.body.classList.contains('menu-open')) toggleMenu(false);
});
function toggleMenu(open) {
    document.querySelectorAll('body > .skip-link, body > .bar, body > main').forEach(element => {
        element.inert = open;
    });
    document.body.classList.toggle('menu-open', open);
    menuButton.setAttribute('aria-expanded', String(open));
    if (open) rail.querySelector('[data-menu]').focus();
    else if (narrowScreen.matches) menuButton.focus();
    else rail.querySelector('.brand').focus();
}
const profile = document.querySelector('.profile');
const finder = document.querySelector('#finder');
const search = finder.querySelector('input');
const normalize = value => value.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase().trim();

document.querySelectorAll('#rail nav a, .switch a').forEach(link => {
    if (link.pathname === location.pathname) link.setAttribute('aria-current', 'page');
});
document.addEventListener('click', event => {
    if (!profile?.contains(event.target)) profile?.removeAttribute('open');
    if (event.target.closest('[data-menu]')) toggleMenu(!document.body.classList.contains('menu-open'));
    else if (document.body.classList.contains('menu-open') && !rail.contains(event.target)) toggleMenu(false);
    if (event.target.closest('[data-close]')) event.target.closest('dialog').close();
});
function openSearch() {
    if (document.body.classList.contains('menu-open')) toggleMenu(false);
    finder.showModal();
    search.select();
}
document.querySelectorAll('[data-search]').forEach(button => button.addEventListener('click', openSearch));
document.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
        if (document.body.classList.contains('menu-open')) toggleMenu(false);
        if (profile?.open) {
            profile.open = false;
            profile.querySelector('summary').focus();
        }
    }
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k' && !document.querySelector('dialog[open]')) {
        event.preventDefault();
        openSearch();
    }
});
search.addEventListener('input', () => {
    finder.querySelectorAll('a').forEach(a => a.hidden = !normalize(a.textContent).includes(normalize(search.value)));
    finder.querySelector('p').hidden = !!finder.querySelector('a:not([hidden])');
});
search.addEventListener('keydown', event => {
    if (event.key === 'Enter') finder.querySelector('a:not([hidden])')?.click();
});

const filter = document.querySelector('[data-filter]');
const statusFilter = document.querySelector('[data-status]');
function filterRows() {
    document.querySelectorAll('[data-row]').forEach(row => {
        row.hidden = !normalize(row.textContent).includes(normalize(filter.value)) ||
            Boolean(statusFilter?.value && row.dataset.row !== statusFilter.value);
    });
    document.querySelector('[data-empty]').hidden = !!document.querySelector('[data-row]:not([hidden])');
}
filter?.addEventListener('input', filterRows);
statusFilter?.addEventListener('change', filterRows);
if (filter) filterRows();

document.querySelectorAll('[data-copy]').forEach(button => button.addEventListener('click', async () => {
    try {
        await navigator.clipboard.writeText(button.dataset.copy);
        button.textContent = document.documentElement.lang === 'en' ? 'Copied' : 'Copiado';
    } catch {
        button.textContent = document.documentElement.lang === 'en' ? 'Copy the value manually' : 'Copiá el valor manualmente';
    }
}));

function openRecord() {
    const target = document.getElementById(location.hash.slice(1));
    if (!target?.matches('.dns-target') || target.closest('dialog')) return;
    const dialog = document.createElement('dialog');
    dialog.setAttribute('aria-label', target.querySelector('h2').textContent);
    dialog.append(finder.querySelector('[data-close]').cloneNode(true));
    target.before(dialog);
    dialog.append(target);
    dialog.addEventListener('close', () => {
        dialog.replaceWith(target);
        if (location.hash === '#' + target.id) history.replaceState(null, '', location.pathname + location.search);
    });
    dialog.showModal();
}
window.addEventListener('hashchange', () => {
    document.querySelector('dialog[open]:not(#finder)')?.close();
    openRecord();
});
openRecord();

const recent = document.querySelector('#recent');
if (recent) {
    try {
        const key = 'hostino-recent-' + recent.dataset.user;
        const pages = JSON.parse(sessionStorage.getItem(key) || '[]');
        const path = location.pathname + (new URLSearchParams(location.search).has('zone') ? '?zone=' + encodeURIComponent(new URLSearchParams(location.search).get('zone')) : '');
        const others = pages.filter(page => page.path !== path && page.path.startsWith('/dashboard/')).slice(0, 4);
        for (const page of others) {
            const link = document.createElement('a');
            link.href = page.path;
            link.textContent = page.title;
            recent.querySelector('div').append(link);
        }
        recent.hidden = !others.length;
        const title = document.querySelector('main h1')?.textContent.trim() || document.title;
        sessionStorage.setItem(key, JSON.stringify([{title, path}, ...others]));
    } catch {
        recent.hidden = true;
    }
}
