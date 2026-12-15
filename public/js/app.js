// Futbol Menajerlik – aşamalı iyileştirme: her sayfa JavaScript olmadan da çalışır.
(function () {
    'use strict';

    // Mobile menu
    const toggle = document.querySelector('.nav-toggle');
    const nav = document.getElementById('main-nav');
    if (toggle && nav) {
        toggle.addEventListener('click', function () {
            const open = nav.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    // Confirmation for destructive forms (quick sell, reset, buy)
    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (form instanceof HTMLFormElement && form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });

    // Small DOM helper: text is always set with textContent, never innerHTML (no XSS).
    function el(tag, attrs, children) {
        const node = document.createElement(tag);
        Object.entries(attrs || {}).forEach(function ([key, value]) {
            if (key === 'text') { node.textContent = value; } else { node.setAttribute(key, value); }
        });
        (children || []).forEach(function (child) { node.appendChild(child); });
        return node;
    }

    function signed(n) { return (n > 0 ? '+' : '') + n; }

    const FORM_LABELS = { W: 'G', D: 'B', L: 'M' };

    // FR-23: league table refreshes from /api/standings every 10 seconds.
    const standings = document.getElementById('standings-table');
    if (standings) {
        const refresh = function () {
            fetch(standings.dataset.api, { headers: { Accept: 'application/json' } })
                .then(function (r) { return r.ok ? r.json() : Promise.reject(r.status); })
                .then(function (data) {
                    const body = standings.querySelector('tbody');
                    const highlighted = body.querySelector('tr.highlight a');
                    const highlightHref = highlighted ? highlighted.getAttribute('href') : null;
                    body.replaceChildren.apply(body, data.rows.map(function (row) {
                        const href = '/teams/' + row.team_id;
                        return el('tr', href === highlightHref ? { class: 'highlight' } : {}, [
                            el('td', { text: row.position }),
                            el('td', { class: 'left' }, [el('a', { href: href, text: row.team })]),
                            el('td', { text: row.played }),
                            el('td', { class: 'hide-sm', text: row.won }),
                            el('td', { class: 'hide-sm', text: row.drawn }),
                            el('td', { class: 'hide-sm', text: row.lost }),
                            el('td', { class: 'hide-sm', text: row.goals_for }),
                            el('td', { class: 'hide-sm', text: row.goals_against }),
                            el('td', { text: signed(row.goal_difference) }),
                            el('td', {}, [el('strong', { text: row.points })]),
                            el('td', { class: 'hide-sm form-cell' }, (row.form || []).map(function (r) {
                                return el('span', { class: 'form form-' + r, text: FORM_LABELS[r] || r });
                            })),
                        ]);
                    }));
                    const week = document.getElementById('standings-week');
                    if (week) { week.textContent = data.week; }
                })
                .catch(function () { /* keep the old table if the request fails */ });
        };
        setInterval(refresh, 10000);
    }

    // FR-24: market results update while typing (debounced) via /api/market.
    const form = document.getElementById('market-form');
    const table = document.getElementById('market-table');
    if (form && table) {
        let timer = null;
        let lastQuery = '';

        const buyForm = function (player) {
            const hidden = function (name, value) { return el('input', { type: 'hidden', name: name, value: value }); };
            const button = el('button', { class: 'btn btn-small', type: 'submit', text: 'Satın al' });
            if (!player.affordable) {
                button.disabled = true;
                button.title = 'Bütçe yetersiz';
            }
            const f = el('form', {
                method: 'post',
                action: '/transfers/' + player.id + '/buy',
                class: 'inline',
                'data-confirm': player.name + ', ' + player.price_label + ' karşılığında alınsın mı?',
            }, [
                hidden('_csrf', table.dataset.csrf),
                hidden('r_name', form.elements.name.value),
                hidden('r_position', form.elements.position.value),
                hidden('r_max_price', form.elements.max_price.value),
                hidden('r_sort', form.elements.sort.value),
                button,
            ]);
            return f;
        };

        const search = function () {
            const params = new URLSearchParams(new FormData(form));
            const query = params.toString();
            if (query === lastQuery) { return; }
            lastQuery = query;
            fetch(table.dataset.api + '?' + query, { headers: { Accept: 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data.errors) { return; }
                    const body = table.querySelector('tbody');
                    body.replaceChildren.apply(body, data.players.map(function (p) {
                        return el('tr', {}, [
                            el('td', {}, [el('span', { class: 'pos pos-' + p.position, text: p.position })]),
                            el('td', { class: 'left' }, [el('a', { href: p.url, text: p.name })]),
                            el('td', { class: 'hide-sm', text: p.age }),
                            el('td', { text: p.rating }),
                            el('td', { class: 'hide-sm left', text: p.club }),
                            el('td', { text: p.price_label }),
                            el('td', {}, data.can_buy ? [buyForm(p)] : []),
                        ]);
                    }));
                    document.getElementById('market-total').textContent = data.total;
                    const pager = document.getElementById('market-pager');
                    if (pager) { pager.replaceChildren(el('span', { text: 'Sayfa 1 / ' + data.pages + ' – sayfalar için Ara düğmesini kullanın' })); }
                })
                .catch(function () { /* the normal form submit still works */ });
        };

        // 'change' covers the select boxes (sort, position) in every browser.
        ['input', 'change'].forEach(function (type) { form.addEventListener(type, function () {
            clearTimeout(timer);
            timer = setTimeout(search, 300);
        }); });
    }
})();
