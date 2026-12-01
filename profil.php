<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/bmr.php';
require_once __DIR__ . '/includes/ui.php';
$currentUser = requireLogin();
$userId      = $currentUser['id'];
$db          = db();

/**
 * Rückfall, solange tagesZielDetails() (includes/ui.php) noch fehlt: gleiche
 * Schlüssel, Gewicht = Trend der letzten Messung an/vor dem Tag.
 */
function zielDetailsFallback(mysqli $db, int $userId, array $profil, string $datum): array {
    $trend  = array_values(array_filter(gewichtsTrend($db, $userId), fn($t) => $t['datum'] <= $datum));
    $letzte = $trend ? end($trend) : null;
    $kg     = $letzte ? (float)$letzte['trend'] : null;
    $faktoren = ['sitzend' => 1.2, 'leicht' => 1.375, 'moderat' => 1.55, 'aktiv' => 1.725, 'sehr_aktiv' => 1.9, 'tracking' => 1.0];
    $labels   = ['sitzend' => 'sitzend', 'leicht' => 'leicht aktiv', 'moderat' => 'moderat aktiv',
                 'aktiv' => 'aktiv', 'sehr_aktiv' => 'sehr aktiv', 'tracking' => 'Uhr/Tracking'];
    $akt   = isset($faktoren[$profil['aktivitaet'] ?? '']) ? $profil['aktivitaet'] : 'moderat';
    $bmr   = $profil && $kg ? berechneTdee(['aktivitaet' => 'tracking'] + $profil, $kg) : null;
    $tdee  = $profil && $kg ? berechneTdee($profil, $kg) : null;
    $def   = (int)($profil['defizit_kcal'] ?? 500);

    $st = $db->prepare("SELECT kcal_ziel FROM tagesziele WHERE user_id = ? AND datum = ?");
    $st->bind_param('is', $userId, $datum); $st->execute();
    $man = $st->get_result()->fetch_column();
    $st = $db->prepare("SELECT COALESCE(SUM(kcal), 0) FROM aktivitaet_log WHERE user_id = ? AND datum = ?");
    $st->bind_param('is', $userId, $datum); $st->execute();
    $aktiv = (int)round((float)$st->get_result()->fetch_column());

    $manuell = $man !== false && $man !== null ? (int)$man : null;
    $basis   = $manuell ?? ($tdee ? max(1200, $tdee - $def) : TAGESZIEL_KCAL);
    return [
        'kg' => $kg, 'kgDatum' => $letzte['datum'] ?? null, 'bmr' => $bmr,
        'aktivitaet' => $akt, 'aktivitaetLabel' => $labels[$akt], 'faktor' => $faktoren[$akt],
        'tdee' => $tdee, 'defizit' => $def, 'manuell' => $manuell,
        'untergrenze' => $manuell === null && $tdee && $tdee - $def < 1200,
        'standard' => $manuell === null && !$tdee,
        'basis' => $basis, 'aktiv' => $aktiv, 'ziel' => $basis + $aktiv,
    ];
}

// ─── Daten laden ──────────────────────────────────────────────────────────────
$stmtPr = $db->prepare("SELECT * FROM profil WHERE user_id = ? LIMIT 1");
$stmtPr->bind_param("i", $userId); $stmtPr->execute();
$profil = $stmtPr->get_result()->fetch_assoc();

$heute   = date('Y-m-d');
$gestern = date('Y-m-d', strtotime('-1 day'));

// Alle Messungen (älteste zuerst) inkl. Trend über die gesamte Historie
$gewichtDaten = gewichtsTrend($db, $userId);
$letzteMessung = $gewichtDaten ? end($gewichtDaten) : null;
$heuteGewogen  = $letzteMessung && $letzteMessung['datum'] === $heute;

// Rechnung zum Tagesziel – dieselbe Logik wie „Heute“
$z = function_exists('tagesZielDetails')
   ? tagesZielDetails($db, $userId, $profil ?: [], $heute)
   : zielDetailsFallback($db, $userId, $profil ?: [], $heute);
$kg = $z['kg'] !== null ? (float)$z['kg'] : null;   // „dein Gewicht“ = Trend

// Aktivität nachtragen: ?datum=Y-m-d (bis heute, nicht in der Zukunft)
$aktivDatum = (string)($_GET['datum'] ?? '');
if (!gueltigesDatum($aktivDatum) || $aktivDatum > $heute) $aktivDatum = $heute;
$aktivHeute   = $aktivDatum === $heute;
$aktivTagText = wochentagKurz($aktivDatum) . '., ' . date('d.m.', strtotime($aktivDatum));

$fmtKg = fn(float $x): string => number_format($x, 1, ',', '');
// Faktor ohne überflüssige Nullen, aber mit mindestens einer Nachkommastelle: 1,0 · 1,2 · 1,375
$fmtFaktor = function (float $f): string {
    $s = rtrim(rtrim(number_format($f, 3, ',', ''), '0'), ',');
    return str_contains($s, ',') ? $s : $s . ',0';
};

renderHeader('Profil', 'profil');

if ($kg && !empty($profil['groesse_cm'])) {
    $bmi = $kg / (($profil['groesse_cm'] / 100) ** 2);
    // WHO-Klassifikation
    if     ($bmi < 18.5) { $bmiLabel = 'Untergewicht';        $bmiColor = 'var(--prot)'; }
    elseif ($bmi < 25)   { $bmiLabel = 'Normalgewicht';       $bmiColor = 'var(--accent)'; }
    elseif ($bmi < 30)   { $bmiLabel = 'Übergewicht';         $bmiColor = 'var(--quick)'; }
    elseif ($bmi < 35)   { $bmiLabel = 'Adipositas Grad I';   $bmiColor = 'var(--fat)'; }
    elseif ($bmi < 40)   { $bmiLabel = 'Adipositas Grad II';  $bmiColor = 'var(--danger)'; }
    else                 { $bmiLabel = 'Adipositas Grad III'; $bmiColor = 'var(--danger)'; }

    // WHO-Stufen mit den Gewichtsgrenzen für die eigene Größe (Info in der BMI-Kachel)
    $m2 = ($profil['groesse_cm'] / 100) ** 2;
    $bmiStufen = [
        ['Untergewicht',        0,    18.5],
        ['Normalgewicht',       18.5, 25],
        ['Übergewicht',         25,   30],
        ['Adipositas I',        30,   35],
        ['Adipositas II',       35,   40],
        ['Adipositas III',      40,   null],
    ];
    // Obergrenze „bis unter BMI x“ als höchstes Gewicht mit einer Nachkommastelle
    $bisKg = fn(float $b): float => ceil($b * $m2 * 10 - 1e-9) / 10 - .1;
    $vonKg = fn(float $b): float => ceil($b * $m2 * 10 - 1e-9) / 10;
    // Abstand zur nächsten Stufe in Richtung Normalgewicht
    $bmiZiel = null;
    if ($bmi >= 25) {
        foreach ($bmiStufen as $st) if ($bmi >= $st[1] && ($st[2] === null || $bmi < $st[2])) $unter = $st[1];
        $zielKg  = $bisKg($unter);
        $naechst = $bmiStufen[array_search($unter, array_column($bmiStufen, 1)) - 1][0];
        $bmiZiel = 'Noch <strong>' . $fmtKg($kg - $zielKg) . ' kg</strong> abnehmen bis ' . $naechst
                 . ' (höchstens ' . $fmtKg($zielKg) . ' kg).';
        if ($unter > 25) $bmiZiel .= '<br>Bis Normalgewicht: <strong>' . $fmtKg($kg - $bisKg(25)) . ' kg</strong> (höchstens ' . $fmtKg($bisKg(25)) . ' kg).';
    } elseif ($bmi < 18.5) {
        $bmiZiel = 'Noch <strong>' . $fmtKg($vonKg(18.5) - $kg) . ' kg</strong> zunehmen bis Normalgewicht (ab ' . $fmtKg($vonKg(18.5)) . ' kg).';
    } else {
        $bmiZiel = 'Du liegst im Normalbereich. Puffer bis zur Grenze zum Übergewicht (ab ' . $fmtKg($vonKg(25)) . ' kg): <strong>'
                 . $fmtKg($vonKg(25) - $kg) . ' kg</strong>.';
    }
}

// Zeile der Zielrechnung: Operator, Text (+ Unterzeile), Wert; mit $href als Link
$zeile = function (string $op, string $text, string $sub = '', ?string $wert = null, ?string $href = null, string $linkHinweis = ''): string {
    $tag  = $href ? 'a' : 'div';
    $attr = $href ? ' href="' . $href . '"' : '';
    return '<' . $tag . ' class="rechnung__zeile' . ($href ? ' rechnung__zeile--link' : '') . '"' . $attr . '>'
         . '<span class="rechnung__op">' . $op . '</span>'
         . '<span class="rechnung__txt"><span>' . $text
         . ($href ? ' <i class="bi bi-chevron-right" aria-hidden="true"></i><span class="visually-hidden"> – ' . $linkHinweis . '</span>' : '')
         . '</span>' . ($sub !== '' ? '<small>' . $sub . '</small>' : '') . '</span>'
         . '<span class="rechnung__val">' . ($wert ?? '') . '</span>'
         . '</' . $tag . '>';
};
?>

<?php renderPageHeader('Profil',
    '<a href="/einstellungen.php" class="icon-btn" aria-label="Einstellungen"><i class="bi bi-gear"></i></a>',
    $currentUser['display_name'] ?? ''); ?>

<!-- ── Kalorienziel heute: die Rechnung ───────────────────────── -->
<section class="bento" id="zielBereich" style="margin-top:.35rem;">
    <div class="tile tile--wide rechnung" aria-labelledby="zielTitel">
        <div class="tile__label">
            <span class="kt-info-inline"><span id="zielTitel">Kalorienziel heute</span><button class="kt-info-btn" type="button" aria-label="Info zur Berechnung" aria-expanded="false" aria-controls="tipZiel"><i class="bi bi-info-circle"></i></button><div class="kt-tooltip" id="tipZiel"><strong>Grundumsatz</strong> nach Mifflin-St-Jeor aus Trend-Gewicht, Größe, Alter und Geschlecht.<br><br>
<strong>× Aktivitätsfaktor</strong> – sitzend 1,2 bis sehr aktiv 1,9. „Tracking“ rechnet mit 1,0: dann zählt nur, was die Uhr an Aktivität meldet.<br><br>
<strong>− Defizit</strong> – 300–500 kcal gelten als nachhaltig. Das Ziel fällt nie unter 1.200 kcal.<br><br>
<strong>+ Aktivität</strong> – alles, was heute an Bewegung eingetragen ist.</div></span>
        </div>
        <div class="rechnung__liste">
        <?php if ($z['manuell'] !== null): ?>
            <?= $zeile('', 'Eigenes Tagesziel', $z['tdee'] ? 'Formel ergäbe ' . fmtZahl(max(1200, $z['tdee'] - $z['defizit'])) : 'für heute festgelegt', fmtZahl($z['manuell'])) ?>
        <?php elseif ($z['standard']): ?>
            <?= $zeile('', 'Standardwert', 'Profil unvollständig – ' . ($kg ? 'Größe und Alter' : 'Gewicht') . ' fehlt',
                       fmtZahl($z['basis']), $kg ? '/einstellungen.php' : null, 'in den Einstellungen ergänzen') ?>
        <?php else: ?>
            <?= $zeile('', 'Grundumsatz', 'aus Trend ' . $fmtKg($kg) . ' kg', fmtZahl($z['bmr'])) ?>
            <?= $z['aktivitaet'] === 'tracking'
                ? $zeile('×', '1,0 · Uhr/Tracking', 'Aktivität kommt von der Uhr', fmtZahl($z['tdee']), '/einstellungen.php#fAktivitaet', 'in den Einstellungen ändern')
                : $zeile('×', $fmtFaktor($z['faktor']) . ' · ' . htmlspecialchars($z['aktivitaetLabel']), '= Gesamtumsatz', fmtZahl($z['tdee']), '/einstellungen.php#fAktivitaet', 'in den Einstellungen ändern') ?>
            <?= $zeile($z['defizit'] > 0 ? '−' : '±', fmtZahl($z['defizit']) . ' Defizit',
                       ($z['untergrenze'] ? 'Untergrenze 1.200 greift' : '= Basis')
                       . ' · ' . ($z['defizit'] > 0 ? '≈ ' . number_format($z['defizit'] * 7 / 7700, 2, ',', '') . ' kg/Woche' : 'Gewicht halten'),
                       fmtZahl($z['basis']), '/einstellungen.php#defizitSlider', 'in den Einstellungen ändern') ?>
        <?php endif; ?>
            <?= $zeile('+', fmtZahl($z['aktiv']) . ' Aktivität', '', null, '#aktivitaet', 'zur Aktivität') ?>
            <div class="rechnung__zeile rechnung__summe">
                <span class="rechnung__op">=</span>
                <span class="rechnung__txt"><span>Ziel heute</span></span>
                <span class="rechnung__val"><?= fmtZahl($z['ziel']) ?><small> kcal</small></span>
            </div>
        </div>
        <?php if (!$kg): ?>
        <button type="button" class="btn btn-accent w-100 mt-2" data-gewicht-fokus><i class="bi bi-plus-lg"></i> Gewicht eintragen</button>
        <?php endif; ?>
    </div>
    <?php if (isset($bmi)): ?>
    <div class="tile tile--wide bmi-tile">
        <div>
            <div class="tile__label">
                <span class="kt-info-inline"><span>BMI</span><button class="kt-info-btn" type="button" aria-label="Info zum BMI" aria-expanded="false" aria-controls="tipBmi"><i class="bi bi-info-circle"></i></button><div class="kt-tooltip" id="tipBmi">
<strong>BMI</strong> = Körpergewicht ÷ Größe², hier mit deinem Trend-Gewicht. Stufen nach WHO, daneben das Gewicht für deine Größe (<?= (int)$profil['groesse_cm'] ?> cm):
<div class="bmi-stufen">
<?php foreach ($bmiStufen as [$name, $von, $bis]):
    $aktiv = $bmi >= $von && ($bis === null || $bmi < $bis);
    $bmiTxt = $von == 0 ? 'unter ' . number_format($bis, 1, ',', '') : ($bis === null ? 'ab ' . $von : number_format($von, 1, ',', '') . '–' . number_format($bis - .1, 1, ',', ''));
    $kgTxt  = $von == 0 ? 'bis ' . $fmtKg($bisKg($bis)) : ($bis === null ? 'ab ' . $fmtKg($vonKg($von)) : $fmtKg($vonKg($von)) . '–' . $fmtKg($bisKg($bis))); ?>
    <div class="bmi-stufe<?= $aktiv ? ' is-aktiv' : '' ?>"<?= $aktiv ? ' style="color:' . $bmiColor . ';"' : '' ?>><span><?= $name ?></span><span><?= $bmiTxt ?></span><span><?= $kgTxt ?> kg</span></div>
<?php endforeach; ?>
</div>
<?= $bmiZiel ?><br><br>
Der BMI berücksichtigt keine Muskelmasse – bei sportlichen Menschen nur bedingt aussagekräftig.</div></span>
            </div>
            <span class="tile__val" style="color:<?= $bmiColor ?>;"><?= number_format($bmi, 1, ',', '') ?></span>
            <div class="tile__sub">Trend <?= $fmtKg($kg) ?> kg</div>
        </div>
        <span class="hx-chip" style="color:<?= $bmiColor ?>;font-size:.8rem;"><?= $bmiLabel ?></span>
    </div>
    <?php endif; ?>
</section>

<!-- ── Gewicht: Erfassung + Verlauf (eine Card) ─────────────── -->
<div class="section-label" id="gewicht">
    <span class="kt-info-inline"><span>Gewicht</span><button class="kt-info-btn" type="button" aria-label="Info zum Gewicht" aria-expanded="false" aria-controls="tipGewicht"><i class="bi bi-info-circle"></i></button><div class="kt-tooltip" id="tipGewicht">Am besten morgens nüchtern wiegen – Schwankungen von 1–2 kg am Tag sind normal (Wasser, Verdauung).<br><br>
Der <strong>Trend</strong> glättet sie und gilt als dein Gewicht, auch für BMI und Kalorienziel. Realistisches Tempo: 0,3–0,7 kg pro Woche.</div></span>
    <button type="button" class="chip-btn" id="btnGewichtEintraege" aria-expanded="false" aria-controls="gewichtHistorieWrap"><i class="bi bi-clock-history"></i> Einträge</button>
</div>
<div class="kt-card">
    <!-- Eingabe -->
    <div class="input-row">
        <div class="big-input">
            <input type="text" id="gewichtInput" inputmode="decimal" autocomplete="off" enterkeyhint="done"
                   value="<?= $heuteGewogen ? $fmtKg((float)$letzteMessung['kg']) : '' ?>"
                   placeholder="<?= $letzteMessung ? $fmtKg((float)$letzteMessung['kg']) : '82,5' ?>"
                   aria-label="Gewicht in kg" aria-describedby="gewichtStatus gewichtFehler">
            <span>kg</span>
        </div>
        <button type="button" id="btnSaveGewicht" class="icon-btn icon-btn--accent"
                aria-label="<?= $heuteGewogen ? 'Gewicht von heute ersetzen' : 'Gewicht speichern' ?>">
            <i class="bi bi-check-lg" id="gewichtIcon"></i>
        </button>
    </div>
    <div class="feld-fehler" id="gewichtFehler" role="alert"></div>
    <div class="tile__sub" id="gewichtStatus" style="margin-top:.4rem;">
        <?php if (!$letzteMessung): ?>
        Noch kein Gewicht eingetragen
        <?php elseif ($heuteGewogen): ?>
        Heute eingetragen: <?= $fmtKg((float)$letzteMessung['kg']) ?> kg <i class="bi bi-check-lg" style="color:var(--accent);" aria-hidden="true"></i>
        <?php else: ?>
        Zuletzt <?= $letzteMessung['datum'] === $gestern ? 'gestern' : 'am ' . date('d.m.', strtotime($letzteMessung['datum'])) ?>: <?= $fmtKg((float)$letzteMessung['kg']) ?> kg
        <?php endif; ?>
    </div>

    <!-- Letzte Einträge (eingeklappt) -->
    <div id="gewichtHistorieWrap" hidden style="margin-top:.9rem;">
        <div class="tile__label" style="margin-bottom:.45rem;"><span>Letzte 7 Einträge</span><span>Wischen zum Löschen</span></div>
        <div id="gewichtHistorieList" class="mini-list"></div>
    </div>

    <!-- Diagramm (ab 2 Messungen) -->
    <div id="gewichtDiagramm" hidden>
        <div class="seg seg--gross" style="margin-top:1rem;" id="periodSeg" role="group" aria-label="Zeitraum">
            <?php foreach (['1M'=>'1 M','3M'=>'3 M','6M'=>'6 M','all'=>'Alle'] as $key => $lbl): ?>
            <button type="button" data-period="<?= $key ?>" id="btn-<?= $key ?>" aria-pressed="false"><?= $lbl ?></button>
            <?php endforeach; ?>
        </div>
        <div class="gw-legende" aria-hidden="true">
            <span><i class="gw-legende__strich gw-legende__strich--gemessen"></i>gemessen</span>
            <span><i class="gw-legende__strich gw-legende__strich--trend"></i>Trend</span>
            <span id="chartTitle" class="gw-legende__anzahl"></span>
        </div>
        <canvas id="weightChart" height="150" role="img" aria-label="Gewichtsverlauf"></canvas>
        <div id="chartStats" class="mini-stats"></div>
    </div>
    <div class="tile__sub" id="gewichtDiagrammHinweis" hidden style="margin-top:.75rem;">Diagramm ab 2 Einträgen</div>
</div>
<script type="application/json" id="gewichtDaten"><?= json_encode($gewichtDaten) ?></script>

<!-- ── Aktivitätskalorien ──────────────────────────────────────── -->
<div class="section-label" id="aktivitaet"<?= $aktivHeute ? '' : ' data-datum="' . $aktivDatum . '"' ?>>
    <span class="kt-info-inline"><span>Aktivität<?= $aktivHeute ? '' : ' <b>für ' . $aktivTagText . '</b>' ?></span><button class="kt-info-btn" type="button" aria-label="Info zu Aktivitätskalorien" aria-expanded="false" aria-controls="tipAktiv"><i class="bi bi-info-circle"></i></button><div class="kt-tooltip" id="tipAktiv">Aktivitätskalorien kommen zum Kalorienziel des Tages dazu – wer sich bewegt, darf mehr essen.<br><br>
Die <strong>Pebble</strong> trägt deine Schritte automatisch ein (markiert mit „Uhr“). Training ohne Uhr erfasst du hier von Hand.</div></span>
    <button type="button" class="chip-btn" id="btnAktivEintraege" aria-expanded="false" aria-controls="aktivHistorieWrap"><i class="bi bi-clock-history"></i> Einträge</button>
</div>
<div class="kt-card">
    <!-- Eingabe -->
    <div class="input-row">
        <input type="text" id="aktivBezeichnung" class="kt-input" placeholder="Bezeichnung" aria-label="Bezeichnung (optional)"
               autocomplete="off" enterkeyhint="next" style="flex:1;min-width:0;">
        <input type="number" id="aktivKcal" class="kt-input" min="1" max="10000" inputmode="numeric" enterkeyhint="done"
               placeholder="kcal" style="width:5.2rem;font-weight:700;" aria-label="Kalorien" aria-describedby="aktivFehler">
        <button type="button" id="btnSaveAktiv" class="icon-btn icon-btn--accent"
                aria-label="Aktivität speichern<?= $aktivHeute ? '' : ' für ' . $aktivTagText ?>">
            <i class="bi bi-plus-lg" id="aktivIcon"></i>
        </button>
    </div>
    <div class="feld-fehler" id="aktivFehler" role="alert"></div>
    <div class="tile__sub" id="aktivStatus" role="status" style="margin-top:.45rem;">
        <?php if ($aktivHeute): ?>
        Wird zum heutigen Kalorienziel addiert.
        <?php else: ?>
        Wird zum Kalorienziel von <?= $aktivTagText ?> addiert. <a href="/profil.php#aktivitaet">Für heute eintragen</a>
        <?php endif; ?>
    </div>

    <!-- Letzte Einträge (eingeklappt) -->
    <div id="aktivHistorieWrap" hidden style="margin-top:.9rem;">
        <div class="tile__label" style="margin-bottom:.45rem;"><span>Letzte 7 Einträge</span><span>Wischen zum Löschen</span></div>
        <div id="aktivHistorieList" class="mini-list"></div>
    </div>
</div>

<!-- ── Toast (Löschen mit „Rückgängig“, app.js) ──────────────────── -->
<div class="toast-container position-fixed bottom-0 start-50 translate-middle-x mb-5 pb-4">
    <div id="toast" class="toast align-items-center text-bg-dark border-0" role="alert">
        <div class="d-flex">
            <div class="toast-body" id="toastMsg"></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Schließen"></button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// ── Gemeinsames ───────────────────────────────────────────────────────────
const $id = id => document.getElementById(id);
// Zahl im deutschen Format: 79.7 → „79,7“
const de = (v, d = 1) => Number(v).toLocaleString('de-DE', { minimumFractionDigits: d, maximumFractionDigits: d });
// „Mo., 30.11.“ für ein Y-m-d-Datum
const tagKurz = iso => new Date(iso + 'T12:00:00').toLocaleDateString('de-DE', { weekday: 'short', day: '2-digit', month: '2-digit' });
const tagMonat = iso => { const [, m, d] = iso.split('-'); return d + '.' + m + '.'; };
function escHtml(s) {
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
function feldFehler(feld, fehlerEl, text) {
    fehlerEl.textContent = text || '';
    if (text) feld.setAttribute('aria-invalid', 'true'); else feld.removeAttribute('aria-invalid');
}

// Teile der Seite neu holen (Zielrechnung, BMI, Gewichtsstatus, Diagrammdaten)
// statt die ganze Seite neu zu laden
async function profilAuffrischen() {
    try {
        const r = await fetch(location.pathname + location.search, { cache: 'no-store' });
        const doc = new DOMParser().parseFromString(await r.text(), 'text/html');
        ['zielBereich', 'gewichtStatus', 'gewichtDaten'].forEach(id => {
            const neu = doc.getElementById(id), alt = $id(id);
            if (neu && alt) alt.replaceWith(neu);
        });
        const inp = $id('gewichtInput'), neuInp = doc.getElementById('gewichtInput');
        if (neuInp && document.activeElement !== inp) { inp.value = neuInp.value; inp.placeholder = neuInp.placeholder; }
        const neuBtn = doc.getElementById('btnSaveGewicht');
        if (neuBtn) $id('btnSaveGewicht').setAttribute('aria-label', neuBtn.getAttribute('aria-label'));
        diagrammNeu();
    } catch (e) { console.error('Profil auffrischen fehlgeschlagen', e); }
}

// Leerer Zustand: „Gewicht eintragen“ springt ins Feld
document.addEventListener('click', e => {
    if (!e.target.closest('[data-gewicht-fokus]')) return;
    const inp = $id('gewichtInput');
    inp.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    inp.focus({ preventScroll: true });
});

// ── Mini-Wischzeilen (Gewicht, Aktivität) ─────────────────────────────────
// Nach links wischen legt „Löschen“ frei. Solange die Zeile zu ist, ist der
// Knopf inert (weder Tab noch Screenreader). Tastatur wie auf „Heute“:
// Entf/Rücktaste öffnet und springt auf „Löschen“, Esc schließt wieder.
function miniZeile({ html, delLabel, onDelete }) {
    const item = document.createElement('div');
    item.className = 'mini-swipe';
    item.innerHTML = `
        <button type="button" class="mini-swipe__del" aria-label="${escHtml(delLabel)}"><i class="bi bi-trash3" aria-hidden="true"></i></button>
        <div class="mini-swipe__row" tabindex="0" aria-keyshortcuts="Delete">${html}</div>`;
    const row = item.querySelector('.mini-swipe__row'), del = item.querySelector('.mini-swipe__del');
    const setzen = auf => {
        if (auf) document.querySelectorAll('.mini-swipe.open').forEach(o => o !== item && o._setzen(false));
        item.classList.toggle('open', auf);
        del.toggleAttribute('inert', !auf);
        row.style.transform = '';
    };
    item._setzen = setzen;
    setzen(false);
    del.addEventListener('click', () => onDelete(item));
    let startX = 0, startY = 0, zieht = false;
    row.addEventListener('touchstart', e => { startX = e.touches[0].clientX; startY = e.touches[0].clientY; zieht = false; }, { passive: true });
    row.addEventListener('touchmove', e => {
        const dx = e.touches[0].clientX - startX;
        if (!zieht && Math.abs(dx) > 8 && Math.abs(dx) > Math.abs(e.touches[0].clientY - startY)) { zieht = true; item.classList.add('zieht'); }
        if (!zieht) return;
        e.stopPropagation();
        const basis = item.classList.contains('open') ? -70 : 0;
        row.style.transform = `translateX(${Math.min(0, Math.max(-70, basis + dx))}px)`;
    }, { passive: true });
    row.addEventListener('touchend', e => {
        if (!zieht) return;
        const dx = e.changedTouches[0].clientX - startX;
        item.classList.remove('zieht');
        setzen(item.classList.contains('open') ? dx < 30 : dx < -50);
        zieht = false;
    });
    row.addEventListener('click', () => { if (item.classList.contains('open')) setzen(false); });
    row.addEventListener('keydown', e => {
        if (e.key === 'Delete' || e.key === 'Backspace') { e.preventDefault(); setzen(true); del.focus(); }
    });
    del.addEventListener('keydown', e => {
        if (e.key === 'Escape') { e.preventDefault(); setzen(false); row.focus(); }
    });
    return item;
}
document.addEventListener('touchstart', e => {
    document.querySelectorAll('.mini-swipe.open').forEach(o => { if (!o.contains(e.target)) o._setzen(false); });
}, { passive: true });

// Ein-/Ausklappen der Listen „Einträge“
function historieUmschalten(btn, wrap, laden) {
    const auf = btn.getAttribute('aria-expanded') !== 'true';
    btn.setAttribute('aria-expanded', String(auf));
    wrap.hidden = !auf;
    if (auf) {
        laden();
        setTimeout(() => wrap.scrollIntoView({ behavior: 'smooth', block: 'nearest' }), 150);
    }
}

// ── Gewichtsdiagramm ──────────────────────────────────────────────────────
// Alle Messungen (älteste zuerst) inkl. Trend – der Trend läuft über die
// gesamte Historie (gewichtsTrend() in includes/ui.php), damit „Trend aktuell“
// unabhängig vom gewählten Zeitraum ist und zur Kachel auf „Heute“ passt.
let allData = [];
let chart = null;
let activePeriod = null;
const PERIODEN = { '1M': '1 Monat', '3M': '3 Monate', '6M': '6 Monate', 'all': 'gesamt' };
const css = n => getComputedStyle(document.documentElement).getPropertyValue(n).trim();
const C   = { accent: css('--accent'), muted: css('--muted'), faint: css('--faint'), border: css('--border'), font: css('--font') };

// Zeitraum in Tagen (1M = 30 Tage wie auf „Heute“). Vergleich als
// YYYY-MM-DD-Text – new Date('YYYY-MM-DD') wäre UTC-Mitternacht und hat in
// der Ortszeit den ersten Tag des Zeitraums verschluckt.
function filterByPeriod(period) {
    if (period === 'all') return allData;
    const days = { '1M': 30, '3M': 90, '6M': 180 }[period];
    const c = new Date(); c.setDate(c.getDate() - days);
    const cutoff = c.getFullYear() + '-' + String(c.getMonth() + 1).padStart(2, '0') + '-' + String(c.getDate()).padStart(2, '0');
    return allData.filter(d => d.datum >= cutoff);
}

// Zeiträume ausblenden, die nur dasselbe zeigen wie ein anderer
// (z.B. 6 M = Alle, solange alle Daten jünger als 6 Monate sind) – 1 M und Alle bleiben
function zeitraeumeAnpassen() {
    const n = p => filterByPeriod(p).length;
    let zuletzt = n('1M');
    ['3M', '6M'].forEach(p => {
        const zeigen = n(p) !== zuletzt && n(p) !== allData.length;
        $id('btn-' + p).hidden = !zeigen;
        if (zeigen) zuletzt = n(p);
    });
}

function diagrammNeu() {
    allData = JSON.parse($id('gewichtDaten').textContent || '[]');
    $id('gewichtDiagramm').hidden = allData.length < 2;
    $id('gewichtDiagrammHinweis').hidden = allData.length !== 1;
    if (allData.length < 2) return;
    zeitraeumeAnpassen();
    if (!activePeriod || $id('btn-' + activePeriod).hidden) {
        // Standard: 1M, oder 'all' wenn weniger als 1,5 Monate Daten
        const monate = (new Date() - new Date(allData[0].datum + 'T12:00:00')) / (1000*60*60*24*30);
        activePeriod = monate < 1.5 ? 'all' : '1M';
    }
    setPeriod(activePeriod);
}

function setPeriod(period) {
    activePeriod = period;
    Object.keys(PERIODEN).forEach(p => {
        const b = $id('btn-' + p);
        b.classList.toggle('active', p === period);
        b.setAttribute('aria-pressed', String(p === period));
    });

    const canvas = $id('weightChart');
    const data = filterByPeriod(period);
    if (data.length < 2) {
        $id('chartTitle').textContent = 'Zu wenig Daten für diesen Zeitraum';
        canvas.setAttribute('aria-label', 'Gewichtsverlauf ' + PERIODEN[period] + ': zu wenig Daten');
        if (chart) { chart.data.labels = []; chart.data.datasets.forEach(ds => ds.data = []); chart.update(); }
        $id('chartStats').innerHTML = '';
        return;
    }

    // Achse überall gleich: Tag.Monat. (Jahr steht im Tooltip)
    const labels  = data.map(d => tagMonat(d.datum));
    const weights = data.map(d => d.kg);
    const minW = Math.min(...weights), maxW = Math.max(...weights);
    const yPad = Math.max(0.5, (maxW - minW) * 0.2);

    // EWMA-Trend kommt fertig aus PHP (über die gesamte Historie berechnet)
    const trendData = data.map(d => d.trend);

    // Trend pro Woche: Steigung des EWMA über den Zeitraum
    const daySpan = (new Date(data[data.length-1].datum) - new Date(data[0].datum))
                    / (1000*60*60*24) || 1;
    const slopePerWeek = (trendData[trendData.length-1] - trendData[0]) / daySpan * 7;
    const farbe = v => v < -0.05 ? 'var(--accent)' : v > 0.05 ? 'var(--danger)' : 'var(--muted)';
    const mitVz = (v, d) => (v > 0 ? '+' : v < 0 ? '−' : '±') + de(Math.abs(v), d);

    $id('chartTitle').textContent = data.length + ' Messungen';

    // Statistik: Start/Veränderung auf Basis des Trends – wie die Kachel auf „Heute“
    const first = trendData[0], last = trendData[trendData.length-1];
    const diff  = last - first;
    $id('chartStats').innerHTML = `
        <div><b>${de(first)} kg</b><small>Trend Start</small></div>
        <div><b style="color:${farbe(diff)};">${mitVz(diff, 1)} kg</b><small>Veränderung</small></div>
        <div><b>${de(last)} kg</b><small>Trend aktuell</small></div>
        <div><b style="color:${farbe(slopePerWeek)};">${mitVz(slopePerWeek, 2)} kg</b><small>pro Woche</small></div>
    `;
    canvas.setAttribute('aria-label', `Gewichtsverlauf ${PERIODEN[period]}: Trend von ${de(first)} auf ${de(last)} kg, ${data.length} Messungen`);

    const paddedLabels  = ['', ...labels,  ''];
    const paddedDatum   = [null, ...data.map(d => d.datum), null];
    const paddedWeights = [null, ...weights, null];
    const paddedTrend   = [null, ...trendData, null];

    if (chart) {
        chart.data.labels = paddedLabels;
        chart.$datum = paddedDatum;
        chart.data.datasets[0].data = paddedWeights;
        chart.data.datasets[1].data = paddedTrend;
        chart.options.scales.y.min = minW - yPad;
        chart.options.scales.y.max = maxW + yPad;
        chart.update('active');
        return;
    }
    const achse = { color: C.muted, font: { size: 11, family: C.font } };
    chart = new Chart(canvas, {
        type: 'line',
        data: {
            labels: paddedLabels,
            datasets: [
                {
                    label: 'gemessen', data: paddedWeights,
                    borderColor: C.faint, backgroundColor: 'transparent',
                    borderWidth: 1.5, borderDash: [5, 4],
                    pointRadius: 0, fill: false, tension: 0, spanGaps: false
                },
                {
                    label: 'Trend', data: paddedTrend,
                    borderColor: C.accent, backgroundColor: 'transparent',
                    borderWidth: 2.2, pointRadius: 0, pointHoverRadius: 0, pointBackgroundColor: C.accent,
                    fill: false, tension: 0.35, spanGaps: false
                }
            ]
        },
        options: {
            responsive: true,
            locale: 'de-DE',
            animation: { duration: matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 300 },
            elements: { point: { radius: 0, hoverRadius: 0 } },
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        title: items => {
                            const iso = chart.$datum[items[0]?.dataIndex];
                            return iso ? new Date(iso + 'T12:00:00').toLocaleDateString('de-DE', { weekday: 'short', day: '2-digit', month: '2-digit', year: 'numeric' }) : '';
                        },
                        label: ctx => ctx.parsed.y == null ? null
                            : `${ctx.dataset.label}: ${de(ctx.parsed.y)} kg`
                    }
                }
            },
            scales: {
                x: { ticks: { ...achse, maxTicksLimit: 6, maxRotation: 0 },
                     grid: { display: false }, border: { display: false }, offset: true },
                y: { ticks: { ...achse, maxTicksLimit: 5, callback: v => de(v, Number.isInteger(v) ? 0 : 1) },
                     grid: { color: C.border }, border: { display: false },
                     min: minW - yPad, max: maxW + yPad }
            }
        }
    });
    chart.$datum = paddedDatum;
}

$id('periodSeg').addEventListener('click', e => {
    const b = e.target.closest('[data-period]');
    if (b) setPeriod(b.dataset.period);
});
diagrammNeu();

// ── Gewicht speichern ─────────────────────────────────────────────────────
// Dezimalkomma oder -punkt: „79,7“ und „79.7“
function kgAusText(t) {
    const s = String(t).trim().replace(',', '.');
    return /^\d{2,3}(\.\d{1,2})?$/.test(s) ? parseFloat(s) : NaN;
}
async function saveGewicht() {
    const inp  = $id('gewichtInput'), fehler = $id('gewichtFehler');
    const btn  = $id('btnSaveGewicht'), icon = $id('gewichtIcon');
    const val  = kgAusText(inp.value);
    if (!(val >= 20 && val <= 300)) { feldFehler(inp, fehler, 'Bitte 20–300 kg eingeben, z.B. 79,5'); inp.focus(); return; }
    feldFehler(inp, fehler, '');
    btn.disabled = true;
    try {
        const r = await fetch('/api/weight.php', {
            method: 'POST', headers: {'Content-Type':'application/json'},
            body: JSON.stringify({ kg: val, datum: heuteISO() }),
        });
        const d = await r.json();
        if (!d.ok) throw new Error(d.error);
        inp.value = de(val);
        icon.className = 'bi bi-check2-all';
        await profilAuffrischen();
        if ($id('gewichtHistorieWrap').hidden === false) loadGewichtHistorie();
        setTimeout(() => { icon.className = 'bi bi-check-lg'; }, 1200);
    } catch (e) {
        feldFehler(inp, fehler, e.message && !/fetch|JSON/i.test(e.message) ? e.message : 'Speichern fehlgeschlagen – bitte noch einmal versuchen');
    } finally { btn.disabled = false; }
}
$id('btnSaveGewicht').addEventListener('click', saveGewicht);
$id('gewichtInput').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); saveGewicht(); } });
$id('gewichtInput').addEventListener('input', () => feldFehler($id('gewichtInput'), $id('gewichtFehler'), ''));

// ── Gewicht: letzte 7 Einträge ────────────────────────────────────────────
$id('btnGewichtEintraege').addEventListener('click', e =>
    historieUmschalten(e.currentTarget, $id('gewichtHistorieWrap'), loadGewichtHistorie));

async function loadGewichtHistorie() {
    const list = $id('gewichtHistorieList');
    if (!list.children.length) list.innerHTML = '<div class="tile__sub">Lädt…</div>';
    try {
        const r = await fetch('/api/weight.php?limit=7', { cache: 'no-store' });
        const d = await r.json();
        if (!d.ok || !d.eintraege.length) { list.innerHTML = '<div class="tile__sub">Keine Einträge</div>'; return; }
        list.replaceChildren(...d.eintraege.map(e => {
            const kg = de(parseFloat(e.kg));
            return miniZeile({
                html: `<span class="mini-swipe__date">${tagKurz(e.datum)}</span><b>${kg} kg</b>`,
                delLabel: `Gewicht ${kg} kg vom ${tagMonat(e.datum)} löschen`,
                onDelete: item => loeschenMitRueckgaengig({
                    rows: [item],
                    text: `Gewicht vom ${tagMonat(e.datum)} gelöscht`,
                    frage: `Gewicht ${kg} kg vom ${tagMonat(e.datum)} löschen?`,
                    loeschen: keepalive => fetch('/api/weight.php', {
                        method: 'DELETE', headers: {'Content-Type':'application/json'},
                        body: JSON.stringify({ id: e.id }), keepalive,
                    }).then(r => r.json()),
                    fertig: () => { loadGewichtHistorie(); profilAuffrischen(); },
                }),
            });
        }));
    } catch (err) {
        list.innerHTML = '<div class="tile__sub text-danger">Fehler beim Laden</div>';
    }
}

// ── Aktivität speichern ───────────────────────────────────────────────────
// Tag aus ?datum (Nachtragen) – sonst heute, erst beim Speichern bestimmt
const aktivDatum = () => $id('aktivitaet').dataset.datum || heuteISO();

async function saveAktiv() {
    const kcalEl = $id('aktivKcal'), fehler = $id('aktivFehler');
    const kcal = parseInt(kcalEl.value, 10);
    const bez  = $id('aktivBezeichnung').value.trim() || 'Training';
    const btn  = $id('btnSaveAktiv'), icon = $id('aktivIcon');
    if (!(kcal >= 1 && kcal <= 10000)) { feldFehler(kcalEl, fehler, 'Bitte 1–10.000 kcal eingeben'); kcalEl.focus(); return; }
    feldFehler(kcalEl, fehler, '');
    btn.disabled = true;
    try {
        const datum = aktivDatum();
        const r = await fetch('/api/activity.php', {
            method: 'POST', headers: {'Content-Type':'application/json'},
            body: JSON.stringify({ kcal, bezeichnung: bez, datum }),
        });
        const d = await r.json();
        if (!d.ok) throw new Error(d.error);
        icon.className = 'bi bi-check2-all';
        kcalEl.value = '';
        $id('aktivBezeichnung').value = '';
        $id('aktivStatus').textContent = `Gespeichert: ${bez} · ${kcal.toLocaleString('de-DE')} kcal`
            + (datum === heuteISO() ? ' – zählt zum Ziel heute.' : ` für ${tagKurz(datum)}`);
        setTimeout(() => { icon.className = 'bi bi-plus-lg'; }, 1200);
        if (!$id('aktivHistorieWrap').hidden) loadAktivHistorie();
        profilAuffrischen();
    } catch (e) {
        feldFehler(kcalEl, fehler, e.message && !/fetch|JSON/i.test(e.message) ? e.message : 'Speichern fehlgeschlagen – bitte noch einmal versuchen');
    } finally { btn.disabled = false; }
}
$id('btnSaveAktiv').addEventListener('click', saveAktiv);
$id('aktivKcal').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); saveAktiv(); } });
$id('aktivKcal').addEventListener('input', () => feldFehler($id('aktivKcal'), $id('aktivFehler'), ''));
$id('aktivBezeichnung').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); $id('aktivKcal').focus(); } });

// ── Aktivität: letzte 7 Einträge ──────────────────────────────────────────
$id('btnAktivEintraege').addEventListener('click', e =>
    historieUmschalten(e.currentTarget, $id('aktivHistorieWrap'), loadAktivHistorie));

async function loadAktivHistorie() {
    const list = $id('aktivHistorieList');
    if (!list.children.length) list.innerHTML = '<div class="tile__sub">Lädt…</div>';
    try {
        const r = await fetch('/api/activity.php?limit=7', { cache: 'no-store' });
        const d = await r.json();
        const eintraege = d.ok ? d.eintraege : [];
        if (!eintraege.length) { list.innerHTML = '<div class="tile__sub">Keine Einträge</div>'; return; }
        list.replaceChildren(...eintraege.map(e => {
            // Schritte/API kommen von der Uhr (Pebble), der Rest ist von Hand erfasst
            const uhr = e.quelle === 'schritte' || e.quelle === 'api';
            const quelle = uhr ? '<i class="bi bi-smartwatch" aria-hidden="true"></i> Uhr'
                               : '<i class="bi bi-pencil" aria-hidden="true"></i> manuell';
            return miniZeile({
                html: `<span class="mini-swipe__text">${escHtml(e.bezeichnung)}<small>${tagKurz(e.datum)} · ${quelle}</small></span>
                       <b>${Number(e.kcal).toLocaleString('de-DE')} kcal</b>`,
                delLabel: `Aktivität ${e.bezeichnung}, ${e.kcal} kcal vom ${tagMonat(e.datum)} löschen`,
                onDelete: item => loeschenMitRueckgaengig({
                    rows: [item],
                    text: `${e.bezeichnung} gelöscht`,
                    frage: `${e.bezeichnung} (${e.kcal} kcal) löschen?`,
                    loeschen: keepalive => fetch('/api/activity.php', {
                        method: 'DELETE', headers: {'Content-Type':'application/json'},
                        body: JSON.stringify({ id: e.id }), keepalive,
                    }).then(r => r.json()),
                    fertig: () => { loadAktivHistorie(); profilAuffrischen(); },
                }),
            });
        }));
    } catch (err) {
        list.innerHTML = '<div class="tile__sub text-danger">Fehler beim Laden</div>';
    }
}

// Quick Action „Gewicht eintragen“ (Manifest-Shortcut → /profil.php?focus=gewicht)
if (new URLSearchParams(location.search).get('focus') === 'gewicht') {
    const inp = $id('gewichtInput');
    inp.scrollIntoView({ block: 'center' });
    inp.focus();
    inp.select();
    history.replaceState(null, '', location.pathname);
}
</script>

<?php renderFooter('profil'); ?>
