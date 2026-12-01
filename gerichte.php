<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/ui.php';
$currentUser = requireLogin();
$userId = $currentUser['id'];
renderHeader('Gerichte', 'gerichte');
?>

<?php renderPageHeader('Gerichte',
    '<button type="button" onclick="openGerichtModal()" class="icon-btn icon-btn--accent" aria-label="Neues Gericht"><i class="bi bi-plus-lg"></i></button>'); ?>

<!-- ── Gerichte verwalten: Antippen öffnet das Gericht zum Bearbeiten.
     Gebucht wird nur in „Erfassen“ (log.php), nicht hier. ─────────── -->
<div class="gerichte-suche" id="gerichteSucheWrap" hidden>
    <label class="search-field">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" id="gerichteSuche" placeholder="Gericht suchen" aria-label="Gerichte durchsuchen"
               autocomplete="off" enterkeyhint="search">
    </label>
</div>

<div id="gerichteList" class="list-tile" style="margin-top:.35rem;">
    <div class="log-status" id="gerichteLoading">
        <div class="spinner-border spinner-border-sm spinner-accent"></div>
    </div>
</div>
<p class="gerichte-leer-suche" id="gerichteKeinTreffer" role="status" hidden></p>

<p class="gerichte-hinweis">
    <i class="bi bi-info-circle" aria-hidden="true"></i>
    Gebucht wird in <a href="/log.php" class="section-link">Erfassen</a>
</p>

<!-- ── Sheet: Gericht anlegen/bearbeiten ─────────────────────── -->
<div id="gerichtModal" class="kt-overlay" onclick="if(event.target===this)closeGerichtModal()"
     style="display:none;align-items:flex-end;justify-content:center;">
    <div class="sheet gericht-sheet">
        <div class="gericht-sheet__body" id="gerichtSheetBody">
            <div class="sheet-head">
                <h2 id="gerichtModalTitle">Neues Gericht</h2>
                <button type="button" class="pf-close" onclick="closeGerichtModal()" aria-label="Schließen"><i class="bi bi-x-lg"></i></button>
            </div>

            <div class="mb-3">
                <label class="form-label" for="gName">Name</label>
                <input type="text" id="gName" class="form-control" placeholder="z. B. Linsen-Curry"
                       autocomplete="off" maxlength="255" enterkeyhint="next">
            </div>

            <div class="gericht-portionen">
                <div class="gericht-portionen__feld">
                    <label class="form-label" for="gPortionen">Ergibt Portionen</label>
                    <input type="text" inputmode="decimal" id="gPortionen" class="form-control" value="1"
                           autocomplete="off" enterkeyhint="done">
                </div>
                <div class="gericht-portionen__wert" aria-live="polite">
                    <b class="num" id="gKcalPortion">0</b> <small>kcal pro Portion</small>
                </div>
            </div>

            <!-- Zutatenliste -->
            <div class="form-label" id="gZutatenLabel">Zutaten</div>
            <div id="zutatenList" class="zutaten-list" role="group" aria-labelledby="gZutatenLabel"></div>

            <!-- Zutat hinzufügen: Suche, Barcode, Foto, manuell – alles über Erfassen -->
            <button type="button" onclick="goScanZutat()" class="scan-btn secondary" style="margin:0 0 .4rem;">
                <i class="bi bi-plus-lg"></i> Zutat hinzufügen
            </button>
            <p class="tile__sub text-center" style="margin:0 0 1rem;">
                Suche, Barcode, Foto oder manuell – auch mehrere
            </p>
            <div class="visually-hidden" aria-live="polite" id="gAnsage"></div>

            <!-- Summen und Gewicht nach dem Kochen -->
            <div class="gericht-summe">
                <div class="gericht-summe__zeile">
                    <span>Gesamt</span>
                    <b class="num" id="gKcalTotal">0 <small>kcal</small></b>
                </div>
                <div class="gericht-summe__zeile">
                    <span>Gesamtgewicht roh</span>
                    <b class="num" id="gGewichtRoh">0 <small>g</small></b>
                </div>
                <div class="gericht-summe__zeile">
                    <label for="gGekocht">gekocht <span class="gericht-summe__opt">(optional)</span></label>
                    <span class="gericht-summe__eingabe">
                        <input type="text" inputmode="decimal" id="gGekocht" class="kt-input" placeholder="–"
                               autocomplete="off" enterkeyhint="done" aria-describedby="gGekochtHinweis">
                        <small>g</small>
                    </span>
                </div>
                <p class="gericht-summe__hinweis" id="gGekochtHinweis">
                    Gewogen nach dem Kochen – dann bucht Erfassen in Gramm danach
                </p>
            </div>

            <!-- Weitere Aktionen (nur beim Bearbeiten) -->
            <div class="gericht-aktionen" id="gAktionen" hidden>
                <button type="button" class="scan-btn secondary vertical" onclick="duplicateGericht()">
                    <i class="bi bi-copy" aria-hidden="true"></i> Duplizieren
                </button>
                <button type="button" class="scan-btn secondary vertical" onclick="shareGericht()">
                    <i class="bi bi-share" aria-hidden="true"></i> Teilen
                </button>
                <button type="button" class="scan-btn danger vertical" onclick="deleteGericht()">
                    <i class="bi bi-trash3" aria-hidden="true"></i> Löschen
                </button>
            </div>

            <!-- Import (nur beim Anlegen, bewusst unauffällig) -->
            <div class="text-center" id="gImportLink">
                <button type="button" class="btn-link-muted" onclick="closeGerichtModal(openImportModal)">
                    Geteiltes Gericht importieren
                </button>
            </div>
        </div>

        <div class="gericht-sheet__foot">
            <div id="gFootNormal">
                <div id="gFehler" class="feld-fehler" role="alert"></div>
                <button type="button" id="btnGerichtSpeichern" onclick="saveGericht()" class="scan-btn" style="margin:0;">
                    Gericht speichern
                </button>
            </div>
            <div id="gFootVerwerfen" class="gericht-verwerfen" hidden>
                <p class="gericht-verwerfen__frage" id="gVerwerfenFrage">Änderungen verwerfen?</p>
                <div class="gericht-verwerfen__knoepfe">
                    <button type="button" class="scan-btn danger" id="btnVerwerfen" style="margin:0;">Verwerfen</button>
                    <button type="button" class="scan-btn secondary" id="btnWeiterBearbeiten" style="margin:0;">Weiter bearbeiten</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ── Sheet: Gericht importieren ────────────────────────────── -->
<div id="importModal" class="kt-overlay" style="display:none;">
    <div class="sheet sheet--abs">
        <div class="sheet-head">
            <div>
                <h2>Gericht importieren</h2>
                <p class="sheet-sub">Geteiltes Gericht (JSON) hier einfügen</p>
            </div>
            <button type="button" class="pf-close" onclick="closeImportModal()" aria-label="Schließen"><i class="bi bi-x-lg"></i>
            </button>
        </div>

        <label for="importInput" class="visually-hidden">Gericht als JSON</label>
        <textarea id="importInput" rows="7" class="form-control"
                  placeholder='{"typ":"kt-gericht", "name":"…", "zutaten":[…]}'
                  style="font-size:16px;font-family:ui-monospace,monospace;margin-bottom:.75rem;"></textarea>

        <!-- Live-Vorschau -->
        <div id="importPreview" class="code-box" role="status" style="display:none;font-family:var(--font);font-size:.85rem;white-space:normal;margin-bottom:1rem;"></div>

        <button id="btnImport" onclick="importGericht()" class="scan-btn mb-2">
            <i class="bi bi-box-arrow-in-down"></i> Importieren
        </button>

        <!-- Format und Vorlage für KI-Prompts -->
        <div>
            <button onclick="toggleImportSyntax()" type="button" class="btn-link-muted" aria-expanded="false" aria-controls="importSyntaxBox" id="importSyntaxBtn"
                    style="text-decoration:none;padding:.25rem 0;display:inline-flex;align-items:center;gap:.35rem;">
                Format &amp; Vorlage
                <i class="bi bi-chevron-down" id="importSyntaxChevron" style="font-size:.65rem;transition:transform .2s;"></i>
            </button>
            <div id="importSyntaxBox" style="display:none;margin-top:.5rem;">
                <pre class="code-box">{
  "typ": "kt-gericht",
  "version": 1,
  "name": "Spaghetti Bolognese",
  "portionen": 4,
  "zutaten": [
    {"name": "Spaghetti (roh)", "menge_g": 400,
     "kcal_100g": 358, "eiweiss_100g": 13,
     "fett_100g": 1.6, "kh_100g": 72}
  ]
}</pre>
                <button onclick="copyImportPrompt()" type="button" class="scan-btn secondary" style="margin:0;font-size:.88rem;padding:.65rem;min-height:2.75rem;">
                    <i class="bi bi-clipboard"></i> Vorlage kopieren
                </button>
                <div class="tile__sub" style="line-height:1.4;">
                    Kopiert eine Anleitung mit diesem Format: zusammen mit einem Rezept
                    an eine KI schicken und das JSON aus der Antwort hier einfügen.
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ── Toast ─────────────────────────────────────────────────── -->
<div class="toast-container position-fixed bottom-0 start-50 translate-middle-x mb-5 pb-4">
    <div id="toast" class="toast align-items-center text-bg-dark border-0" role="alert">
        <div class="d-flex">
            <div class="toast-body" id="toastMsg"></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Schließen"></button>
        </div>
    </div>
</div>

<script>
// Einfacher Hinweis-Toast. Wartet noch ein Löschen auf „Rückgängig“
// (app.js, loeschenMitRueckgaengig), wird es vorher abgeschickt – der Toast
// gehört dann wieder diesem Hinweis.
function showToast(msg) {
    // Bootstrap und app.js laden mit defer – beim Wiederherstellen noch nicht da
    if (!window.bootstrap) { document.addEventListener('DOMContentLoaded', () => showToast(msg), { once: true }); return; }
    const el = document.getElementById('toast'), m = document.getElementById('toastMsg');
    if (typeof pendingDelete !== 'undefined' && pendingDelete) commitDelete(pendingDelete);
    m.className = 'toast-body';
    m.textContent = msg;
    bootstrap.Toast.getInstance(el)?.dispose();
    new bootstrap.Toast(el).show();
}
function escHtml(s) {
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
                    .replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}
// Zahlen deutsch: 1.642 bzw. 2,5 – und Eingaben mit Komma lesen
const fmtGanz = n => Math.round(n).toLocaleString('de-DE');
const fmtDez  = n => Number(n).toLocaleString('de-DE', { maximumFractionDigits: 1 });
const zahl    = v => parseFloat(String(v ?? '').trim().replace(',', '.'));

// ── Gerichtsliste (sortiert nach Nutzung, wie „Gerichte“ in Erfassen) ────────
let gerichteDaten = [];

async function loadGerichte() {
    const el = document.getElementById('gerichteList');
    let d;
    try { d = await (await fetch('/api/gericht.php?sort=nutzung')).json(); }
    catch (e) { d = { ok: false }; }

    if (!d.ok) {
        el.innerHTML = '<div class="log-status">Gerichte konnten nicht geladen werden.</div>';
        return;
    }
    gerichteDaten = d.gerichte;
    document.getElementById('gerichteSucheWrap').hidden = gerichteDaten.length < 8;

    if (!gerichteDaten.length) {
        el.classList.remove('list-tile');
        el.innerHTML = `<div class="empty-state">
            <i class="bi bi-journal-x"></i>
            Noch keine Gerichte angelegt.<br>
            <small>Tippe oben auf <i class="bi bi-plus-lg" style="font-size:inherit;display:inline;margin:0;opacity:1;" aria-hidden="true"></i>
            „Neues Gericht“ und stelle es aus Zutaten zusammen.</small>
        </div>`;
        return;
    }
    el.classList.add('list-tile');
    el.innerHTML = gerichteDaten.map(g => {
        const port = parseFloat(g.portionen) || 0;
        const kcal = parseFloat(g.kcal_gesamt) || 0;
        const n    = parseInt(g.zutat_anzahl) || 0;
        return `<button type="button" class="list-row gericht-row" id="gericht-${g.id}" data-id="${g.id}"
                        data-name="${escHtml(g.name.toLowerCase())}">
            <span class="list-row__text">
                <span class="list-row__title">${escHtml(g.name)}</span>
                <span class="list-row__sub num">${n} ${n === 1 ? 'Zutat' : 'Zutaten'} · ${fmtGanz(kcal)} kcal gesamt</span>
            </span>
            <span class="tl-kcal num">${port > 0 ? fmtGanz(kcal / port) : '–'}<small> kcal/Portion</small></span>
            <i class="bi bi-chevron-right list-row__end" aria-hidden="true"></i>
        </button>`;
    }).join('');
    sucheAnwenden();
}

document.getElementById('gerichteList').addEventListener('click', e => {
    const row = e.target.closest('.gericht-row');
    if (row) editGericht(parseInt(row.dataset.id));
});

// Suche (ab 8 Gerichten sichtbar): filtert die Liste nach dem Namen
function sucheAnwenden() {
    const q = document.getElementById('gerichteSuche').value.trim().toLowerCase();
    let treffer = 0;
    document.querySelectorAll('#gerichteList .gericht-row').forEach(r => {
        const an = !q || r.dataset.name.includes(q);
        r.hidden = !an;
        if (an) treffer++;
    });
    const leer = document.getElementById('gerichteKeinTreffer');
    leer.hidden = !q || treffer > 0;
    leer.textContent = q && !treffer ? `Kein Gericht mit „${q}“` : '';
    document.getElementById('gerichteList').hidden = !!q && !treffer;
}
document.getElementById('gerichteSuche').addEventListener('input', sucheAnwenden);

// Nach dem Speichern: Zeile kurz hervorheben statt nach oben zu springen
function gerichtMarkieren(id) {
    const row = document.getElementById('gericht-' + id);
    if (!row) return;
    if (row.hidden) { document.getElementById('gerichteSuche').value = ''; sucheAnwenden(); }
    row.scrollIntoView({ block: 'nearest', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    row.focus({ preventScroll: true });
    row.classList.remove('is-gespeichert');
    void row.offsetWidth;   // Animation neu starten
    row.classList.add('is-gespeichert');
    setTimeout(() => row.classList.remove('is-gespeichert'), 2000);
}

// ── Gericht anlegen/bearbeiten ───────────────────────────────────────────────
let zutaten = [];
let editGerichtId = null;
let basis = '';          // Stand beim Öffnen – Vergleich für „Änderungen verwerfen?“
let nachSchliessen = null;
let speichert = false;
const DRAFT = 'kt_gericht_draft';

const $ = id => document.getElementById(id);

function zustand() {
    return JSON.stringify({
        name: $('gName').value, portionen: $('gPortionen').value, gekocht: $('gGekocht').value,
        zutaten: zutaten.map(z => [z.name, z.menge_g]),
    });
}
const istGeaendert = () => zustand() !== basis;

// Entwurf bei jeder Änderung sichern (überlebt den Ausflug zu Erfassen
// und ein Neuladen); unverändert gibt es nichts zu sichern.
function entwurfSichern(immer = false) {
    if (!immer && !istGeaendert()) { sessionStorage.removeItem(DRAFT); return; }
    sessionStorage.setItem(DRAFT, JSON.stringify({
        name: $('gName').value, portionen: $('gPortionen').value, gekocht: $('gGekocht').value,
        editGerichtId, zutaten, basis,
    }));
}

function formularFuellen({ id = null, name = '', portionen = 1, gekocht = '', liste = [] } = {}) {
    editGerichtId = id;
    zutaten = liste;
    $('gName').value      = name;
    $('gPortionen').value = typeof portionen === 'number' ? fmtDez(portionen) : portionen;
    $('gGekocht').value   = typeof gekocht === 'number' ? fmtDez(gekocht) : (gekocht || '');
    $('gerichtModalTitle').textContent = id ? 'Gericht bearbeiten' : 'Neues Gericht';
    $('gAktionen').hidden  = !id;
    $('gImportLink').hidden = !!id;
    fehlerZeigen('');
    verwerfenZeigen(false);
    renderZutaten();
}

function sheetZeigen() {
    $('gerichtSheetBody').scrollTop = 0;
    $('gerichtModal').style.display = 'flex';
}

function openGerichtModal() {
    formularFuellen();
    basis = zustand();
    sheetZeigen();
    // Nur beim neuen Gericht direkt in den Namen
    setTimeout(() => $('gName').focus(), 150);
}

async function editGericht(id, { nameFokus = false } = {}) {
    let d;
    try { d = await (await fetch('/api/gericht.php?id=' + id)).json(); }
    catch (e) { d = { ok: false }; }
    if (!d.ok) { showToast('Gericht konnte nicht geladen werden'); return; }
    const g = d.gericht;
    formularFuellen({
        id: g.id, name: g.name, portionen: parseFloat(g.portionen) || 1,
        gekocht: g.gewicht_gekocht_g ?? '',
        liste: g.zutaten.map(z => ({
            produkt_id: z.produkt_id, name: z.name, menge_g: parseFloat(z.menge_g),
            kcal_100g: parseFloat(z.kcal_100g), eiweiss_100g: parseFloat(z.eiweiss_100g),
            fett_100g: parseFloat(z.fett_100g), kh_100g: parseFloat(z.kh_100g),
        })),
    });
    basis = zustand();
    sheetZeigen();
    if (nameFokus) setTimeout(() => { $('gName').focus(); $('gName').select(); }, 150);
}

// Schließen über ✕, Hintergrund oder Esc. Mit ungesicherten Änderungen
// fragt das Sheet unten nach, statt sie still zu verwerfen.
// dann: läuft nach dem Schließen (z. B. Import öffnen)
function closeGerichtModal(dann = null) {
    if (typeof dann !== 'function') dann = null;
    if (!$('gFootVerwerfen').hidden) { verwerfenZeigen(false); return; }   // Esc auf der Rückfrage = weiter bearbeiten
    if (istGeaendert()) {
        nachSchliessen = dann;
        verwerfenZeigen(true);
        return;
    }
    sheetSchliessen();
    if (dann) dann();
}

function sheetSchliessen() {
    $('gerichtModal').style.display = 'none';
    sessionStorage.removeItem(DRAFT);
    verwerfenZeigen(false);
}

function verwerfenZeigen(an) {
    $('gFootNormal').hidden = an;
    $('gFootVerwerfen').hidden = !an;
    if (an) $('btnWeiterBearbeiten').focus();
}
$('btnWeiterBearbeiten').addEventListener('click', () => { verwerfenZeigen(false); $('btnGerichtSpeichern').focus(); });
$('btnVerwerfen').addEventListener('click', () => {
    const dann = nachSchliessen; nachSchliessen = null;
    sheetSchliessen();
    if (dann) dann();
});

function fehlerZeigen(text, feld = null) {
    $('gFehler').textContent = text;
    document.querySelectorAll('#gerichtModal [aria-invalid]').forEach(el => el.removeAttribute('aria-invalid'));
    if (feld) { feld.setAttribute('aria-invalid', 'true'); feld.focus(); }
}

function renderZutaten() {
    const el = $('zutatenList');
    if (!zutaten.length) {
        el.innerHTML = '<div class="tile__sub text-center" style="padding:.8rem;margin:0;">Noch keine Zutaten</div>';
        updateGerichtKcal(); return;
    }
    el.innerHTML = zutaten.map((z, i) => `
        <div class="zutat-row">
            <div class="tl-text">
                <span class="tl-name">${escHtml(z.name)}</span>
                <span class="tl-meta num" id="zKcal${i}">${fmtGanz(z.kcal_100g * z.menge_g / 100)} kcal</span>
            </div>
            <input type="number" inputmode="decimal" value="${z.menge_g}" min="0" step="any" class="kt-input num"
                   id="zMenge${i}" data-i="${i}" aria-label="Menge ${escHtml(z.name)} in g">
            <span class="tl-meta" aria-hidden="true">g</span>
            <button type="button" data-entfernen="${i}" class="entry-delete" aria-label="${escHtml(z.name)} entfernen">
                <i class="bi bi-x-circle"></i>
            </button>
        </div>`).join('');
    updateGerichtKcal();
}

$('zutatenList').addEventListener('input', e => {
    const i = e.target.dataset.i;
    if (i === undefined) return;
    zutaten[i].menge_g = zahl(e.target.value) || 0;
    $('zKcal' + i).textContent = fmtGanz(zutaten[i].kcal_100g * zutaten[i].menge_g / 100) + ' kcal';
    updateGerichtKcal();
});
$('zutatenList').addEventListener('click', e => {
    const btn = e.target.closest('[data-entfernen]');
    if (!btn) return;
    const i = parseInt(btn.dataset.entfernen);
    zutaten.splice(i, 1);
    renderZutaten();
    entwurfSichern();
    // Fokus nicht verlieren: nächste Zeile bzw. „Zutat hinzufügen“
    const naechste = document.querySelector(`#zutatenList [data-entfernen="${Math.min(i, zutaten.length - 1)}"]`);
    (naechste || document.querySelector('#gerichtModal [onclick="goScanZutat()"]')).focus();
});

function updateGerichtKcal() {
    const total = zutaten.reduce((s, z) => s + z.kcal_100g * z.menge_g / 100, 0);
    const roh   = zutaten.reduce((s, z) => s + (z.menge_g || 0), 0);
    const port  = zahl($('gPortionen').value);
    $('gKcalTotal').innerHTML  = fmtGanz(total) + ' <small>kcal</small>';
    $('gGewichtRoh').innerHTML = fmtGanz(roh) + ' <small>g</small>';
    $('gKcalPortion').textContent = port > 0 ? fmtGanz(total / port) : '–';
}

// Jede Eingabe im Sheet: Summen neu, Fehler weg, Entwurf sichern
$('gerichtSheetBody').addEventListener('input', e => {
    if (e.target.id === 'gPortionen') updateGerichtKcal();
    if (e.target.hasAttribute('aria-invalid')) e.target.removeAttribute('aria-invalid');
    if ($('gFehler').textContent) $('gFehler').textContent = '';
    entwurfSichern();
});

// ── Zutat hinzufügen: Suche, Barcode, OCR, manuell – alles über log.php ──
// Gericht-Entwurf zwischenspeichern und zu log.php im Pick-Modus wechseln.
// Dort lassen sich mehrere Zutaten sammeln; sie kommen über sessionStorage
// zurück, s. entwurfWiederherstellen() unten.
function goScanZutat() {
    entwurfSichern(true);
    location.href = '/log.php?pick=1';
}

async function saveGericht() {
    if (speichert) return;
    const name      = $('gName').value.trim();
    const portionen = zahl($('gPortionen').value);
    const gekochtTx = $('gGekocht').value.trim();
    const gekocht   = gekochtTx === '' ? null : zahl(gekochtTx);

    if (!name) return fehlerZeigen('Bitte einen Namen eingeben.', $('gName'));
    if (!(portionen >= 0.5)) return fehlerZeigen('Portionen: mindestens 0,5.', $('gPortionen'));
    if (!zutaten.length) return fehlerZeigen('Mindestens eine Zutat hinzufügen.');
    const ohneMenge = zutaten.findIndex(z => !(z.menge_g > 0));
    if (ohneMenge >= 0) return fehlerZeigen(`Menge für „${zutaten[ohneMenge].name}“ fehlt.`, $('zMenge' + ohneMenge));
    if (gekocht !== null && !(gekocht > 0)) return fehlerZeigen('Gewicht gekocht: Zahl in g oder leer lassen.', $('gGekocht'));

    const payload = { name, portionen, gewicht_gekocht_g: gekocht, zutaten };
    if (editGerichtId) payload.id = editGerichtId;

    const btn = $('btnGerichtSpeichern');
    speichert = true;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm" style="color:inherit;" aria-hidden="true"></span> Wird gespeichert…';
    try {
        const r = await fetch('/api/gericht.php', {
            method: editGerichtId ? 'PUT' : 'POST', headers: {'Content-Type':'application/json'},
            body: JSON.stringify(payload),
        });
        const d = await r.json();
        if (!d.ok) { fehlerZeigen('Nicht gespeichert: ' + (d.error || 'Unbekannter Fehler')); return; }
        const id = d.id || editGerichtId;
        sheetSchliessen();
        editGerichtId = null; zutaten = [];
        await loadGerichte();
        gerichtMarkieren(id);
        showToast('✓ „' + name + '“ gespeichert');
    } catch (e) {
        fehlerZeigen('Keine Verbindung – Entwurf bleibt erhalten, bitte nochmal speichern.');
    } finally {
        speichert = false;
        btn.disabled = false;
        btn.textContent = 'Gericht speichern';
    }
}

// Löschen mit 5 s „Rückgängig“ (app.js) statt Rückfrage
function deleteGericht() {
    const id = editGerichtId, name = $('gName').value.trim() || 'Gericht';
    if (!id) return;
    sheetSchliessen();
    // Erst nachdem der Dialog den Fokus zurück auf die Zeile gegeben hat
    setTimeout(() => loeschenMitRueckgaengig({
        rows:  [document.getElementById('gericht-' + id)],
        text:  `„${name}“ gelöscht`,
        frage: `„${name}“ löschen?`,
        loeschen: keepalive => fetch('/api/gericht.php', {
            method: 'DELETE', headers: {'Content-Type':'application/json'},
            body: JSON.stringify({ id }), keepalive,
        }).then(r => r.json()),
        fertig: () => loadGerichte(),
    }));
}

// Duplizieren: gespeicherten Stand kopieren und die Kopie gleich öffnen
function duplicateGericht() {
    const id = editGerichtId;
    if (!id) return;
    closeGerichtModal(async () => {
        try {
            const g = (await (await fetch('/api/gericht.php?id=' + id)).json()).gericht;
            const d = await (await fetch('/api/gericht.php', {
                method: 'POST', headers: {'Content-Type':'application/json'},
                body: JSON.stringify({
                    name: (g.name + ' (Kopie)').slice(0, 255),
                    portionen: parseFloat(g.portionen) || 1,
                    gewicht_gekocht_g: g.gewicht_gekocht_g,
                    zutaten: g.zutaten.map(z => ({
                        produkt_id:   z.produkt_id || null,
                        name:         z.name,
                        menge_g:      parseFloat(z.menge_g)      || 0,
                        kcal_100g:    parseFloat(z.kcal_100g)    || 0,
                        eiweiss_100g: parseFloat(z.eiweiss_100g) || 0,
                        fett_100g:    parseFloat(z.fett_100g)    || 0,
                        kh_100g:      parseFloat(z.kh_100g)      || 0,
                    })),
                }),
            })).json();
            if (!d.ok) { showToast('Kopieren fehlgeschlagen: ' + (d.error || 'Unbekannt')); return; }
            await loadGerichte();
            await editGericht(d.id, { nameFokus: true });
            $('gAnsage').textContent = 'Kopie angelegt';
        } catch (e) { showToast('Kopieren fehlgeschlagen'); }
    });
}

// ── Gericht teilen (Export als JSON, gespeicherter Stand) ───────────────────
async function shareGericht() {
    const id = editGerichtId;
    if (!id) return;
    try {
        const r = await fetch('/api/gericht.php?id=' + id);
        const d = await r.json();
        if (!d.ok) { showToast('Gericht nicht ladbar'); return; }
        const g = d.gericht;

        const exportObj = {
            typ: 'kt-gericht',
            version: 1,
            name: g.name,
            portionen: parseFloat(g.portionen) || 1,
            ...(g.gewicht_gekocht_g ? { gewicht_gekocht_g: g.gewicht_gekocht_g } : {}),
            zutaten: (g.zutaten || []).map(z => ({
                name:         z.name,
                menge_g:      parseFloat(z.menge_g)      || 0,
                kcal_100g:    parseFloat(z.kcal_100g)    || 0,
                eiweiss_100g: parseFloat(z.eiweiss_100g) || 0,
                fett_100g:    parseFloat(z.fett_100g)    || 0,
                kh_100g:      parseFloat(z.kh_100g)      || 0,
            })),
        };
        const json = JSON.stringify(exportObj, null, 2);

        // iOS Share-Sheet, Fallback: Zwischenablage
        if (navigator.share) {
            await navigator.share({ title: 'Gericht: ' + g.name, text: json });
        } else {
            await navigator.clipboard.writeText(json);
            showToast('✓ In Zwischenablage kopiert');
        }
    } catch(e) {
        if (e.name !== 'AbortError') showToast('Teilen fehlgeschlagen');
    }
}

// ── Gericht importieren (aus dem Sheet „Neues Gericht“) ─────────────────────
function openImportModal() {
    $('importInput').value = '';
    $('importPreview').style.display = 'none';
    $('importModal').style.display = 'block';
}
function closeImportModal() {
    $('importModal').style.display = 'none';
}
$('importModal').addEventListener('click', function(e) {
    if (e.target === this) closeImportModal();
});

function validateImport(text) {
    // iOS "Intelligente Interpunktion" ersetzt gerade Anführungszeichen
    // durch typografische (“ ” „) – vor dem Parsen normalisieren.
    text = text
        .replace(/[“”„«»]/g, '"')
        .replace(/[‘’‚]/g, "'");
    let obj;
    try { obj = JSON.parse(text); }
    catch { throw new Error('Kein gültiges JSON'); }
    if (obj.typ !== 'kt-gericht') throw new Error('Kein KalorienTracker-Gericht (typ fehlt)');
    if (!obj.name || typeof obj.name !== 'string') throw new Error('Name fehlt');
    if (!Array.isArray(obj.zutaten) || obj.zutaten.length === 0) throw new Error('Keine Zutaten');
    for (const z of obj.zutaten) {
        if (!z.name) throw new Error('Zutat ohne Namen');
        if (!(parseFloat(z.menge_g) > 0)) throw new Error('Zutat „' + z.name + '": Menge fehlt');
    }
    return obj;
}

// Live-Vorschau beim Einfügen
$('importInput').addEventListener('input', () => {
    const prev = $('importPreview');
    const text = $('importInput').value.trim();
    if (!text) { prev.style.display = 'none'; return; }
    try {
        const obj = validateImport(text);
        const kcal = obj.zutaten.reduce((s, z) =>
            s + (parseFloat(z.kcal_100g) || 0) * (parseFloat(z.menge_g) || 0) / 100, 0);
        const p = parseFloat(obj.portionen) || 1;
        prev.innerHTML = '<i class="bi bi-check-circle-fill" style="color:var(--accent);"></i> '
            + '<strong>' + escHtml(obj.name) + '</strong> – '
            + obj.zutaten.length + ' Zutaten, ' + fmtGanz(kcal) + ' kcal gesamt, '
            + fmtDez(p) + (p === 1 ? ' Portion' : ' Portionen');
        prev.style.color = 'var(--text)';
        prev.style.display = 'block';
    } catch(e) {
        prev.innerHTML = '<i class="bi bi-x-circle-fill" style="color:var(--danger);"></i> ' + escHtml(e.message);
        prev.style.color = 'var(--muted)';
        prev.style.display = 'block';
    }
});

function toggleImportSyntax() {
    const box = $('importSyntaxBox');
    const open = box.style.display === 'block';
    box.style.display = open ? 'none' : 'block';
    $('importSyntaxChevron').style.transform = open ? '' : 'rotate(180deg)';
    $('importSyntaxBtn').setAttribute('aria-expanded', String(!open));
}

async function copyImportPrompt() {
    const prompt = `Erstelle mir aus meinem Rezept ein Gericht im folgenden JSON-Format fuer meinen KalorienTracker. Recherchiere realistische Naehrwerte pro 100g fuer jede Zutat:

{
  "typ": "kt-gericht",
  "version": 1,
  "name": "Name des Gerichts",
  "portionen": 4,
  "zutaten": [
    {"name": "Zutat", "menge_g": 400, "kcal_100g": 358, "eiweiss_100g": 13, "fett_100g": 1.6, "kh_100g": 72}
  ]
}

Regeln:
- "typ" muss exakt "kt-gericht" sein
- "menge_g" = im Rezept verwendete Menge in Gramm (Stueck/EL/ml in Gramm umrechnen)
- kcal_100g, eiweiss_100g, fett_100g, kh_100g = Naehrwerte pro 100 g der Zutat
- "portionen" = Anzahl Portionen des Rezepts
- Antworte NUR mit dem JSON, ohne weiteren Text

Mein Rezept:
`;
    try {
        await navigator.clipboard.writeText(prompt);
        showToast('✓ Vorlage kopiert');
    } catch(e) {
        showToast('Kopieren fehlgeschlagen');
    }
}

async function importGericht() {
    const text = $('importInput').value.trim();
    let obj;
    try { obj = validateImport(text); }
    catch(e) { showToast(e.message); return; }

    const btn = $('btnImport');
    btn.disabled = true;
    try {
        const r = await fetch('/api/gericht.php', {
            method: 'POST', headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                name: obj.name,
                portionen: parseFloat(obj.portionen) || 1,
                gewicht_gekocht_g: parseFloat(obj.gewicht_gekocht_g) || null,
                zutaten: obj.zutaten.map(z => ({
                    produkt_id:   null,
                    name:         String(z.name).slice(0, 255),
                    menge_g:      parseFloat(z.menge_g)      || 0,
                    kcal_100g:    parseFloat(z.kcal_100g)    || 0,
                    eiweiss_100g: parseFloat(z.eiweiss_100g) || 0,
                    fett_100g:    parseFloat(z.fett_100g)    || 0,
                    kh_100g:      parseFloat(z.kh_100g)      || 0,
                })),
            }),
        });
        const d = await r.json();
        if (d.ok) {
            closeImportModal();
            await loadGerichte();
            gerichtMarkieren(d.id);
            showToast('✓ „' + obj.name + '“ importiert');
        } else showToast('Fehler: ' + (d.error || 'Unbekannt'));
    } catch(e) { showToast('Verbindungsfehler'); }
    finally { btn.disabled = false; }
}

// ── Entwurf wiederherstellen ────────────────────────────────────────────────
// Rückkehr aus Erfassen (?pickedZutat=1): Entwurf öffnen und alle dort
// gewählten Zutaten anhängen (kt_pick_results = Liste; älteres Format:
// einzelnes kt_pick_result). Ohne Parameter (Abbrechen in Erfassen, Neuladen)
// geht der Entwurf ebenfalls nicht verloren.
function entwurfWiederherstellen() {
    const params = new URLSearchParams(location.search);
    const vonPick = params.get('pickedZutat') === '1';
    let draft = null;
    try { draft = JSON.parse(sessionStorage.getItem(DRAFT) || 'null'); } catch (e) {}

    let neu = [];
    try {
        const liste = JSON.parse(sessionStorage.getItem('kt_pick_results') || 'null');
        if (Array.isArray(liste)) neu = liste;
        else {
            const einzeln = JSON.parse(sessionStorage.getItem('kt_pick_result') || 'null');
            if (einzeln) neu = [einzeln];
        }
    } catch (e) {}
    sessionStorage.removeItem('kt_pick_results');
    sessionStorage.removeItem('kt_pick_result');
    if (vonPick) history.replaceState({}, '', '/gerichte.php');

    if (!draft && !(vonPick && neu.length)) return;
    draft = draft || {};
    formularFuellen({
        id: draft.editGerichtId || null, name: draft.name || '',
        portionen: draft.portionen ?? '1', gekocht: draft.gekocht ?? '',
        liste: Array.isArray(draft.zutaten) ? draft.zutaten : [],
    });
    basis = typeof draft.basis === 'string' ? draft.basis : JSON.stringify({ name: '', portionen: '1', gekocht: '', zutaten: [] });
    neu = neu.filter(z => z && z.name);
    if (neu.length) {
        zutaten.push(...neu.map(z => ({
            produkt_id: z.produkt_id || null, name: String(z.name),
            menge_g: parseFloat(z.menge_g) || 100,
            kcal_100g: parseFloat(z.kcal_100g) || 0, eiweiss_100g: parseFloat(z.eiweiss_100g) || 0,
            fett_100g: parseFloat(z.fett_100g) || 0, kh_100g: parseFloat(z.kh_100g) || 0,
        })));
        renderZutaten();
    }
    entwurfSichern();
    sheetZeigen();
    if (neu.length) {
        // Rückmeldung im Sheet statt Toast (der läge über dem Sheet):
        // neue Zeilen leuchten kurz auf, erste neue Zutat in Sicht
        $('gAnsage').textContent = neu.length === 1 ? '„' + neu[0].name + '“ hinzugefügt' : neu.length + ' Zutaten hinzugefügt';
        const rows = [...document.querySelectorAll('#zutatenList .zutat-row')].slice(-neu.length);
        rows.forEach(r => r.classList.add('is-neu'));
        requestAnimationFrame(() => rows[0]?.scrollIntoView({ block: 'center' }));
    }
}

loadGerichte();
entwurfWiederherstellen();
</script>

<?php renderFooter('gerichte'); ?>
