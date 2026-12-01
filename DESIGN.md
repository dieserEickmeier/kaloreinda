---
name: Kaloreinda
description: Kalorientracker als dunkles Sport-Cockpit – Tiefschwarz, Limette, Space Grotesk
colors:
  cockpit-black: "#09090b"
  panel: "#141417"
  panel-raised: "#1e1e23"
  panel-high: "#2a2a31"
  hairline: "#26262c"
  signal-lime: "#d4f53c"
  lime-ink: "#1a2000"
  lime-dim: "#9fbb1f"
  lime-wash: "rgba(212,245,60,.14)"
  chalk: "#f4f4f5"
  muted: "#a1a1aa"
  faint: "#71717a"
  protein-sky: "#38bdf8"
  fat-coral: "#fb7185"
  carb-violet: "#a78bfa"
  quick-amber: "#fbbf24"
  danger-coral: "#fb7185"
  danger-wash: "rgba(251,113,133,.16)"
typography:
  display:
    fontFamily: "'Space Grotesk Variable', 'Space Grotesk', -apple-system, BlinkMacSystemFont, 'Segoe UI', system-ui, sans-serif"
    fontSize: "4.1rem"
    fontWeight: 700
    lineHeight: 0.95
    letterSpacing: "-0.045em"
    fontFeature: "tnum"
  headline:
    fontFamily: "'Space Grotesk Variable', 'Space Grotesk', system-ui, sans-serif"
    fontSize: "1.6rem"
    fontWeight: 700
    letterSpacing: "-0.02em"
  title:
    fontFamily: "'Space Grotesk Variable', 'Space Grotesk', system-ui, sans-serif"
    fontSize: "1.25rem"
    fontWeight: 700
    lineHeight: 1.2
  body:
    fontFamily: "'Space Grotesk Variable', 'Space Grotesk', system-ui, sans-serif"
    fontSize: "16px"
    fontWeight: 400
    lineHeight: 1.45
  label:
    fontFamily: "'Space Grotesk Variable', 'Space Grotesk', system-ui, sans-serif"
    fontSize: "0.75rem"
    fontWeight: 600
    letterSpacing: "0.1em"
rounded:
  sm: "12px"
  input: "14px"
  button: "16px"
  card: "18px"
  sheet: "26px"
  pill: "99px"
spacing:
  gutter: "0.85rem"
  gutter-wide: "1.2rem"
  tile-gap: "0.55rem"
  card-pad: "1rem 1.1rem"
  nav-height: "64px"
components:
  button-primary:
    backgroundColor: "{colors.signal-lime}"
    textColor: "{colors.lime-ink}"
    rounded: "{rounded.button}"
    padding: "0.95rem 1rem"
    height: "3.1rem"
  button-secondary:
    backgroundColor: "{colors.panel-raised}"
    textColor: "{colors.chalk}"
    rounded: "{rounded.button}"
    padding: "0.95rem 1rem"
  button-danger:
    backgroundColor: "{colors.danger-wash}"
    textColor: "{colors.danger-coral}"
    rounded: "{rounded.button}"
  icon-button:
    backgroundColor: "{colors.panel}"
    textColor: "{colors.chalk}"
    size: "2.75rem"
  scan-button:
    backgroundColor: "{colors.signal-lime}"
    textColor: "{colors.lime-ink}"
    size: "3.6rem"
  card:
    backgroundColor: "{colors.panel}"
    rounded: "{rounded.card}"
    padding: "1rem 1.1rem"
  input:
    backgroundColor: "{colors.panel-raised}"
    textColor: "{colors.chalk}"
    rounded: "{rounded.input}"
    padding: "0.7rem 0.95rem"
    height: "2.9rem"
  chip:
    backgroundColor: "{colors.panel-raised}"
    textColor: "{colors.muted}"
    rounded: "{rounded.sm}"
    height: "2.6rem"
  chip-active:
    backgroundColor: "{colors.chalk}"
    textColor: "{colors.cockpit-black}"
  badge-accent:
    backgroundColor: "{colors.lime-wash}"
    textColor: "{colors.signal-lime}"
    rounded: "{rounded.pill}"
    padding: "0.25rem 0.7rem"
  sheet:
    backgroundColor: "{colors.panel}"
    rounded: "{rounded.sheet}"
    padding: "0.5rem 1.1rem 1.1rem"
---

# Design System: Kaloreinda

## Overview

**Creative North Star: "Das Sport-Cockpit"**

Kaloreinda sieht aus wie das Display eines Fitness-Trackers: tiefschwarzer Grund, gestufte dunkle Paneele und eine einzige Signalfarbe, Limette. Die Hauptrolle spielt die Zahl. Der Rest des Tages steht in großen, eng gesetzten Ziffern oben auf „Heute“, alles andere ordnet sich darunter in Kacheln, Zeitleisten und Balken.

Die Oberfläche ist dicht, aber nicht gedrängt: eine schmale Spalte von höchstens 480 px, die für das iPhone gebaut ist und mit dem Daumen bedient wird. Bedienelemente sind groß und direkt, mit kurzem, körperlichem Feedback beim Drücken statt dekorativer Effekte. Die Farben und die Schrift sind gesetzt und werden nicht verändert; Weiterentwicklung findet in Abständen, Ausrichtung und Logik der Anzeigen statt.

**Key Characteristics:**
- Nur dunkel; Tiefe entsteht durch Stufen von Grau, nicht durch Schatten.
- Limette als einzige Akzentfarbe für Handlung und „gut“; Koralle für „drüber“ und Löschen.
- Space Grotesk überall, Zahlen mit Tabellenziffern.
- Großzügige Rundungen (12–26 px) und Tippflächen ab etwa 44 px.
- Makros haben feste Farben: Protein Himmelblau, Fett Koralle, Kohlenhydrate Violett.

## Colors

Ein schwarzes Cockpit mit grauen Paneelen, einer Leuchtfarbe und vier Datenfarben.

### Primary
- **Signal-Limette** (signal-lime): Hauptaktion (Erfassen, Speichern, Scan-Knopf), aktiver Navigationspunkt, „noch übrig“, Bonus durch Aktivität, Fortschrittsringe der Woche, Fokus-Rand von Feldern. Text darauf ist immer **Limetten-Tinte** (lime-ink), nie Weiß.
- **Gedämpfte Limette** (lime-dim) und **Limetten-Schleier** (lime-wash): ruhigere Akzentflächen wie Badges und der Fokus-Ring.

### Secondary
- **Protein-Himmelblau** (protein-sky): Proteine, gescannte Einträge, Info.
- **Fett-Koralle** (fat-coral): Fett.
- **Kohlenhydrat-Violett** (carb-violet): Kohlenhydrate, Duplizieren.
- **Schnell-Bernstein** (quick-amber): Schnell-Einträge und Warnungen.

### Tertiary
- **Gefahr-Koralle** (danger-coral) mit **Gefahr-Schleier** (danger-wash): Über dem Ziel, Löschen, Fehler. Teilt sich den Ton mit Fett; die Bedeutung ergibt sich aus dem Ort.

### Neutral
- **Cockpit-Schwarz** (cockpit-black): Seitengrund, Statusleiste, Kopfzeile, Theme-Farbe der PWA.
- **Paneel** (panel), **Paneel erhöht** (panel-raised), **Paneel hoch** (panel-high): drei Flächenstufen für Karten, Felder/Chips und aktive Segmente.
- **Haarlinie** (hairline): 1-px-Ränder um Karten, Felder und die Navigation.
- **Kreide** (chalk): Text und Werte; außerdem „gegessen“ im Tagesbalken und aktive Chips.
- **Gedämpft** (muted): Beschriftungen, Einheiten, Meta-Zeilen. **Blass** (faint): Platzhalter, manuelle Einträge.

### Named Rules
**Die Eine-Leuchte-Regel.** Limette ist die einzige Akzentfarbe. Sie markiert, was man tun kann oder was gut läuft; sie wird nicht als Dekor verteilt.

**Die Feste-Makro-Regel.** Protein, Fett und Kohlenhydrate haben überall dieselbe Farbe, in Balken, Ringen, Chips und im OCR-Scan.

## Typography

**Display Font:** Space Grotesk Variable (mit -apple-system, system-ui)
**Body Font:** Space Grotesk Variable
**Label/Mono Font:** keine eigene; Zahlen nutzen Tabellenziffern (`tnum`)

**Character:** Eine einzige technische Grotesk mit leicht eigenwilligen Ziffern trägt alles, von der Riesenzahl bis zur Fußnote. Hierarchie entsteht über Größe, Gewicht und enges Spacing bei großen Graden.

### Hierarchy
- **Display** (display): die Hauptzahl „noch übrig“ auf Heute. Eng gesetzt, Einheit klein und gedämpft daneben (1rem, 500).
- **Headline** (headline): Seitentitel in der Kopfzeile.
- **Title** (title): Überschriften in Sheets und Modals; Kachelwerte 1.5rem/700, Plan-Werte 1.6rem/700.
- **Body** (body): Fließtext und Listen; Eintragsnamen .95rem/600, Meta-Zeilen .78rem gedämpft.
- **Label** (label): Abschnittsbeschriftungen in Großbuchstaben mit weitem Spacing (.1em, .12em über der großen Zahl); Kachel-Labels .78rem/500 ohne Großschreibung.

### Named Rules
**Die Tabellenziffern-Regel.** Jede Zahl, die sich ändert oder neben anderen steht (kcal, Uhrzeiten, Gramm), nutzt Tabellenziffern, damit nichts springt.

**Die Kleine-Einheit-Regel.** Einheiten (kcal, g, %) stehen kleiner, leichter und gedämpft hinter der Zahl.

## Layout

Eine zentrierte Spalte mit höchstens 480 px Breite. Karten haben 0.85rem seitlichen Abstand; Hero, Abschnittsbeschriftungen und die Kopfzeile ziehen weiter ein (1.2rem). Kacheln stehen im Bento-Raster mit zwei Spalten und 0.55rem Abstand, breite Kacheln über beide Spalten; drei Kennzahlen nebeneinander im Dreierraster.

Die Kopfzeile ist sticky unter der iOS-Statusleiste, deren Zone dauerhaft schwarz abgedeckt ist; als installierte App sitzt sie tiefer (Abstand oben 1.325rem). Unten liegt eine feste Icon-Navigation (64 px plus Safe Area) mit dem runden Scan-Knopf in der Mitte, der leicht nach oben ragt. Ab 560 px Breite öffnen Sheets mittig als Dialog statt von unten.

**Die Daumen-Regel.** Häufige Aktionen liegen unten oder in der Mitte der Spalte; Tippziele sind mindestens 2.5rem hoch, kleine Icon-Knöpfe bekommen eine unsichtbar vergrößerte Trefferfläche.

## Elevation & Depth

Kaloreinda ist flach. Tiefe entsteht durch die Flächenstufen Schwarz → Paneel → Paneel erhöht → Paneel hoch und durch 1-px-Haarlinien. Schatten gibt es nur in drei Funktionen: das Limetten-Glühen unter dem Scan-Knopf, den Fokus-Ring von Feldern und den Schatten schwebender Popover. Hinter Sheets wird der Grund abgedunkelt und leicht unscharf, die Navigation hat einen halbtransparenten, unscharfen Hintergrund.

### Shadow Vocabulary
- **Scan-Glühen** (`box-shadow: 0 8px 22px -8px rgba(212,245,60,.55)`): nur unter dem Scan-Knopf der Navigation.
- **Fokus-Ring** (`box-shadow: 0 0 0 3px rgba(212,245,60,.14)`): Felder im Fokus, zusammen mit Limetten-Rand.
- **Popover** (`box-shadow: 0 8px 24px rgba(0,0,0,.5)`): schwebende Hinweise und Tooltips.

### Named Rules
**Die Flach-in-Ruhe-Regel.** Karten und Kacheln haben keinen Schatten; Unterschiede entstehen über die Graustufe.

## Shapes

Weich abgerundet, nie spitz. Die Rundung wächst mit der Fläche: Chips und kleine Boxen 12 px, Felder und Segmente 14 px, Knöpfe und Suchfeld 16 px, Karten 18 px, Sheets 26 px (oben, auf dem Handy). Icon-Knöpfe, der Scan-Knopf, Punkte der Zeitleiste und Wochenringe sind kreisrund, Badges pillenförmig. Fortschrittsbalken haben runde Enden; der Tagesbalken setzt Segmente mit 2 px Lücke aneinander, der Bonus durch Aktivität ist diagonal schraffiert.

## Components

### Buttons
Griffig und direkt: volle Breite, groß, mit kurzem Nachgeben beim Drücken.
- **Shape:** abgerundet (16px)
- **Primary:** Signal-Limette mit Limetten-Tinte, 700 1rem, mindestens 3.1rem hoch, volle Spaltenbreite.
- **Pressed:** leicht durchsichtig (.85) und minimal kleiner (scale .98), Übergang 100–150 ms.
- **Secondary:** Paneel erhöht mit Kreide-Text. **Danger:** Gefahr-Schleier mit Koralle-Text.
- **Icon-Button:** rund, 2.75rem, Paneel mit Haarlinie; kleine Variante 2.25rem mit vergrößerter Trefferfläche.

### Chips
- **Style:** Paneel erhöht, gedämpfter Text, 600 .85rem, 12 px Rundung, mindestens 2.6rem hoch, teilen sich die Zeile gleichmäßig.
- **State:** aktiv invertiert (Kreide-Fläche, schwarzer Text).

### Segment-Umschalter
Paneel mit Haarlinie und 4 px Innenabstand; Segmente 10 px gerundet, aktiv in Paneel hoch mit Kreide-Text. Beim Buchungstag ist „Morgen“ aktiv in Limette, damit man nicht versehentlich vorplant.

### Cards / Containers
- **Corner Style:** 18px
- **Background:** Paneel, 1-px-Haarlinie
- **Shadow Strategy:** keine (siehe Elevation)
- **Internal Padding:** 1rem 1.1rem; Kacheln im Bento-Raster .8rem .9rem
- **Kachel-Aufbau:** Label klein und gedämpft oben, Wert 1.5rem/700, optional dünner Balken (6 px) in Makrofarbe.

### Inputs / Fields
- **Style:** Paneel erhöht, Haarlinie, 14 px Rundung, 1rem Schrift (verhindert iOS-Zoom), mindestens 2.9rem hoch. Suchfeld: Paneel, 16 px, Lupe davor.
- **Focus:** Limetten-Rand plus Fokus-Ring.
- **Placeholder:** Blass.

### Navigation
Feste Leiste unten, nur Icons (1.35rem). Inaktiv gedämpft, aktiv Kreide mit einem 5-px-Limettenpunkt darunter. In der Mitte der runde Scan-Knopf (3.6rem) in Limette mit Glühen, ragt .6rem über die Leiste.

### Sheets
Von unten einfahrend (280 ms, weiches Abbremsen), oben 26 px gerundet, Griffleiste 2.4rem × 5px. Kopf: Titel links, runder Schließen-Knopf rechts. Auf breiten Screens mittig mit kurzem Pop.

### Tages-Hero (Signature)
Label in Großbuchstaben, darunter die Display-Zahl „noch übrig“ (Koralle, wenn drüber), darunter der 14-px-Tagesbalken: gegessen in Kreide, frei leer, Bonus schraffiert in Limette, drüber in Koralle. Eine Legende in .8rem darunter nennt die Werte.

### Zeitleiste
Einträge als Zeilen: Uhrzeit (tabellarisch, 2.6rem breit), farbiger Punkt nach Quelle (Scan blau, Gericht limette, schnell bernstein, manuell blass), Name und Meta, kcal rechts. Nach links wischen legt farbige Aktionen frei (Bearbeiten, Teilen, Duplizieren, Löschen).

## Do's and Don'ts

### Do:
- **Do** die vorhandenen Tokens nutzen (`--bg`, `--surface*`, `--accent`, `--text`, `--muted`, Makrofarben) statt neuer Werte.
- **Do** Karten mit 0.85rem seitlichem Abstand setzen und Hero, Abschnittsbeschriftungen und Kopfzeile auf 1.2rem einrücken.
- **Do** Tippziele mindestens 2.5rem hoch machen und kleine Icons mit unsichtbar vergrößerter Trefferfläche versehen.
- **Do** jede Zahl mit Tabellenziffern und kleiner, gedämpfter Einheit setzen.
- **Do** „über dem Ziel“ immer in Koralle zeigen und „noch übrig“ und Bonus in Limette.

### Don't:
- **Don't** Farben, Schrift oder den Grundstil ändern; Verbesserungen betreffen Abstände, Ausrichtung und die Logik der Anzeigen.
- **Don't** eine zweite Akzentfarbe oder Verläufe als Dekor einführen.
- **Don't** Schatten auf Karten oder Kacheln legen; Tiefe kommt aus den Graustufen.
- **Don't** Text auf Limette in Weiß setzen; dort steht immer Limetten-Tinte.
- **Don't** einen hellen Modus anlegen.
