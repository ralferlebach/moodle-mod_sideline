# Barrierefreiheit: automatische Prüfungen und manueller Smoke-Test (Issue #25)

Stand 0.4.3 (09.11.2026).

## 1. Was automatisch geprüft wird

| Prüfung | Kriterium | Wo |
|---|---|---|
| axe-core, WCAG 2.2 A/AA, ohne ernste oder kritische Befunde | viele | Playwright (`sideline.spec.js`, `a11y.spec.js`), Behat `@accessibility`, Jest mit axe (React und AMD) |
| Bedienung nur mit Tastatur: Tab, Leertaste, Enter | 2.1.1 | Playwright „answers the question with the keyboard“, „selects several options with the keyboard“, `a11y.spec.js` |
| Sichtbarer Tastaturfokus an der ersten Checkbox des Panels | 2.4.7 | `a11y.spec.js` |
| Umbruch bei 400 % Zoom (320 CSS-Pixel breit) und 200 % (640 px): kein waagrechtes Scrollen von Seite und Panel, Panel im Sichtbereich | 1.4.10 | `a11y.spec.js` |
| Zielgröße mindestens 24 × 24 px für Schaltflächen, Checkboxen, Radiobuttons | 2.5.8 | `a11y.spec.js` (auch auf dem Mobilgerät) |
| Rechts-nach-links-Sprache: `dir="rtl"`, jede Checkbox rechts neben ihrer Beschriftung, keine Überlappung, kein Überlauf | 1.3.2, 1.4.10 | `a11y.spec.js` (Sprachpaket `he` für den Test, ohne eigene Texte) |
| Touch-Gerät (Pixel 7, Chromium): Zustimmung und Frage per Antippen | 2.5.x | `a11y.spec.js` |
| Reduzierte Bewegung: Text sofort vollständig; Tippanimation für Screenreader verborgen; keine laufende CSS-Animation im Panel | 2.3.3, 4.1.2 | Playwright „with reduced motion“ (`sideline.spec.js`, `screenreader.spec.js`) |
| Barrierefreiheitsbaum: Panel als benannte Region, vollständiger Text genau einmal, auch während der Tippanimation | 1.3.1, 4.1.2 | `screenreader.spec.js` (ARIA-Snapshot) |
| Ansagen: Zustimmung, Antwort und Widerruf erzeugen Text in einer Live-Region; eine Antwort ohne sichtbare Wirkung wird als „Gespeichert.“ angesagt (ab 0.4.3) | 4.1.3 | `screenreader.spec.js`, Jest beider Panels |
| Fokus nach jeder Aktion im Panel | 2.4.3 | `screenreader.spec.js`, Jest |
| Keine Tastaturfalle: Tab und Umschalt+Tab erreichen und verlassen das Panel | 2.1.2 | `screenreader.spec.js` |
| Erzwungene Farben (Windows-Kontrastmodus): Fokus als Umriss sichtbar, Ränder der Bedienelemente vorhanden (ab 0.4.3; vorher war der Fokus dort unsichtbar) | 1.4.11, 2.4.7 | `screenreader.spec.js` |

Beide Panels laufen durch: React ab Moodle 5.3, AMD in 4.5 bis 5.2 (`tools/ci-local/playwright.sh MOODLE_503_STABLE` bzw. `MOODLE_405_STABLE`).

## 2. Automatische Annäherung an den Screenreader (ab 0.4.3)

`tests/playwright/screenreader.spec.js` prüft, was der Browser einem Screenreader übergibt: den Barrierefreiheitsbaum (ARIA-Snapshot), was Live-Regionen nach einer Aktion ansagen (ein MutationObserver zeichnet Text auf, der in einer Live-Region erscheint und nicht `aria-hidden` ist), wohin der Fokus geht, ob die Tastatur gefangen wird, erzwungene Farben und reduzierte Bewegung. Das ist eine Annäherung: Wie NVDA oder VoiceOver den Baum vorlesen, prüft sie nicht. Die Prüfungen fanden zwei Fehler, die in 0.4.3 behoben sind:

- Eine Antwort ohne Wirkung auf den Kommentar änderte im React-Panel nichts Sichtbares; ein Screenreader sagte nach „Antworten“ nichts. Jetzt sagt eine Statusmeldung „Gespeichert.“ (beide Panels, nach jeder Aktion).
- Im Windows-Kontrastmodus verschwand der Tastaturfokus der Bedienelemente, weil Bootstrap ihn als Schatten zeichnet. Jetzt zeichnet das Plugin dort einen Umriss.

| Prüfung | 5.3 (React) | 4.5 (AMD) |
|---|---|---|
| Benannte Region, voller Text genau einmal, nie der getippte | ✔ | ✔ |
| Ansagen und Fokus bei Zustimmung, Antwort, Widerruf per Tastatur | ✔ | ✔ |
| Keine Tastaturfalle | ✔ | ✔ |
| Erzwungene Farben: Fokus und Ränder | ✔ | ✔ |
| Reduzierte Bewegung: keine laufende Animation | ✔ | ✔ |

Läufe: `tools/ci-local/playwright.sh MOODLE_503_STABLE 3 10` und `MOODLE_405_STABLE 3 10` am 10.11.2026 auf dem Checkout des Auslieferungs-ZIP, je drei volle Läufe mit 15/15 (lokal, Evidenzstufe C), auf GitHub mit dem manuellen Workflow `playwright.yml`.

## 3. Was nur von Hand geprüft werden kann (#25, offen)

Ein Screenreader lässt sich nicht automatisieren. Nach dem Re-Audit vom 31.12.2026 bleibt einmalig der NVDA-Durchlauf offen; Zoom, RTL, schmale Ansichten, Reduced Motion und Forced Colors sind automatisiert abgenommen und werden nicht als Sonderpaket wiederholt, ein VoiceOver-Auftrag entfällt. Durchführung durch die Entwicklung oder eine qualifizierte Testperson in einer Testumgebung, nicht auf einem Produktivsystem.

Umgebung: Windows mit NVDA (aktuelle Version), Firefox und Chrome (aktuelle Versionen); Moodle 5.3 (React-Panel) und Moodle 4.5 (AMD-Panel), je mit dem Kurs aus `tests/playwright/seed.php` und dem Plugin in der geprüften Version.

| Nr. | Ablauf (Lernende) | Erwartung: Name, Ansage, Fokus, Tastatur | automatisch angenähert | 5.3 Firefox | 5.3 Chrome | 4.5 Firefox | 4.5 Chrome |
|---|---|---|---|---|---|---|---|
| 1 | Kursseite öffnen, mit `D` zu den Landmarken springen | Region „Sideline Learning Coach“ wird angesagt | Region und Name | ☐ | ☐ | ☐ | ☐ |
| 2 | **Zustimmung:** Frage mit Pfeiltasten lesen, „I agree“ mit Enter | Frage vollständig vorgelesen; danach wird der Kommentar angesagt (Live-Region), der Fokus bleibt im Panel | Ansage und Fokus | ☐ | ☐ | ☐ | ☐ |
| 3 | **Kommentar** mit Tippanimation | Der vollständige Text wird einmal vorgelesen, nicht Buchstabe für Buchstabe | voller Text einmal | ☐ | ☐ | ☐ | ☐ |
| 4 | **Persona** wählen (Auswahlliste), mit Tastatur | Name der Liste und gewählte Option angesagt; der neue Kommentar wird angesagt; kein Fokusverlust | Name (axe) | ☐ | ☐ | ☐ | ☐ |
| 5 | **Mehrfachwahl:** Checkboxen mit Leertaste, Hinweis „Select 1 to 2 options.“ | Hinweis mit der Gruppe angesagt; beim Überschreiten des Maximums „Answer“ als nicht verfügbar angesagt; keine Tastaturfalle | Hinweis (axe), Schaltfläche deaktiviert | ☐ | ☐ | ☐ | ☐ |
| 6 | **Antwort löschen:** „Show my answers“, „Delete answer“ | Ergebnis als Statusmeldung angesagt; der Fokus landet auf einem sinnvollen Element, nicht am Seitenanfang | Ansage „Gespeichert.“ | ☐ | ☐ | ☐ | ☐ |
| 7 | **Gruppen-Opt-in:** Checkboxen „Share …“ und „My first name may be shown“, „Save“ | Beschriftungen vollständig; nach dem Speichern Statusmeldung | Beschriftungen (axe), Ansage | ☐ | ☐ | ☐ | ☐ |
| 8 | **Gruppen-Widerruf:** Häkchen entfernen, „Save“ | Statusmeldung; Zustand der Checkboxen wird korrekt angesagt | Ansage | ☐ | ☐ | ☐ | ☐ |

Je Zelle: ✔, oder ✘ mit Beschreibung (fehlender Name, falsche oder fehlende Ansage, Fokusverlust, Tastaturfalle). Ein ✘ wird mit Schritt, Erwartung und tatsächlichem Verhalten erfasst, korrigiert, gezielt nachgetestet und als Regression in Jest/axe oder Playwright aufgenommen.

## 4. Protokollvorlage (#25, DoD)

| Feld | Wert |
|---|---|
| Datum, durchführende Person (Rolle) | |
| Betriebssystem und Version | |
| NVDA-Version | |
| Firefox-Version, Chrome-Version | |
| Moodle 5.3: Version/Build und Git-SHA | |
| Moodle 4.5: Version/Build und Git-SHA | |
| mod_sideline: Version und Git-SHA | |
| Ergebnis-Matrix | Tabelle aus Abschnitt 3, ausgefüllt |
| Screenshots | je Befund, mit Nummer des Schritts |
| Befunde und Korrekturen | Schritt, Erwartung, tatsächlich, Korrektur (Commit), Nachtest, Regressionstest |

Das Protokoll gehört in Issue #25; eine Signatur oder Freigabeinstanz ist nicht nötig.
