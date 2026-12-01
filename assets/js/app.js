

// ── KalorienTracker – App-weite Hilfsfunktionen ──────────────────────────

// Bildschirmtastatur: iOS legt sie über fest positionierte Elemente, unten
// sitzende Sheets verschwinden darunter. Ihre Höhe kommt als --kb ins CSS.
if (window.visualViewport) {
    const vv = window.visualViewport;
    let kbVorher = 0;
    const kbSetzen = () => {
        const roh = Math.max(0, Math.round(window.innerHeight - vv.height - vv.offsetTop));
        const kb = roh > 80 ? roh : 0;
        document.documentElement.style.setProperty('--kb', kb + 'px');
        // Sheet ist geschrumpft: fokussiertes Feld im Sheet wieder sichtbar machen
        if (kb > kbVorher) {
            const f = document.activeElement;
            if (f && f.matches('input, textarea, select') && f.closest('.sheet, .pf-card')) {
                requestAnimationFrame(() => f.scrollIntoView({ block: 'nearest' }));
            }
        }
        kbVorher = kb;
    };
    vv.addEventListener('resize', kbSetzen);
    vv.addEventListener('scroll', kbSetzen);
}

// Heutiges Datum (YYYY-MM-DD) in lokaler Zeit. Nicht toISOString() nehmen:
// das ist UTC, Einträge zwischen 0 und 2 Uhr landeten sonst am Vortag.
function heuteISO() {
    const d = new Date(), pad = n => String(n).padStart(2, '0');
    return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
}
function morgenISO() {
    const d = new Date(), pad = n => String(n).padStart(2, '0');
    d.setDate(d.getDate() + 1);
    return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
}

// ── Buchungstag (Erfassen, Gerichte): Umschalter „Heute | Morgen“ ─────────
// Der Umschalter (#tagSeg, renderTagSwitch() in ui.php) entscheidet, auf
// welchen Tag Einträge gebucht werden: heute, morgen (vorplanen) oder – aus
// der Tagesansicht eines anderen Tages – genau diesen (nachtragen). Der
// Zustand steht in der URL (?tag=morgen bzw. ?datum=…) – so überlebt er ein
// Neuladen, ein normaler Aufruf von „Erfassen“ startet aber immer bei „Heute“.
function buchungsTag() {
    return document.getElementById('tagSeg')?.dataset.tag || 'heute';
}
function istMorgen() { return buchungsTag() === 'morgen'; }
function buchungsDatum() {
    const t = buchungsTag();
    // heute/morgen erst beim Buchen bestimmen – die Seite kann über Mitternacht offen sein
    if (t === 'heute')  return heuteISO();
    if (t === 'morgen') return morgenISO();
    return document.querySelector('#tagSeg [data-tag="datum"]').dataset.datum;
}
// URL-Parameter für den gewählten Tag (für Links und die eigene Adresse)
function tagParams(u) {
    u.searchParams.delete('tag'); u.searchParams.delete('datum');
    const t = buchungsTag();
    if (t === 'morgen') u.searchParams.set('tag', 'morgen');
    if (t === 'datum')  u.searchParams.set('datum', buchungsDatum());
    return u.pathname + u.search + u.hash;
}
// Tagesansicht zum Buchungstag – bei „Morgen“ direkt zur Planungskarte
function buchungsZiel() {
    const t = buchungsTag();
    return t === 'morgen' ? '/index.php#morgen'
         : t === 'datum'  ? '/index.php?datum=' + buchungsDatum() : '/index.php';
}
// Nach dem Eintragen zurück zur Tagesansicht
function nachBuchung(ms = 900) {
    const ziel = buchungsZiel();
    setTimeout(() => { location.href = ziel; }, ms);
}

// ── Nach dem Buchen: gebucht({ text, kcal, ids, rest }) ──────────────────
// Seiten mit body[data-bleiben="1"] (Erfassen) bleiben stehen und zeigen eine
// Leiste über der Navigation: „✓ Name · 150 kcal · danach 1.234 übrig“ mit
// „Rückgängig“ (löscht ids) und „Zu Heute“. Sonst wie bisher Toast + Sprung.
// Events: kt:gebucht nach jeder Buchung, kt:rueckgaengig nach erfolgreichem
// Rückgängig – detail jeweils { ids, kcal }.
let buchStrip = null;
function gebucht({ text = '', kcal = 0, ids = [], rest = null } = {}) {
    ids = [].concat(ids || []).map(Number).filter(Boolean);
    const detail = { ids, kcal };
    document.dispatchEvent(new CustomEvent('kt:gebucht', { detail }));
    if (document.body.dataset.bleiben !== '1') {
        if (typeof showToast === 'function') showToast(buchungsToast());
        nachBuchung();
        return;
    }
    const s = buchStripEl(), t = buchungsTag();
    const zahl = n => Math.round(n).toLocaleString('de-DE');
    const tag = t === 'morgen' ? 'morgen'
              : t === 'datum' ? new Date(buchungsDatum() + 'T12:00').toLocaleDateString('de-DE', { day: 'numeric', month: 'numeric' }) : '';
    s.name.textContent = text || 'Eingetragen';
    s.meta.textContent = zahl(kcal) + ' kcal' + (tag ? ' · ' + tag : '');
    s.rest.textContent = '';
    s.rest.classList.remove('drueber');
    if (typeof rest === 'number' && isFinite(rest)) {
        s.rest.textContent = ' · danach ' + (rest < 0 ? zahl(-rest) + ' drüber' : zahl(rest) + ' übrig');
        s.rest.classList.toggle('drueber', rest < 0);
    }
    s.icon.className = 'bi bi-check2';
    s.undo.hidden = !ids.length; s.undo.disabled = false;
    s.heute.hidden = false; s.heute.href = buchungsZiel();
    // Linktext passend zum Buchungstag: Heute / Morgen (Plan auf Heute) / der nachgetragene Tag
    const bt = buchungsTag();
    s.heute.firstChild.textContent = bt === 'morgen' ? 'Zu Morgen ' : bt === 'datum' ? 'Zum Tag ' : 'Zu Heute ';
    s.lauf = { ids, kcal };
    buchStripZeigen(6000, 'Eingetragen: ' + s.name.textContent + ', ' + s.meta.textContent + s.rest.textContent);
}

function buchStripEl() {
    if (buchStrip) return buchStrip;
    const el = document.createElement('div');
    el.className = 'buch-strip'; el.hidden = true;
    el.innerHTML = '<p class="buch-strip__text" tabindex="-1"><i class="bi bi-check2" aria-hidden="true"></i><b></b></p>'
        + '<div class="buch-strip__row"><p class="buch-strip__meta"><span></span><span class="buch-strip__rest"></span></p>'
        + '<button type="button" class="buch-strip__undo">Rückgängig</button>'
        + '<a class="buch-strip__heute" href="/index.php">Zu Heute <i class="bi bi-chevron-right" aria-hidden="true"></i></a></div>';
    // Vorlesen über eine eigene, immer vorhandene Live-Region – eine frisch
    // eingeblendete Leiste wird von VoiceOver sonst oft verschluckt
    const live = document.createElement('div');
    live.className = 'visually-hidden buch-live'; live.setAttribute('role', 'status'); live.setAttribute('aria-live', 'polite');
    document.body.append(el, live);
    buchStrip = { el, live, text: el.querySelector('.buch-strip__text'), icon: el.querySelector('.buch-strip__text i'),
        name: el.querySelector('b'), meta: el.querySelector('.buch-strip__meta > span'), rest: el.querySelector('.buch-strip__rest'),
        undo: el.querySelector('.buch-strip__undo'), heute: el.querySelector('.buch-strip__heute'), timer: 0 };
    buchStrip.undo.addEventListener('click', buchRueckgaengig);
    // Solange man in der Leiste ist (Fokus/Zeiger), läuft die Zeit nicht ab
    const halt = () => clearTimeout(buchStrip.timer);
    const weiter = () => { if (!el.hidden) buchStripZeigen(4000); };
    el.addEventListener('focusin', halt);
    el.addEventListener('focusout', e => { if (!el.contains(e.relatedTarget)) weiter(); });
    el.addEventListener('pointerenter', halt);
    el.addEventListener('pointerleave', weiter);
    return buchStrip;
}

function buchStripZeigen(ms, ansage) {
    const s = buchStrip;
    clearTimeout(s.timer);
    if (ansage) { s.live.textContent = ''; setTimeout(() => { s.live.textContent = ansage; }, 60); }
    if (s.el.hidden) {
        s.el.hidden = false;
        if (!wenigBewegung()) { s.el.classList.remove('rein'); void s.el.offsetWidth; s.el.classList.add('rein'); }
    }
    s.timer = setTimeout(() => {
        if (s.el.contains(document.activeElement)) document.activeElement.blur();
        s.el.hidden = true;
    }, ms);
}

async function buchRueckgaengig() {
    const s = buchStrip, lauf = s.lauf;
    if (!lauf || !lauf.ids.length) return;
    s.undo.disabled = true;
    clearTimeout(s.timer);
    try {
        const res = await loescheEintraege(lauf.ids);
        const fehler = res.find(d => !d.ok);
        if (fehler) throw new Error(fehler.error || 'Unbekannt');
    } catch (e) {
        s.undo.disabled = false;
        s.rest.textContent = ' · Rückgängig fehlgeschlagen';
        buchStripZeigen(6000, 'Rückgängig fehlgeschlagen');
        return;
    }
    s.lauf = null;
    const fokus = s.el.contains(document.activeElement);
    s.icon.className = 'bi bi-arrow-counterclockwise';
    s.meta.textContent = s.name.textContent + ' entfernt';
    s.name.textContent = 'Rückgängig gemacht';
    s.rest.textContent = '';
    s.undo.hidden = true; s.heute.hidden = true;
    if (fokus) s.text.focus();
    document.dispatchEvent(new CustomEvent('kt:rueckgaengig', { detail: { ids: lauf.ids, kcal: lauf.kcal } }));
    buchStripZeigen(2500, 'Rückgängig gemacht');
}
function buchungsToast(text = '✓ Eingetragen!') {
    const t = buchungsTag();
    return t === 'morgen' ? '✓ Für morgen eingetragen' : t === 'datum' ? '✓ Nachgetragen' : text;
}
function setBuchungsTag(tag) {
    const seg = document.getElementById('tagSeg');
    if (!seg) return;
    seg.dataset.tag = tag;
    let hint = '';
    seg.querySelectorAll('[data-tag]').forEach(b => {
        const on = b.dataset.tag === tag;
        b.classList.toggle('active', on);
        b.setAttribute('aria-selected', on ? 'true' : 'false');
        if (on) hint = b.dataset.hint;
    });
    const h = document.getElementById('tagHint');
    if (h) { h.innerHTML = hint; h.toggleAttribute('hidden', !hint); }
    const label = tag === 'morgen' ? 'Morgen eintragen' : tag === 'datum' ? 'Nachtragen' : 'Heute eintragen';
    document.querySelectorAll('.tag-label').forEach(el => { el.textContent = label; });
    // Links zu Erfassen/Gerichte nehmen den Tag mit
    document.querySelectorAll('a[data-tag-link]').forEach(a => { a.href = tagParams(new URL(a.href, location.href)); });
    history.replaceState(history.state, '', tagParams(new URL(location.href)));
}
document.addEventListener('DOMContentLoaded', () => {
    const seg = document.getElementById('tagSeg');
    if (!seg) return;
    seg.querySelectorAll('[data-tag]').forEach(b => b.addEventListener('click', () => setBuchungsTag(b.dataset.tag)));
    setBuchungsTag(seg.dataset.tag);
});

document.addEventListener('click', (e) => {
    const btn = e.target.closest('button, a.scan-btn');
    if (btn && !btn.dataset.noBlock) {
        btn.style.opacity = '0.7';
        setTimeout(() => btn.style.opacity = '', 300);
    }
});

let lastTouch = 0;

// ── Swipe-to-reveal ───────────────────────────────────────────────────────

let activeSwipeItem = null;

// Versteckte Aktionen (Bearbeiten/Löschen) sind für Tastatur und Screenreader
// unerreichbar, solange die Zeile zu ist – sonst landet Tab in unsichtbaren Knöpfen.
function syncSwipeInert(item) {
    const a = item.querySelector(':scope > .swipe-entry__actions');
    if (!a) return;
    const zu = !item.classList.contains('open');
    a.toggleAttribute('inert', zu);
    if (zu) a.setAttribute('aria-hidden', 'true'); else a.removeAttribute('aria-hidden');
}
function setSwipeOpen(item, on) {
    if (on) closeAllSwipes(item);
    item.classList.toggle('open', on);
    syncSwipeInert(item);
    activeSwipeItem = on ? item : (activeSwipeItem === item ? null : activeSwipeItem);
}

function closeAllSwipes(except) {
    document.querySelectorAll('.swipe-entry.open').forEach(el => {
        if (el !== except) { el.classList.remove('open'); syncSwipeInert(el); }
    });
    if (activeSwipeItem && activeSwipeItem !== except) activeSwipeItem = null;
}

// Fängt auch fremde Öffnen/Schließen-Wege (z.B. eigene Swipe-Logik in
// gerichte.php) und nachträglich eingefügte Zeilen ab
new MutationObserver(muts => muts.forEach(m => {
    if (m.type === 'attributes') {
        if (m.target.classList.contains('swipe-entry')) syncSwipeInert(m.target);
    } else m.addedNodes.forEach(n => {
        if (n.nodeType !== 1) return;
        if (n.matches('.swipe-entry')) syncSwipeInert(n);
        n.querySelectorAll('.swipe-entry').forEach(syncSwipeInert);
    });
})).observe(document.body, { subtree: true, childList: true, attributes: true, attributeFilter: ['class'] });

function initSwipeEntries() {
    document.querySelectorAll('.swipe-entry').forEach(item => {
        if (item.dataset.swipeInit) return;
        item.dataset.swipeInit = '1';
        syncSwipeInert(item);
        // Tipp-zum-Bearbeiten-Zeilen per Tastatur erreichbar (Enter/Leertaste, s.u.)
        // Per Tastatur erreichbar: mit Bearbeiten als Knopf, sonst (Schnell-Einträge) für Entf
        const row = item.querySelector(':scope > .swipe-entry__content');
        if (row) { row.tabIndex = 0; if (row.dataset.editId) row.setAttribute('role', 'button'); }

        let startX = 0, startY = 0, wasSwiping = false;
        const THRESHOLD = 40;

        item.addEventListener('touchstart', e => {
            startX = e.touches[0].clientX;
            startY = e.touches[0].clientY;
            wasSwiping = false;
        }, { passive: true });

        item.addEventListener('touchmove', e => {
            const dx = e.touches[0].clientX - startX;
            const dy = Math.abs(e.touches[0].clientY - startY);
            if (Math.abs(dx) > dy && Math.abs(dx) > 8) {
                wasSwiping = true;
                e.preventDefault();
            }
        }, { passive: false });

        item.addEventListener('touchend', e => {
            const dx = e.changedTouches[0].clientX - startX;
            if (wasSwiping) {
                if (dx < -THRESHOLD) setSwipeOpen(item, true);
                else if (dx > THRESHOLD) setSwipeOpen(item, false);
            }
            wasSwiping = false;
        }, { passive: true });

        const editBtn = item.querySelector('.swipe-action-edit');
        const delBtn  = item.querySelector('.swipe-action-delete');

        if (editBtn) {
            editBtn.addEventListener('touchend', e => {
                if (wasSwiping) return;
                e.preventDefault();
                e.stopPropagation();
                const d = editBtn.dataset;
                openEditModal(parseInt(d.entryId), d.entryName, parseFloat(d.mengeG), parseFloat(d.kcal100g));
            }, { passive: false });
            editBtn.addEventListener('click', e => {
                e.stopPropagation();
                const d = editBtn.dataset;
                openEditModal(parseInt(d.entryId), d.entryName, parseFloat(d.mengeG), parseFloat(d.kcal100g));
            });
        }

        if (delBtn) {
            delBtn.addEventListener('touchend', e => {
                if (wasSwiping) return;
                e.preventDefault();
                e.stopPropagation();
                deleteEntryGlobal(entryIds(delBtn), item);
            }, { passive: false });
            delBtn.addEventListener('click', e => {
                e.stopPropagation();
                deleteEntryGlobal(entryIds(delBtn), item);
            });
        }
    });

    document.addEventListener('touchstart', e => {
        if (!e.target.closest('.swipe-entry')) closeAllSwipes();
    }, { passive: true });
}

// ── Bearbeiten-Modal ──────────────────────────────────────────────────────

function openEditModal(id, name, mengeG, kcal100g) {
    const modal = document.getElementById('editEntryModal');
    modal.dataset.entryId  = id;
    modal.dataset.kcal100g = kcal100g || 0;
    document.getElementById('editEntryName').textContent = name;
    document.getElementById('editMengeInput').value      = mengeG;
    updateEditPreview();
    modal.style.display = 'flex';
    document.getElementById('editMengeInput').dispatchEvent(new Event('input'));
}

function closeEditModal() {
    const modal = document.getElementById('editEntryModal');
    if (modal) modal.style.display = 'none';
    closeAllSwipes();
}

function updateEditPreview() {
    const kcal100g = parseFloat(document.getElementById('editEntryModal')?.dataset.kcal100g) || 0;
    const menge    = parseFloat(document.getElementById('editMengeInput')?.value) || 0;
    const el       = document.getElementById('editKcalPreview');
    if (el) el.textContent = kcal100g > 0 ? Math.round(kcal100g * menge / 100) : '–';
}

async function saveEditEntry() {
    const modal = document.getElementById('editEntryModal');
    const id    = parseInt(modal?.dataset.entryId);
    const menge = parseFloat(document.getElementById('editMengeInput').value);
    if (!id || !menge || menge <= 0) return;
    try {
        const r = await fetch('/api/entry.php', {
            method: 'PUT',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify({ id, menge_g: menge }),
        });
        const d = await r.json();
        if (d.ok) { closeEditModal(); location.reload(); }
        else alert('Fehler: ' + (d.error || 'Unbekannt'));
    } catch(e) { alert('Verbindungsfehler'); }
}

// data-entry-ids="1,2,3" (z.B. ein vorgeplantes Gericht) oder data-entry-id
function entryIds(btn) {
    return (btn.dataset.entryIds || btn.dataset.entryId).split(',').map(Number);
}

// Löschen mit „Rückgängig“: Zeile sofort ausblenden, Toast ~5 s zeigen und erst
// danach wirklich löschen. Verlässt man die Seite vorher, geht der Request per
// keepalive raus. Ohne Toast-Markup (andere Seiten) wie bisher mit Rückfrage.
let pendingDelete = null, nachLoeschenLaden = false;
const wenigBewegung = () => matchMedia('(prefers-reduced-motion: reduce)').matches;

// Mahlzeiten-Einträge (Heute, Verlauf …): ids aus api/entry.php
function deleteEntryGlobal(ids, row) {
    ids = [].concat(ids);
    loeschenMitRueckgaengig({
        rows:  [row, ...ids.map(id => document.getElementById('entry-' + id))],
        text:  ids.length > 1 ? ids.length + ' Einträge gelöscht' : 'Eintrag gelöscht',
        frage: ids.length > 1 ? ids.length + ' Einträge löschen?' : 'Eintrag löschen?',
        loeschen: keepalive => loescheEintraege(ids, keepalive),
    });
}

// Allgemein: loeschen(keepalive) liefert ein Promise auf [{ ok, error }, …].
// fertig() läuft nach erfolgreichem Löschen; ohne fertig wird die Seite neu
// geladen (sobald kein weiteres Löschen mehr auf „Rückgängig“ wartet).
function loeschenMitRueckgaengig({ rows = [], text = 'Eintrag gelöscht', frage = 'Eintrag löschen?', loeschen, fertig = null }) {
    const toastEl = document.getElementById('toast'), msg = document.getElementById('toastMsg');
    if (!toastEl || !msg || !window.bootstrap) {
        if (confirm(frage)) commitDelete({ rows: [], loeschen, fertig });
        return;
    }
    if (pendingDelete) commitDelete(pendingDelete);   // vorheriges Löschen sofort abschicken
    rows = [...new Set(rows)].filter(Boolean);
    const fokus = rows.some(r => r.contains(document.activeElement));
    closeAllSwipes();
    rows.forEach(r => { r.hidden = true; });
    const p = { rows, fokus, loeschen, fertig };
    p.timer = setTimeout(() => { commitDelete(p); p.toast.hide(); }, 5000);
    pendingDelete = p;

    const txt = document.createElement('span');
    txt.textContent = text;
    const btn = document.createElement('button');
    btn.type = 'button'; btn.className = 'btn-link-muted'; btn.style.color = 'var(--accent)';
    btn.textContent = 'Rückgängig';
    btn.addEventListener('click', () => undoDelete(p));
    msg.replaceChildren(txt, btn);
    msg.classList.add('d-flex', 'align-items-center', 'justify-content-between', 'gap-2', 'py-1');
    bootstrap.Toast.getInstance(toastEl)?.dispose();
    p.toast = new bootstrap.Toast(toastEl, { autohide: false, animation: !wenigBewegung() });
    // Schließen-Kreuz am Toast = Löschen bestätigen
    toastEl.addEventListener('hidden.bs.toast', () => { if (pendingDelete === p) commitDelete(p); }, { once: true });
    p.toast.show();
    if (fokus) btn.focus();
}

function undoDelete(p) {
    if (p.done) return;
    p.done = true;
    clearTimeout(p.timer);
    if (pendingDelete === p) pendingDelete = null;
    p.rows.forEach(r => { r.hidden = false; });
    p.toast?.hide();
    if (p.fokus) p.rows[0]?.querySelector('.swipe-entry__content[tabindex], .mini-swipe__row[tabindex]')?.focus();
    if (nachLoeschenLaden) location.reload();   // ein früheres Löschen ist schon durch
}

function commitDelete(p, keepalive = false) {
    if (p.done) return;
    p.done = true;
    clearTimeout(p.timer);
    if (pendingDelete === p) pendingDelete = null;
    const zurueck = text => { p.rows.forEach(r => { r.hidden = false; }); if (!keepalive) alert(text); };
    p.loeschen(keepalive).then(res => {
        const fehler = [].concat(res).find(d => !d || !d.ok);
        if (fehler) return zurueck('Fehler: ' + (fehler?.error || 'Unbekannt'));
        p.rows.forEach(r => r.remove());
        if (p.fertig) { if (!keepalive) p.fertig(); return; }
        // Neu laden erst, wenn kein weiteres Löschen mehr auf „Rückgängig“ wartet
        if (keepalive || pendingDelete) nachLoeschenLaden = true;
        else setTimeout(() => location.reload(), 400);
    }).catch(() => zurueck('Verbindungsfehler'));
}

// Einträge löschen (api/entry.php DELETE) – parallel statt nacheinander:
// beim Verlassen der Seite müssen alle Requests sofort raus
function loescheEintraege(ids, keepalive = false) {
    return Promise.all([].concat(ids).map(id => fetch('/api/entry.php', {
        method: 'DELETE',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({ id }),
        keepalive,
    }).then(r => r.json())));
}

window.addEventListener('pagehide', () => { if (pendingDelete) commitDelete(pendingDelete, true); });
document.addEventListener('visibilitychange', () => {
    if (document.hidden) { if (pendingDelete) commitDelete(pendingDelete, true); }
    else if (nachLoeschenLaden && !pendingDelete) location.reload();
});

// ── Portionswahl-Toggle ──────────────────────────────────────────────────

function setupPortionToggle(portionG, mengeInputId) {
    const toggleWrap   = document.getElementById('portionToggleWrap');
    if (!toggleWrap) return;
    const btnGramm     = document.getElementById('toggleGramm');
    const btnPortion   = document.getElementById('togglePortion');
    const portionInput = document.getElementById('portionSizeInput');
    const mengeInput   = document.getElementById(mengeInputId);
    toggleWrap.style.display = 'flex';
    if (portionInput) { portionInput.value = ''; portionInput.style.display = 'none'; }

    let mode = 'gramm';

    function getPortionSize() {
        if (portionG && portionG > 0) return portionG;
        return portionInput ? (parseFloat(portionInput.value) || 0) : 0;
    }

    // Im Portion-Modus enthält das Mengenfeld die Anzahl Portionen,
    // gebucht wird immer in Gramm.
    function getMengeG() {
        const val = parseFloat(mengeInput.value) || 0;
        return mode === 'portion' ? val * getPortionSize() : val;
    }

    async function savePortionIfNeeded(produktId, size) {
        if (!produktId || !size || size <= 0) return;
        if (portionG && portionG > 0) return;
        try {
            await fetch('/api/produkt_save.php', {
                method: 'PATCH',
                headers: {'Content-Type':'application/json'},
                body: JSON.stringify({ produkt_id: produktId, portion_g: size }),
            });
        } catch(e) {}
    }

    window._pfPortionMode = () => mode;
    window._getMengeG = getMengeG;
    window._getAndSavePortion = async (produktId) => {
        if (mode !== 'portion') return 0;
        const size = getPortionSize();
        await savePortionIfNeeded(produktId, size);
        return size;
    };

    function updatePortionLabel() {
        const ps = getPortionSize();
        btnPortion.textContent = ps > 0 ? `Portionen (${Number(ps).toLocaleString('de-DE')} g)` : 'Portionen';
    }

    function setMode(newMode) {
        const bisherG = getMengeG();
        mode = newMode;
        const isPortion = mode === 'portion';
        btnPortion.classList.toggle('active', isPortion);
        btnGramm.classList.toggle('active', !isPortion);

        const chipsG = document.getElementById('pfQuickChips');
        const chipsP = document.getElementById('pfQuickChipsPortion');
        const unit   = document.getElementById('mengeUnitLabel');
        if (chipsG) chipsG.style.display = isPortion ? 'none' : 'flex';
        if (chipsP) chipsP.style.display = isPortion ? 'flex' : 'none';
        if (unit)   unit.textContent = isPortion ? 'Portion(en)' : 'g';

        if (isPortion) {
            mengeInput.min = 0.5; mengeInput.max = 50; mengeInput.step = 0.5;
            mengeInput.value = 1;
            if ((!portionG || portionG <= 0) && portionInput) {
                portionInput.style.display = 'block';
                portionInput.focus();
            }
        } else {
            mengeInput.min = 1; mengeInput.max = 5000; mengeInput.step = 1;
            // Beim Zurückwechseln die bisher gewählte Menge in Gramm übernehmen
            mengeInput.value = bisherG > 0 ? Math.round(bisherG * 10) / 10 : 100;
            if (portionInput) portionInput.style.display = 'none';
        }
        mengeInput.dispatchEvent(new Event('input'));
    }

    if (portionInput) {
        portionInput.oninput = () => {
            updatePortionLabel();
            mengeInput.dispatchEvent(new Event('input'));
        };
    }

    updatePortionLabel();
    btnGramm.onclick   = () => setMode('gramm');
    btnPortion.onclick = () => setMode('portion');
    setMode('gramm');
}

// ── Lineal-Slider für Mengenfelder ───────────────────────────────────────
// Markup: <div class="ruler" data-ruler-for="<input-id>"></div>
// Das Lineal liest min/max/step direkt vom Input (und baut sich neu, wenn
// z.B. setupPortionToggle() sie ändert). Wischen setzt input.value und
// feuert 'input' – bestehende Handler (kcal-Vorschau) laufen unverändert.
// Werte außerhalb des Lineal-Bereichs (z.B. 1500 g getippt) bleiben
// erhalten: der Wert wird nur bei aktiver Nutzer-Geste vom Lineal gesetzt.
function initRuler(el) {
    const input = document.getElementById(el.dataset.rulerFor);
    if (!input || el.dataset.rulerInit) return;
    el.dataset.rulerInit = '1';
    el.innerHTML = '<div class="ruler__scroll"><div class="ruler__track" style="display:flex;height:100%;">' +
        '<div style="flex:none;width:50%;"></div><div class="ruler__ticks" style="flex:none;position:relative;height:100%;"></div>' +
        '<div style="flex:none;width:50%;"></div></div></div><div class="ruler__needle"></div>';
    const sc    = el.querySelector('.ruler__scroll');
    const ticks = el.querySelector('.ruler__ticks');
    let cfg = null, userActive = false, endTimer = 0, programmatic = false;

    function build() {
        const st     = parseFloat(input.step) || 1;
        // Feine Skala nur für Portionsschritte (½), nicht für Gramm-Felder mit step=0.1
        const fine   = st >= 0.25 && st < 1;
        const step   = fine ? st : 5;
        const min    = Math.max(0, parseFloat(input.min) || 0);
        const maxIn  = parseFloat(input.max) || 1000;
        const max    = Math.min(maxIn, fine ? 10 : 1000);
        const start  = 0;
        const px     = fine ? 18 : 8;
        const major  = fine ? Math.round(1 / step) : 10;
        const n      = Math.round((max - start) / step);
        cfg = { step, start, min, max, px, fine };
        let html = '';
        for (let i = 0; i <= n; i++) {
            const v = start + i * step;
            const cls = i % major === 0 ? ' major' : (i % (major / 2) === 0 ? ' mid' : '');
            html += `<span class="ruler__tick${cls}" style="left:${i * px}px"></span>`;
            if (i % major === 0) html += `<span class="ruler__lab" style="left:${i * px}px">${fine ? v.toLocaleString('de-DE') : v}</span>`;
        }
        ticks.style.width = (n * px) + 'px';
        ticks.innerHTML = html;
        sync();
    }

    function sync() {
        if (!cfg || userActive) return;
        const v = parseFloat(String(input.value).replace(',', '.')) || 0;
        const x = (Math.min(Math.max(v, cfg.start), cfg.max) - cfg.start) / cfg.step * cfg.px;
        programmatic = true;
        sc.scrollLeft = x;
        requestAnimationFrame(() => { programmatic = false; });
    }

    function valueFromScroll() {
        const raw = cfg.start + Math.round(sc.scrollLeft / cfg.px) * cfg.step;
        return Math.min(Math.max(raw, cfg.min || cfg.step), cfg.max);
    }

    sc.addEventListener('scroll', () => {
        if (programmatic || !userActive || !cfg) return;
        const v = valueFromScroll();
        const r = Math.round(v * 10) / 10;
        if (parseFloat(input.value) !== r) {
            input.value = r;
            input.dispatchEvent(new Event('input', { bubbles: true }));
        }
        clearTimeout(endTimer);
        endTimer = setTimeout(() => { userActive = false; sync(); }, 160);
    }, { passive: true });

    ['touchstart', 'pointerdown', 'wheel'].forEach(ev =>
        sc.addEventListener(ev, () => { userActive = true; }, { passive: true }));

    // Maus-Ziehen (Desktop)
    let dragX = null, dragLeft = 0;
    sc.addEventListener('pointerdown', e => {
        if (e.pointerType !== 'mouse') return;
        dragX = e.clientX; dragLeft = sc.scrollLeft; sc.setPointerCapture(e.pointerId);
    });
    sc.addEventListener('pointermove', e => { if (dragX !== null) sc.scrollLeft = dragLeft - (e.clientX - dragX); });
    sc.addEventListener('pointerup',   () => { dragX = null; });

    input.addEventListener('input', () => { if (!userActive) sync(); });
    new MutationObserver(build).observe(input, { attributes: true, attributeFilter: ['min', 'max', 'step'] });
    if (window.ResizeObserver) new ResizeObserver(() => sync()).observe(el);
    build();
}

function initRulers(root) {
    (root || document).querySelectorAll('.ruler[data-ruler-for]').forEach(initRuler);
}

// ── Tipp auf Zeitleisten-Eintrag öffnet „Bearbeiten“ ─────────────────────
document.addEventListener('click', e => {
    const row = e.target.closest('[data-edit-id]');
    if (!row || e.target.closest('.swipe-entry__actions')) return;
    const sw = row.closest('.swipe-entry');
    if (sw && sw.classList.contains('open')) { setSwipeOpen(sw, false); return; }
    const d = row.dataset;
    openEditModal(parseInt(d.editId), d.editName, parseFloat(d.editMenge), parseFloat(d.editKcal100g));
});

// Tastatur: Enter/Leertaste = Tippen, Entf/Rücktaste öffnet die Aktionen,
// Escape schließt sie wieder und springt zurück auf die Zeile
document.addEventListener('keydown', e => {
    if (e.altKey || e.ctrlKey || e.metaKey) return;
    const row = e.target.matches?.('.swipe-entry__content') ? e.target : null;
    if (row && row.dataset.editId && (e.key === 'Enter' || e.key === ' ')) {
        e.preventDefault();
        row.click();
        const m = document.getElementById('editEntryModal');
        if (m && m.style.display === 'flex') document.getElementById('editMengeInput')?.focus();
    } else if (row && (e.key === 'Delete' || e.key === 'Backspace')) {
        const sw = row.closest('.swipe-entry');
        if (!sw) return;
        e.preventDefault();
        setSwipeOpen(sw, true);
        sw.querySelector('.swipe-action-delete')?.focus();
    } else if (e.key === 'Escape') {
        const sw = e.target.closest?.('.swipe-entry.open');
        if (!sw) return;
        setSwipeOpen(sw, false);
        sw.querySelector('.swipe-entry__content')?.focus();
    }
});

// ── Auto-Init ─────────────────────────────────────────────────────────────
initSwipeEntries();
initRulers();

// ── Info-Tooltips ─────────────────────────────────────────────────────────
// Knopf .kt-info-btn + Geschwister .kt-tooltip. Der Knopf bekommt
// aria-expanded/aria-controls (auch für später eingefügte Tooltips beim
// ersten Klick), Esc schließt und setzt den Fokus zurück auf den Knopf.
let infoTipNr = 0;
function infoTipVerbinden(btn) {
    const tip = btn.parentElement?.querySelector('.kt-tooltip');
    if (!tip) return null;
    if (!tip.id) tip.id = 'ktTip' + (++infoTipNr);
    btn.setAttribute('aria-controls', tip.id);
    if (!btn.hasAttribute('aria-expanded')) btn.setAttribute('aria-expanded', 'false');
    return tip;
}
function infoTipsSchliessen() {
    document.querySelectorAll('.kt-tooltip.open').forEach(t => {
        t.classList.remove('open');
        const b = t.parentElement.querySelector('.kt-info-btn');
        if (b) { b.classList.remove('open'); b.setAttribute('aria-expanded', 'false'); }
    });
}
document.querySelectorAll('.kt-info-btn').forEach(infoTipVerbinden);

document.addEventListener('click', function(e) {
    const btn = e.target.closest('.kt-info-btn');
    if (btn) {
        e.stopPropagation();
        const tooltip = infoTipVerbinden(btn);
        if (!tooltip) return;
        const isOpen = tooltip.classList.contains('open');
        infoTipsSchliessen();
        if (!isOpen) {
            tooltip.classList.add('open');
            btn.classList.add('open');
            btn.setAttribute('aria-expanded', 'true');
        }
        return;
    }
    // Außerhalb → alle schließen
    if (!e.target.closest('.kt-tooltip')) infoTipsSchliessen();
});
document.addEventListener('keydown', e => {
    if (e.key !== 'Escape') return;
    const offen = document.querySelector('.kt-tooltip.open');
    if (!offen) return;
    const btn = offen.parentElement.querySelector('.kt-info-btn');
    e.stopPropagation();   // nur den Tooltip schließen, nicht auch ein offenes Sheet
    infoTipsSchliessen();
    if (btn && (offen.contains(document.activeElement) || btn === document.activeElement)) btn.focus();
}, true);

// ─── Aktiv-Refresh ohne Reload (Ring + Makros neu holen bei Foreground) ──────
const kcalRingWrap = document.getElementById('kcalRingWrap');

async function refreshHeute() {
    try {
        const r = await fetch(location.pathname + location.search, { cache: 'no-store' });
        const html = await r.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');
        ['kcalRingWrap', 'makroCard', 'weekStrip'].forEach(id => {
            const neu = doc.getElementById(id);
            const alt = document.getElementById(id);
            if (neu && alt) alt.replaceWith(neu);
        });
    } catch (e) { console.error('refreshHeute fehlgeschlagen', e); }
}

// Leichter Check: nur total_kcal von heute abfragen, kein voller HTML-Fetch
async function checkAktivKcal() {
    if (!kcalRingWrap) return;
    try {
        const r = await fetch('/api/activity.php?datum=' + (kcalRingWrap.dataset.datum || heuteISO()), { cache: 'no-store' });
        const d = await r.json();
        if (!d.ok) return;
        const aktuell = parseInt(kcalRingWrap.dataset.aktivKcal || '0', 10);
        if (d.total_kcal !== aktuell) refreshHeute();
    } catch (e) { /* still, egal – nächster Poll versucht's wieder */ }
}

if (kcalRingWrap) {
    // App-Relaunch / Tab-Wechsel: sofort prüfen
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) checkAktivKcal();
    });
    window.addEventListener('pageshow', () => checkAktivKcal());
    window.addEventListener('focus', () => checkAktivKcal());

    // Fallback-Poll: alle 5s solange Seite sichtbar ist (deckt iOS-PWA-Fälle ab,
    // in denen kein Lifecycle-Event feuert)
    setInterval(() => { if (!document.hidden) checkAktivKcal(); }, 5000);
}

// ── Sheets als Dialoge (Rolle, Fokus, Tab-Falle, Esc, Hintergrund inert) ──
// Die Seiten blenden ihre Sheets per Klasse .visible oder style.display ein;
// ein MutationObserver bemerkt das und ergänzt die Dialog-Semantik, ohne dass
// das Markup etwas davon wissen muss.
(function () {
    const SHEET = '.product-found, .kt-modal, .kt-overlay, #editEntryModal';
    // Eigene Vollbild-Ebenen (Scanner, OCR-Kamera) und Toasts bleiben bedienbar
    const FREI  = '#zxingWrap, #scanOverlay, #ocrModal, .toast-container, .buch-live, script, style';
    const FOKUSBAR = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
    const stapel = [];      // offene Sheets, oberstes zuletzt
    let inertGesetzt = [], fokusAussen = null;
    // Letzter Fokus außerhalb der Sheets – manche Seiten fokussieren beim
    // Öffnen sofort ein Feld im Sheet, bevor der Observer es bemerkt
    document.addEventListener('focusin', e => { if (!e.target.closest?.(SHEET)) fokusAussen = e.target; }, true);

    const offen = el => el.isConnected && getComputedStyle(el).display !== 'none';
    const sichtbar = el => el.getClientRects().length > 0 && getComputedStyle(el).visibility !== 'hidden';
    const fremdeEbene = () => [...document.querySelectorAll('#zxingWrap, #ocrModal')].some(offen);

    function semantik(el) {
        el.setAttribute('role', 'dialog');
        el.setAttribute('aria-modal', 'true');
        const h = el.querySelector('h1, h2, h3, h4, .pf-name, #pfName');
        if (h) {
            if (!h.id) h.id = (el.id || 'sheet') + 'Titel';
            el.setAttribute('aria-labelledby', h.id);
        }
    }

    // Hintergrund inert: auf dem Weg vom Sheet bis <body> alle Geschwister
    function hintergrund() {
        inertGesetzt.forEach(n => n.inert = false);
        inertGesetzt = [];
        const top = stapel[stapel.length - 1]?.el;
        if (!top) return;
        for (let el = top; el && el !== document.body; el = el.parentElement) {
            for (const sib of el.parentElement.children) {
                if (sib === el || sib.inert || sib.matches(FREI)) continue;
                sib.inert = true;
                inertGesetzt.push(sib);
            }
        }
    }

    // Hintergrund festhalten, solange ein Sheet offen ist: iOS scrollt die
    // Seite sonst beim Fokus ins Eingabefeld mit und lässt sie danach dort
    let gesperrtBei = null;
    function scrollSperren() {
        if (gesperrtBei !== null) return;
        gesperrtBei = window.scrollY;
        Object.assign(document.body.style, { position: 'fixed', top: -gesperrtBei + 'px', left: '0', right: '0' });
    }
    function scrollFreigeben() {
        if (gesperrtBei === null) return;
        const y = gesperrtBei; gesperrtBei = null;
        Object.assign(document.body.style, { position: '', top: '', left: '', right: '' });
        window.scrollTo({ top: y, behavior: 'instant' });
    }

    function fokusRein(el) {
        if (el.contains(document.activeElement)) return;
        const ziel = el.querySelector('h1, h2, h3, .pf-name, #pfName');
        if (ziel && sichtbar(ziel)) {
            if (!ziel.hasAttribute('tabindex')) { ziel.tabIndex = -1; ziel.dataset.dialogTitel = ''; }
            ziel.focus({ preventScroll: true });
        } else {
            el.querySelector('.pf-close, ' + FOKUSBAR)?.focus({ preventScroll: true });
        }
    }

    function pruefen(el) {
        const i = stapel.findIndex(s => s.el === el);
        if (offen(el)) {
            if (i >= 0) return;
            semantik(el);
            const akt = document.activeElement;
            stapel.push({ el, vorher: el.contains(akt) ? fokusAussen : akt });
            scrollSperren();
            hintergrund();
            fokusRein(el);
        } else if (i >= 0) {
            const [{ vorher }] = stapel.splice(i, 1);
            if (!stapel.length) scrollFreigeben();
            hintergrund();
            const top = stapel[stapel.length - 1];
            const imZu = el.contains(document.activeElement) || document.activeElement === document.body;
            if (top) { if (imZu || !top.el.contains(document.activeElement)) fokusRein(top.el); }
            else if (imZu && vorher && vorher.isConnected && sichtbar(vorher) && !vorher.closest('[inert]')) vorher.focus({ preventScroll: true });
        }
    }

    function init() {
        document.querySelectorAll(SHEET).forEach(el => { semantik(el); pruefen(el); });
        new MutationObserver(muts => {
            const ziele = new Set();
            muts.forEach(m => { if (m.target.matches?.(SHEET)) ziele.add(m.target); });
            ziele.forEach(pruefen);
        }).observe(document.body, { subtree: true, attributes: true, attributeFilter: ['class', 'style'] });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();

    document.addEventListener('keydown', e => {
        const top = stapel[stapel.length - 1];
        if (!top || fremdeEbene()) return;
        const el = top.el;
        if (e.key === 'Escape') {
            // Schließen wie per Knopf: X bzw. „Abbrechen“ des Sheets
            const zu = el.querySelector('.pf-close')
                || [...el.querySelectorAll('button')].find(b => /abbrechen|schließen/i.test(b.textContent) && sichtbar(b));
            if (zu) { e.preventDefault(); e.stopPropagation(); zu.click(); }
        } else if (e.key === 'Tab') {
            const f = [...el.querySelectorAll(FOKUSBAR)].filter(n => sichtbar(n) && !n.closest('[inert]'));
            if (!f.length) { e.preventDefault(); return; }
            const erst = f[0], letzt = f[f.length - 1], akt = document.activeElement;
            if (!el.contains(akt)) { e.preventDefault(); erst.focus(); }
            else if (e.shiftKey && (akt === erst || !f.includes(akt) && akt.tabIndex === -1)) { e.preventDefault(); letzt.focus(); }
            else if (!e.shiftKey && akt === letzt) { e.preventDefault(); erst.focus(); }
        }
    }, true);
})();
