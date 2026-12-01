<?php
/**
 * Gemeinsame Anzeige- und Berechnungs-Helfer für Heute, Erfassen und Profil.
 */
require_once __DIR__ . '/bmr.php';

/**
 * Auswählbare Startseiten (Einstellungen → Ansicht). Schlüssel = Wert in
 * profil.startseite, nur diese Pfade sind als Ziel von start.php erlaubt.
 */
function startseiten(): array {
    return [
        'heute'    => ['label' => 'Heute',    'pfad' => '/index.php'],
        'erfassen' => ['label' => 'Erfassen', 'pfad' => '/log.php'],
        'gerichte' => ['label' => 'Gerichte', 'pfad' => '/gerichte.php'],
        'profil'   => ['label' => 'Profil',   'pfad' => '/profil.php'],
    ];
}

/**
 * Geschätzte Schrittlänge in cm aus der Körpergröße (gängige Faustformel:
 * Männer × 0,415, Frauen × 0,413).
 */
function schrittlaengeAutoCm(array $profil): float {
    $faktor = ($profil['geschlecht'] ?? 'm') === 'w' ? 0.413 : 0.415;
    return round((int)($profil['groesse_cm'] ?? 175) * $faktor, 1);
}

/** Schrittlänge in Metern: eigener Wert aus dem Profil, sonst automatisch. */
function schrittlaengeM(array $profil): float {
    $cm = (float)($profil['schrittlaenge_cm'] ?? 0);
    return ($cm > 0 ? $cm : schrittlaengeAutoCm($profil)) / 100;
}

/** Ganzzahl mit deutschem Tausenderpunkt: 1253 → „1.253“ */
function fmtZahl(float $n): string {
    return number_format(round($n), 0, ',', '.');
}

/** Menge ohne überflüssige Nachkommastellen: 60.0 → „60“, 12.5 → „12,5“ */
function fmtMenge(float $g): string {
    return rtrim(rtrim(number_format($g, 1, ',', ''), '0'), ',');
}

/**
 * Exponentiell gewichteter gleitender Durchschnitt – gleiche Logik wie im
 * Gewichtschart (profil.php): alpha dynamisch, mehr Punkte → stärker glätten.
 */
function ewma(array $werte, ?float $alpha = null): array {
    if (!$werte) return [];
    $alpha ??= max(0.1, min(0.4, 2 / (count($werte) + 1)));
    $out = [$werte[0]];
    for ($i = 1; $i < count($werte); $i++) {
        $out[] = $alpha * $werte[$i] + (1 - $alpha) * $out[$i - 1];
    }
    return $out;
}

/**
 * Alle Gewichtsmessungen mit Trendwert, älteste zuerst.
 *
 * Der Trend (EWMA) läuft immer über die GESAMTE Historie; Ansichten wie
 * „30 Tage“ schneiden daraus nur ihren Ausschnitt aus. Würde man ihn je
 * Zeitfenster neu berechnen, hinge der „aktuelle Trend“ vom gewählten
 * Fenster ab (Startwert = erste Wiegung im Fenster, alpha je nach Anzahl)
 * und Heute, Profil und Verlauf zeigten unterschiedliche Werte.
 *
 * @return array<int,array{datum:string,kg:float,trend:float}>
 */
function gewichtsTrend(mysqli $db, int $userId): array {
    $st = $db->prepare("SELECT datum, kg FROM gewicht WHERE user_id = ? ORDER BY datum, id");
    $st->bind_param('i', $userId);
    $st->execute();
    $rows  = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $trend = ewma(array_map(fn($r) => (float)$r['kg'], $rows));
    return array_map(fn($r, $t) => ['datum' => $r['datum'], 'kg' => (float)$r['kg'], 'trend' => round($t, 2)],
                     $rows, $trend);
}

/** SVG-Polyline-Punkte für eine Sparkline in einer Box von $w × $h. */
/**
 * $min/$max optional: fester Wertebereich der y-Achse (z.B. wie im
 * Gewichtschart des Profils), sonst wird auf min..max der Werte gestreckt.
 */
function sparklinePoints(array $werte, int $w, int $h, int $pad = 3, ?float $min = null, ?float $max = null): string {
    $n = count($werte);
    if ($n < 2) return '';
    $min ??= min($werte); $max ??= max($werte);
    $span = ($max - $min) ?: 1;
    $pts = [];
    foreach (array_values($werte) as $i => $v) {
        $x = round($i / ($n - 1) * $w, 1);
        $y = round($pad + (1 - ($v - $min) / $span) * ($h - 2 * $pad), 1);
        $pts[] = "$x,$y";
    }
    return implode(' ', $pts);
}

/** CSS-Klasse für den Quellen-Punkt eines Eintrags. */
function entrySourceClass(?int $gerichtId, ?string $quelle, ?int $produktId): string {
    if ($gerichtId)                              return 'src-dish';
    if ($produktId === null && $quelle === null) return 'src-quick';
    if ($quelle === 'manuell' || $quelle === null) return 'src-man';
    return 'src-scan';
}

/** Lesbares Quell-Label zu entrySourceClass(). */
function entrySourceLabel(string $cls): string {
    return ['src-dish' => 'Gericht', 'src-quick' => 'Schnell', 'src-man' => 'Manuell', 'src-scan' => 'Barcode'][$cls] ?? '';
}

/**
 * Gewicht für die Zielrechnung am $datum: Trendwert (EWMA über die gesamte
 * Historie, siehe gewichtsTrend()) der letzten Wiegung an/vor dem Tag.
 * $trend aufsteigend; $i merkt die Position für fortlaufende Aufrufe.
 * @return array{0:?float,1:?string} [kg (0,1 gerundet), Datum der Wiegung]
 */
function trendKgAm(array $trend, string $datum, int &$i = 0): array {
    while ($i < count($trend) && $trend[$i]['datum'] <= $datum) $i++;
    return $i ? [round($trend[$i - 1]['trend'], 1), $trend[$i - 1]['datum']] : [null, null];
}

/**
 * Die eine Zielrechnung: manuelles Tagesziel hat Vorrang, sonst
 * TDEE(Trendgewicht) − Defizit (min. 1200), sonst TAGESZIEL_KCAL;
 * Aktivitätskalorien kommen obendrauf.
 */
function zielRechnung(array $profil, ?float $kg, ?string $kgDatum, ?int $manuell, int $aktiv): array {
    $b       = bmrDetails($profil ?: null, $kg);
    $key     = aktivitaetKey($profil);
    $defizit = (int)($profil['defizit_kcal'] ?? 500);
    $untergrenze = false;
    if ($manuell !== null)  $basis = $manuell;
    elseif ($b) {           $basis = max(1200, $b['tdee'] - $defizit);
                            $untergrenze = $b['tdee'] - $defizit < 1200; }
    else                    $basis = TAGESZIEL_KCAL;
    return [
        'kg'              => $kg,
        'kgDatum'         => $kgDatum,
        'bmr'             => $b['bmr'] ?? null,
        'aktivitaet'      => $key,
        'aktivitaetLabel' => AKTIVITAET_FAKTOREN[$key][1],
        'faktor'          => AKTIVITAET_FAKTOREN[$key][0],
        'tdee'            => $b['tdee'] ?? null,
        'defizit'         => $defizit,
        'manuell'         => $manuell,
        'untergrenze'     => $untergrenze,
        'standard'        => !$b && $manuell === null,
        'basis'           => $basis,
        'aktiv'           => $aktiv,
        'ziel'            => $basis + $aktiv,
    ];
}

/** Aufschlüsselung des Tagesziels für $datum (Y-m-d) – eine Quelle für alle Seiten. */
function tagesZielDetails(mysqli $db, int $userId, array $profil, string $datum): array {
    $st = $db->prepare("SELECT
        (SELECT kcal_ziel FROM tagesziele WHERE user_id = ? AND datum = ? LIMIT 1) AS manuell,
        (SELECT COALESCE(SUM(kcal), 0) FROM aktivitaet_log WHERE user_id = ? AND datum = ?) AS aktiv");
    $st->bind_param('isis', $userId, $datum, $userId, $datum);
    $st->execute();
    $r = $st->get_result()->fetch_assoc();
    [$kg, $kgDatum] = trendKgAm(gewichtsTrend($db, $userId), $datum);
    return zielRechnung($profil, $kg, $kgDatum,
                        $r['manuell'] !== null ? (int)$r['manuell'] : null, (int)round($r['aktiv']));
}

/**
 * Tageswerte (Summen, Aktivität, Gewicht, Ziel) für einen Datumsbereich.
 * Ziel je Tag über zielRechnung() mit dem Trendgewicht des Tages – dieselbe
 * Rechnung wie tagesZielDetails(). Vor der ersten Wiegung: kein Gewicht.
 *
 * @return array<string,array> nach Datum (Y-m-d) aufsteigend
 */
function ladeTageswerte(mysqli $db, int $userId, array $profil, string $von, string $bis): array {
    $q = function (string $sql, string $types, ...$args) use ($db) {
        $st = $db->prepare($sql);
        $st->bind_param($types, ...$args);
        $st->execute();
        return $st->get_result()->fetch_all(MYSQLI_ASSOC);
    };

    $summen = array_column($q("
        SELECT datum, SUM(kcal) AS kcal, SUM(eiweiss) AS eiweiss, SUM(fett) AS fett,
               SUM(kh) AS kh, COUNT(*) AS anzahl
        FROM eintraege WHERE user_id = ? AND datum BETWEEN ? AND ?
        GROUP BY datum", 'iss', $userId, $von, $bis), null, 'datum');

    $aktiv = array_column($q("
        SELECT datum, SUM(kcal) AS kcal FROM aktivitaet_log
        WHERE user_id = ? AND datum BETWEEN ? AND ? GROUP BY datum",
        'iss', $userId, $von, $bis), 'kcal', 'datum');

    $manuell = array_column($q("
        SELECT datum, kcal_ziel FROM tagesziele
        WHERE user_id = ? AND datum BETWEEN ? AND ?",
        'iss', $userId, $von, $bis), 'kcal_ziel', 'datum');

    $trend = gewichtsTrend($db, $userId);
    $gi    = 0;
    $out   = [];
    for ($d = new DateTime($von), $end = new DateTime($bis); $d <= $end; $d->modify('+1 day')) {
        $datum = $d->format('Y-m-d');
        [$kg, $kgDatum] = trendKgAm($trend, $datum, $gi);
        $akt  = (int)round($aktiv[$datum] ?? 0);
        $z    = zielRechnung($profil, $kg, $kgDatum,
                             isset($manuell[$datum]) ? (int)$manuell[$datum] : null, $akt);
        $s    = $summen[$datum] ?? null;
        $kcal = (float)($s['kcal'] ?? 0);
        $out[$datum] = [
            'datum'     => $datum,
            'kcal'      => $kcal,
            'eiweiss'   => (float)($s['eiweiss'] ?? 0),
            'fett'      => (float)($s['fett'] ?? 0),
            'kh'        => (float)($s['kh'] ?? 0),
            'anzahl'    => (int)($s['anzahl'] ?? 0),
            'aktivKcal' => $akt,
            'kg'        => $kg,
            'basisZiel' => $z['basis'],
            'ziel'      => $z['ziel'],
            'uebrig'    => $z['ziel'] - $kcal,
            'leer'      => !$s,
        ];
    }
    return $out;
}

/** Mini-Ring (SVG) für Wochenstreifen. $anteil 0..1, $over = Ziel überschritten. */
function miniRing(float $anteil, bool $over, int $size = 30): string {
    $r = ($size - 6) / 2; $c = round(2 * M_PI * $r, 2);
    $off = round($c * (1 - max(0, min(1, $anteil))), 2);
    $mid = $size / 2;
    $cls = $over ? 'ws-bar over' : 'ws-bar';
    $bar = $anteil > 0 ? "<circle class=\"$cls\" cx=\"$mid\" cy=\"$mid\" r=\"$r\" stroke-dasharray=\"$c\" stroke-dashoffset=\"$off\"/>" : '';
    return "<svg width=\"$size\" height=\"$size\" viewBox=\"0 0 $size $size\" aria-hidden=\"true\"><circle class=\"ws-track\" cx=\"$mid\" cy=\"$mid\" r=\"$r\"/>$bar</svg>";
}

/** Kurzer Wochentag (Mo, Di, …) für ein Y-m-d-Datum. */
function wochentagKurz(string $datum): string {
    return ['So','Mo','Di','Mi','Do','Fr','Sa'][(int)date('w', strtotime($datum))];
}

/** Langes Datum „Donnerstag, 22. Oktober“ für ein Y-m-d-Datum. */
function datumLang(string $datum): string {
    $t = strtotime($datum);
    return ['Sonntag','Montag','Dienstag','Mittwoch','Donnerstag','Freitag','Samstag'][(int)date('w', $t)]
        . ', ' . date('j', $t) . '. '
        . ['Januar','Februar','März','April','Mai','Juni','Juli','August','September','Oktober','November','Dezember'][(int)date('n', $t) - 1];
}

/**
 * Gewählter Buchungstag aus der URL: ?tag=morgen oder ?datum=Y-m-d (Nachtragen
 * aus der Tagesansicht, höchstens bis morgen) – sonst heute.
 */
function buchungsTag(): string {
    $heute  = date('Y-m-d');
    $morgen = date('Y-m-d', strtotime('+1 day'));
    if (($_GET['tag'] ?? '') === 'morgen') return $morgen;
    $d = $_GET['datum'] ?? '';
    return gueltigesDatum($d) && $d <= $morgen ? $d : $heute;
}

/** Y-m-d und ein echtes Kalenderdatum? */
function gueltigesDatum(string $d): bool {
    return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
}

/** Link zum Erfassen für einen Tag (heute ohne Parameter). */
function erfassenLink(string $datum, string $seite = '/log.php'): string {
    if ($datum === date('Y-m-d')) return $seite;
    return $seite . ($datum === date('Y-m-d', strtotime('+1 day')) ? '?tag=morgen' : '?datum=' . $datum);
}

/**
 * Umschalter „Heute | Morgen“ für Erfassen und Gerichte: auf welchen Tag
 * Einträge gebucht werden (Logik in app.js, setBuchungsTag()). Vorgeplante
 * Einträge sind ganz normale Einträge mit dem Datum von morgen – sie zählen
 * erst morgen und stehen bis dahin in der Karte „Morgen“ auf „Heute“.
 * Kommt man aus der Tagesansicht eines anderen Tages (?datum=…), steht dieser
 * Tag als dritte Wahl daneben (Nachtragen).
 */
function renderTagSwitch(string $datum): void {
    $h = date('Y-m-d');
    $m = date('Y-m-d', strtotime('+1 day'));
    $tag = $datum === $h ? 'heute' : ($datum === $m ? 'morgen' : 'datum');
    // ohne $label steht nur das Datum im Knopf; „Nachtragen“ ohne Datum (steht im Hinweis darunter)
    $btn = function (string $t, string $d, string $label, string $icon, string $hint) use ($tag) {
        $kurz = $t === 'datum' ? '' : wochentagKurz($d) . ' ' . date('j.', strtotime($d));
        printf('<button type="button" role="tab" data-tag="%s" data-datum="%s" data-hint="%s" class="%s">%s%s</button>',
            $t, $d, htmlspecialchars($hint), $t === $tag ? 'active' : '',
            $icon ? '<i class="bi ' . $icon . '"></i> ' : '', $label ? $label . ($kurz ? ' <small>' . $kurz . '</small>' : '') : $kurz);
    };
?>
<div class="seg tag-seg" id="tagSeg" data-tag="<?= $tag ?>" role="tablist" aria-label="Eintragen für">
    <?php if ($tag === 'datum') $btn('datum', $datum, 'Nachtragen', '', 'Wird für <b>' . datumLang($datum) . '</b> nachgetragen.'); ?>
    <?php $btn('heute', $h, 'Heute', '', ''); ?>
    <?php $btn('morgen', $m, 'Morgen', 'bi-calendar-plus', 'Wird für <b>' . datumLang($m) . '</b> vorgeplant und zählt erst morgen.'); ?>
</div>
<p class="tag-hint" id="tagHint" <?= $tag === 'heute' ? 'hidden' : '' ?>></p>
<?php }
