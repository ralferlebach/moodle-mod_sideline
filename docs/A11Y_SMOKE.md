# Barrierefreiheit: automatische Prüfungen und Prüfung mit NVDA (Issue #25)

Stand 0.4.8 (31.12.2026).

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

`tests/playwright/screenreader.spec.js` prüft, was der Browser einem Screenreader übergibt: den Barrierefreiheitsbaum (ARIA-Snapshot), was Live-Regionen nach einer Aktion ansagen (ein MutationObserver zeichnet Text auf, der in einer Live-Region erscheint und nicht `aria-hidden` ist), wohin der Fokus geht, ob die Tastatur gefangen wird, erzwungene Farben und reduzierte Bewegung. Das ist eine Annäherung: Was NVDA daraus macht, prüft Abschnitt 3. Die Prüfungen fanden zwei Fehler, die in 0.4.3 behoben sind:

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

## 3. Mit echtem NVDA unter Windows (#25, ab 0.4.8)

Ab 0.4.8 ersetzt der Workflow **Accessibility (NVDA)** (`.github/workflows/a11y-nvda.yml`) den früher vorgesehenen Durchlauf von Hand; ein separates Handprotokoll und ein VoiceOver-Auftrag entfallen. Er startet bei jedem Push auf `main`, auch als Ergebnis eines Merges, und von Hand auf einem wählbaren Branch (von Hand erst, wenn die Datei auf dem Default-Branch liegt). Er ist kein Pflichtcheck. Die Suite liegt in `tests/nvda/`, dort steht in `README.md`, wie sie arbeitet.

Vier Zellen: Moodle 4.5 (AMD-Panel) und 5.3 (React-Panel), je mit dem auf dem Runner installierten Google Chrome und Mozilla Firefox (nicht Playwrights eigene Browser).

| Test | Was NVDA sagen muss | Fokus und Seite |
|---|---|---|
| Zustimmung und Widerruf | Panel als benannte Landmarke; Zweck vollständig vor der Entscheidung; „I agree“ als Schaltfläche; danach „Saved.“ und der Kommentar; nach dem Widerruf „You decided not to use the coach …“ | Fokus nach beiden Aktionen im Panel; der alte Kommentar ist beim Weiterlesen nicht mehr da |
| Kommentar | jeder Text genau einmal vollständig angesagt, während er getippt wird, der Anfang nicht wiederholt; beim Lesen genau einmal | – |
| Persona | Name und Rolle der Liste, aktive Persona; nach der Pfeiltaste die neue; beim Zurückkehren die neue als aktive | Fokus nach der Wahl im Panel |
| Mehrfachwahl | Frage und Hinweis „Select 1 to 2 options.“; je Option Name, Kontrollfeld, „not checked“, nach der Leertaste „checked“; „Saved.“; die gespeicherte Antwort „Little time, Tired“ | Fokus nach dem Absenden im Panel |
| Antwort löschen | „Delete answer“ als Schaltfläche; danach „Answer deleted.“ | Fokus im Panel, nächstes Tab bleibt im Panel; die Antwort ist weg |
| Gruppenfreigabe und Rücknahme | Name und Zustand des Kontrollfelds vor und nach der Leertaste, „Saved.“ nach beiden Richtungen, danach „not checked“ | Fokus nach dem Speichern im Panel |
| Tastatur | – | Tab und Umschalt+Tab erreichen und verlassen das Panel |

Kein Erfolg ohne Nachweis: `tools/ci/browser_check.js --nvda` verlangt je Zelle sieben bestandene Tests, in jedem ein echtes NVDA unter Windows, die Browserversion und mindestens eine Ansage. Übersprungene, wiederholte, fehlende oder zusätzliche Tests sind FAIL.

Protokoll je Test im Artefakt `nvda-<Moodle>-<Browser>-<Lauf>-<Versuch>` (90 Tage), Ordner `transcripts`: Betriebssystem, NVDA-, Browser-, Moodle- und Plugin-Version mit SHA, je Taste die Ansage und der Fokus, je Erwartung Soll und Ergebnis.

### Befunde beim Aufbau der Suite (0.4.8 behoben)

Gefunden mit dem Probetreiber (`tools/ci-local/nvda-dryrun.sh`, kein Screenreader), beide mit Regression in Jest:

- Nach dem Löschen einer Antwort sagte das Panel nur „Saved.“. Jetzt „Answer deleted.“ / „Antwort gelöscht.“ (beide Panels).
- Im React-Panel sprang die Persona-Auswahl bis zur Antwort des Servers auf die alte Persona zurück; ein Screenreader hört dann die alte nach der neuen. Jetzt bleibt die Wahl stehen.
