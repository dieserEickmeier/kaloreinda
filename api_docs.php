<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
$currentUser = requireLogin();

// Persönlichen API-Key laden (und ggf. erstmalig generieren)
$db   = db();
$stmt = $db->prepare("SELECT api_key FROM users WHERE id = ?");
$stmt->bind_param('i', $currentUser['id']);
$stmt->execute();
$row  = $stmt->get_result()->fetch_assoc();
$apiKey = $row['api_key'] ?? null;

// Falls noch kein Key vorhanden (z.B. alter Account vor der Migration),
// jetzt einen generieren und speichern.
if (!$apiKey) {
    $apiKey = bin2hex(random_bytes(32));
    $upd = $db->prepare("UPDATE users SET api_key = ? WHERE id = ?");
    $upd->bind_param('si', $apiKey, $currentUser['id']);
    $upd->execute();
}
renderHeader('API-Dokumentation', 'profil');
?>

<?php renderPageHeader('API', '', 'Dokumentation', '/einstellungen.php'); ?>

<div class="api-docs" style="padding:0 0 2rem;">

<p style="color:var(--muted);font-size:.9rem;margin:0 1.2rem 1.25rem;">
    Beide Endpunkte akzeptieren Anfragen von externen Apps (z.B. Apple Health Shortcuts,
    Home Assistant, Scriptable). Authentifizierung per API-Key.
</p>

<!-- ── Authentifizierung ─────────────────────────────────────── -->
<div class="kt-card" style="margin-bottom:1rem;">
    <div style="font-size:.78rem;color:var(--muted);font-weight:600;text-transform:uppercase;
                letter-spacing:.05em;margin-bottom:.75rem;">Authentifizierung</div>
    <p style="font-size:.88rem;margin-bottom:.5rem;">
        Jede externe Anfrage benötigt den API-Key, auf einem dieser Wege:
    </p>
    <ul style="font-size:.85rem;margin:0 0 .75rem;padding-left:1.2rem;line-height:1.7;">
        <li><code>Authorization: Bearer &lt;key&gt;</code> Header</li>
        <li><code>X-Api-Key: &lt;key&gt;</code> Header</li>
        <li><code>api_key</code> Feld im JSON-Body (nur POST/DELETE)</li>
        <li><code>?api_key=&lt;key&gt;</code> in der URL – nur zum Testen, der Key landet sonst in Logs</li>
    </ul>
    <p style="font-size:.85rem;color:var(--muted);margin-bottom:.75rem;">
        Der Key bestimmt das Konto – eine <code>user_id</code> wird nicht gebraucht.
        Ungültiger oder fehlender Key: HTTP 401.
    </p>
    <p style="font-size:.78rem;color:var(--muted);margin-bottom:.5rem;">Dein API-Key:</p>
    <div style="background:var(--surface2);border-radius:10px;padding:.6rem .85rem;
                font-family:monospace;font-size:.82rem;word-break:break-all;
                color:var(--accent);"><?= htmlspecialchars($apiKey) ?></div>
</div>

<!-- ── Basis-URL ─────────────────────────────────────────────── -->
<div class="kt-card" style="margin-bottom:1rem;">
    <div style="font-size:.78rem;color:var(--muted);font-weight:600;text-transform:uppercase;
                letter-spacing:.05em;margin-bottom:.5rem;">Basis-URL</div>
    <code style="font-size:.85rem;color:var(--accent);">https://k.eick-hoff.de/api/</code>
</div>

<!-- ── Gewicht API ───────────────────────────────────────────── -->
<div style="font-size:1.05rem;font-weight:700;margin:1.5rem 1.2rem .75rem;
            display:flex;align-items:center;gap:.5rem;">
    <i class="bi bi-graph-up text-accent"></i> Gewicht
    <code style="font-size:.75rem;background:var(--surface2);padding:.15rem .5rem;
                 border-radius:6px;color:var(--muted);">weight.php</code>
</div>

<?php
$endpoints = [
    [
        'method' => 'GET',
        'path'   => 'weight.php?limit=30',
        'desc'   => 'Letzte N Gewichtseinträge abrufen',
        'params' => [
            'limit' => 'Anzahl Einträge, neueste zuerst (1–365, Standard: 30)',
            'datum' => 'Alternativ: einzelnen Tag abrufen (YYYY-MM-DD) – Antwort dann {"ok":true,"eintrag":{…}}, bzw. "eintrag":null ohne Messung',
        ],
        'example_req' => null,
        'example_res' => '{"ok":true,"eintraege":[{"id":1,"datum":"2026-06-22","kg":"82.50"}]}',
    ],
    [
        'method' => 'POST',
        'path'   => 'weight.php',
        'desc'   => 'Gewicht eintragen – ein Wert pro Tag, ein vorhandener wird überschrieben',
        'params' => [
            'kg'    => 'Gewicht in kg (über 20 und unter 300, sonst HTTP 400)',
            'datum' => 'Optional, YYYY-MM-DD (Standard: heute)',
        ],
        'example_req' => '{"kg": 82.5, "datum": "2026-06-22", "api_key": "..."}',
        'example_res' => '{"ok":true,"datum":"2026-06-22","kg":82.5}',
    ],
    [
        'method' => 'DELETE',
        'path'   => 'weight.php',
        'desc'   => 'Eintrag löschen',
        'params' => [],
        'example_req' => '{"id": 42, "api_key": "..."}',
        'example_res' => '{"ok":true,"affected":1}',
    ],
];
foreach ($endpoints as $ep): ?>
<div class="kt-card" style="margin-bottom:.75rem;">
    <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.5rem;">
        <span style="background:<?= $ep['method']==='GET' ? 'var(--prot)' : ($ep['method']==='POST' ? 'var(--accent)' : 'var(--danger)') ?>;
                     color:<?= $ep['method']==='POST' ? 'var(--accent-ink)' : '#06121a' ?>;font-size:.72rem;font-weight:700;padding:.15rem .45rem;
                     border-radius:5px;"><?= $ep['method'] ?></span>
        <code style="font-size:.8rem;color:var(--text);">/api/<?= $ep['path'] ?></code>
    </div>
    <p style="font-size:.85rem;color:var(--muted);margin-bottom:<?= empty($ep['params']) && !$ep['example_req'] ? '0' : '.75rem' ?>;">
        <?= $ep['desc'] ?>
    </p>
    <?php if (!empty($ep['params'])): ?>
    <div style="font-size:.75rem;color:var(--muted);margin-bottom:.5rem;font-weight:600;">Parameter</div>
    <?php foreach ($ep['params'] as $k => $v): ?>
    <div style="display:flex;gap:.5rem;font-size:.78rem;margin-bottom:.2rem;">
        <code style="color:var(--accent);flex-shrink:0;"><?= $k ?></code>
        <span style="color:var(--muted);"><?= $v ?></span>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
    <?php if ($ep['example_req']): ?>
    <div style="font-size:.75rem;color:var(--muted);margin:.6rem 0 .25rem;font-weight:600;">Body (JSON)</div>
    <pre style="background:var(--surface2);border-radius:8px;padding:.6rem .75rem;
                font-size:.72rem;overflow-x:auto;margin:0;"><?= htmlspecialchars($ep['example_req']) ?></pre>
    <?php endif; ?>
    <div style="font-size:.75rem;color:var(--muted);margin:.6rem 0 .25rem;font-weight:600;">Antwort</div>
    <pre style="background:var(--surface2);border-radius:8px;padding:.6rem .75rem;
                font-size:.72rem;overflow-x:auto;margin:0;"><?= htmlspecialchars($ep['example_res']) ?></pre>
</div>
<?php endforeach; ?>

<!-- ── Aktivitäten API ───────────────────────────────────────── -->
<div style="font-size:1.05rem;font-weight:700;margin:1.5rem 1.2rem .75rem;
            display:flex;align-items:center;gap:.5rem;">
    <i class="bi bi-fire text-accent"></i> Aktivitätskalorien
    <code style="font-size:.75rem;background:var(--surface2);padding:.15rem .5rem;
                 border-radius:6px;color:var(--muted);">activity.php</code>
</div>

<?php
$actEndpoints = [
    [
        'method' => 'GET',
        'path'   => 'activity.php?datum=2026-06-22&exclude_workout=1',
        'desc'   => 'Aktivitäten eines Tages abrufen (inkl. Summe)',
        'params' => [
            'datum'           => 'Datum (YYYY-MM-DD, Standard: heute)',
            'days'            => 'Alternativ: alle Einträge der letzten N Tage in einem Aufruf (1–90) – Antwort dann mit "days" statt "datum"',
            'exclude_workout' => 'Optional, 1/true: Einträge mit Bezeichnung "Workout" werden weder zurückgegeben noch summiert (Standard: alle Einträge)',
        ],
        'example_req' => null,
        'example_res' => '{"ok":true,"datum":"2026-06-22","exclude_workout":false,"total_kcal":350,"eintraege":[{"id":1,"datum":"2026-06-22","bezeichnung":"Laufen 5km","kcal":350,"erstellt_am":"2026-06-22 18:04:11"}]}',
    ],
    [
        'method' => 'POST',
        'path'   => 'activity.php',
        'desc'   => 'Aktivität eintragen',
        'params' => [
            'kcal'        => 'Ganze kcal (1–10000, sonst HTTP 400)',
            'bezeichnung' => 'Optional (Standard: „Training“)',
            'datum'       => 'Optional, YYYY-MM-DD (Standard: heute)',
            'ersetzen'    => 'Optional, true: ersetzt per API angelegte Einträge mit gleicher Bezeichnung an diesem Tag (z.B. „Aktive Energie“ mehrmals täglich senden). In der App erfasste Einträge bleiben.',
        ],
        'example_req' => '{"kcal": 350, "bezeichnung": "Laufen 5km", "datum": "2026-06-22", "api_key": "..."}',
        'example_res' => '{"ok":true,"id":1,"datum":"2026-06-22","bezeichnung":"Laufen 5km","kcal":350,"ersetzt":0}',
    ],
    [
        'method' => 'POST',
        'path'   => 'activity.php',
        'desc'   => 'Schritte eintragen – der Server rechnet kcal = Schritte × Schrittlänge (m) × 0,00057 × Gewicht und ersetzt den Schritte-Eintrag des Tages. Schrittlänge aus den Einstellungen (leer = Körpergröße × 0,415 bzw. 0,413), Gewicht = Trendgewicht (geglättet) an/vor dem Tag. Darf beliebig oft mit dem aktuellen Tagesstand aufgerufen werden. Die Antwort enthält die Tagesbilanz wie auf „Heute“: aktiv_gesamt, gegessen, ziel und uebrig (kcal).',
        'params' => [
            'schritte'    => 'Schritte des Tages gesamt (0–200000; 0 entfernt den Eintrag)',
            'datum'       => 'Optional, YYYY-MM-DD (Standard: heute)',
            'bezeichnung' => 'Optional (Standard: „Schritte“)',
        ],
        'example_req' => '{"schritte": 8432, "api_key": "..."}',
        'example_res' => '{"ok":true,"id":46,"datum":"2026-06-22","bezeichnung":"Schritte","schritte":8432,"schrittlaenge_m":0.755,"kg":81.7,"kcal":296,"ersetzt":1,"aktiv_gesamt":296,"gegessen":1240,"ziel":2386,"uebrig":1146}',
    ],
    [
        'method' => 'DELETE',
        'path'   => 'activity.php',
        'desc'   => 'Aktivität löschen',
        'params' => [],
        'example_req' => '{"id": 1, "api_key": "..."}',
        'example_res' => '{"ok":true,"affected":1}',
    ],
];
foreach ($actEndpoints as $ep): ?>
<div class="kt-card" style="margin-bottom:.75rem;">
    <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.5rem;">
        <span style="background:<?= $ep['method']==='GET' ? 'var(--prot)' : ($ep['method']==='POST' ? 'var(--accent)' : 'var(--danger)') ?>;
                     color:<?= $ep['method']==='POST' ? 'var(--accent-ink)' : '#06121a' ?>;font-size:.72rem;font-weight:700;padding:.15rem .45rem;
                     border-radius:5px;"><?= $ep['method'] ?></span>
        <code style="font-size:.8rem;color:var(--text);">/api/<?= $ep['path'] ?></code>
    </div>
    <p style="font-size:.85rem;color:var(--muted);margin-bottom:<?= empty($ep['params']) && !$ep['example_req'] ? '0' : '.75rem' ?>;">
        <?= $ep['desc'] ?>
    </p>
    <?php if (!empty($ep['params'])): ?>
    <div style="font-size:.75rem;color:var(--muted);margin-bottom:.5rem;font-weight:600;">Parameter</div>
    <?php foreach ($ep['params'] as $k => $v): ?>
    <div style="display:flex;gap:.5rem;font-size:.78rem;margin-bottom:.2rem;">
        <code style="color:var(--accent);flex-shrink:0;"><?= $k ?></code>
        <span style="color:var(--muted);"><?= $v ?></span>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
    <?php if ($ep['example_req']): ?>
    <div style="font-size:.75rem;color:var(--muted);margin:.6rem 0 .25rem;font-weight:600;">Body (JSON)</div>
    <pre style="background:var(--surface2);border-radius:8px;padding:.6rem .75rem;
                font-size:.72rem;overflow-x:auto;margin:0;"><?= htmlspecialchars($ep['example_req']) ?></pre>
    <?php endif; ?>
    <div style="font-size:.75rem;color:var(--muted);margin:.6rem 0 .25rem;font-weight:600;">Antwort</div>
    <pre style="background:var(--surface2);border-radius:8px;padding:.6rem .75rem;
                font-size:.72rem;overflow-x:auto;margin:0;"><?= htmlspecialchars($ep['example_res']) ?></pre>
</div>
<?php endforeach; ?>

<!-- ── Apple Shortcuts Beispiel ─────────────────────────────── -->
<div style="font-size:1.05rem;font-weight:700;margin:1.5rem 1.2rem .75rem;
            display:flex;align-items:center;gap:.5rem;">
    <i class="bi bi-apple text-accent"></i> Apple Shortcuts Beispiel
</div>
<div class="kt-card">
    <p style="font-size:.85rem;margin-bottom:.75rem;">
        Shortcut zum Eintragen eines Gewichts aus Apple Health:
    </p>
    <ol style="font-size:.82rem;color:var(--muted);padding-left:1.25rem;margin:0;line-height:2;">
        <li>Aktion: <strong>Gesundheitsmuster</strong> → Körpermasse abrufen (letzter Eintrag)</li>
        <li>Aktion: <strong>URL</strong> → <code>https://k.eick-hoff.de/api/weight.php</code></li>
        <li>Aktion: <strong>Wörterbuch</strong> mit Schlüsseln:
            <code>kg</code> (Messung) und <code>api_key</code> (s.o.)</li>
        <li>Aktion: <strong>Inhalt der URL abrufen</strong> → Methode: POST, Body: Wörterbuch als JSON</li>
    </ol>
    <p style="font-size:.85rem;margin:1.25rem 0 .75rem;">
        Shortcut für Schritte aus Apple Health (z.B. Pebble mit Health-Sync):
    </p>
    <ol style="font-size:.82rem;color:var(--muted);padding-left:1.25rem;margin:0;line-height:2;">
        <li>Aktion: <strong>Gesundheitsmuster suchen</strong> → Schritte, Startdatum „heute“, gruppiert nach Tag</li>
        <li>Aktion: <strong>Statistik berechnen</strong> → Summe der Schritte</li>
        <li>Aktion: <strong>Wörterbuch</strong> mit Schlüsseln:
            <code>schritte</code> (Summe als Zahl) und <code>api_key</code> (s.o.)</li>
        <li>Aktion: <strong>Inhalt der URL abrufen</strong> → <code>https://k.eick-hoff.de/api/activity.php</code>, POST, Body: Wörterbuch als JSON</li>
        <li>Automation: beim Öffnen der App <em>und</em> täglich um 23:55 („Sofort ausführen“) – mehrfaches Senden ist unbedenklich, der Tageswert wird ersetzt.</li>
    </ol>
</div>

</div>

<?php renderFooter('profil'); ?>
