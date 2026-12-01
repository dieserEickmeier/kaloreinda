# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

Installierbare PWA, mobile-first. Hauptgerät ist ein iPhone mit Safari (Home-Bildschirm-App); neue PWA-Funktionen müssen zuerst auf iOS funktionieren.

## Users

Der Betreiber selbst plus ein kleiner Kreis aus Familie und Freunden, jeweils mit eigenem Login und getrennten Daten. Keine anonymen oder fremden Nutzer; Konten werden nur per CLI angelegt.

Typische Situationen:
- **Beim Essen:** am iPhone, oft einhändig, ein Produkt in Sekunden erfassen (Barcode, Nährwert-Scan, häufige Lebensmittel, Schnell-Eintrag).
- **Vorab planen:** Gerichte zusammenstellen und Mahlzeiten für heute oder morgen vorplanen.
- **Blick auf die Uhr:** Die Pebble zeigt Rest-kcal und Schritte; die App wird dafür nicht geöffnet.

## Product Purpose

Kalorien und Makros pro Tag erfassen und gegen ein persönliches Tagesziel abrechnen. Erfolg heißt: Erfassen kostet kaum Zeit, und der verbleibende Rest des Tages ist jederzeit auf einen Blick klar, in der App wie auf der Uhr.

## Positioning

Ein selbst gehosteter Kalorientracker ohne Paywall, ohne Werbung und ohne Abo, der schneller erfasst als die großen Apps (Yazio, MyFitnessPal) und ehrlicher rechnet: Das Tagesziel kommt aus BMR/TDEE (Mifflin-St-Jeor) mit Defizit, und echte Aktivität von der Pebble erhöht das Budget. Bewusst schlanker als die Konkurrenz: keine Rezeptsammlung, keine Inspirations-Inhalte, keine KI-Funktionen um ihrer selbst willen.

## Operating Context

- Erfassen: Live-Barcode-Scanner (ZXing/WASM) aus der Navigation jeder Seite, Nährwerttabellen-Scan per OCR lokal im Browser, Suche, Kacheln der häufigsten Lebensmittel, Schnell-Eintrag nur mit kcal, Gerichte.
- „Heute“ zeigt Tagesbilanz, Einträge und Aktivität für jeden Tag; Nachtragen und Vorplanen für morgen.
- Pebble Time 2: Ziffernblätter mit Tagesbilanz, Sync-App schickt Schritte als Aktivitätskalorien über die API (API-Key pro Nutzer).
- PWA Quick Actions: Scannen, Suchen, Schneller Eintrag, Gewicht.

## Capabilities and Constraints

- PHP 8 + MariaDB, serverseitig gerenderte Seiten mit Bootstrap 5 als Basis, kein JS-Framework. Scan- und OCR-Bibliotheken liegen lokal; Bootstrap, Bootstrap Icons und die Schrift kommen von jsDelivr.
- Sprache der Oberfläche: Deutsch. Zeitzone Europe/Berlin.
- Mehrbenutzerfähig mit getrennten Daten; gescannte Produkte für alle sichtbar, manuell angelegte und Gerichte privat.
- OCR und Barcode-Erkennung laufen auf dem Gerät; Daten verlassen den eigenen Server nur für den OpenFoodFacts-Abruf.
- Die Oberfläche ist durchgehend dunkel; einen hellen Modus gibt es nicht.
- „Gerichte“ sind eigene Zusammenstellungen aus Zutaten zum Buchen, keine Rezepte mit Anleitung.

## Evidence on Hand

Keine Testimonials, Nutzerzahlen oder Presse. Nichts davon erfinden.

## Product Principles

1. **Erfassen in Sekunden.** Jeder zusätzliche Tipp beim Eintragen ist ein Fehler, den man begründen muss.
2. **Der Rest des Tages ist die Hauptzahl.** Bilanz und Rest-kcal sind überall auf einen Blick lesbar, in der App und auf der Uhr.
3. **Ehrlich rechnen.** Ziel und Bonus kommen aus nachvollziehbaren Formeln und echten Messwerten, nicht aus Pauschalen.
4. **Nichts Überflüssiges.** Keine Paywall, keine Rezeptsammlung, keine KI-Spielereien; was keinem der drei Nutzungsmomente dient, fliegt raus.
5. **Eigene Daten, eigener Server.** Funktionen, die Daten an Dritte schicken, brauchen einen klaren Grund.
