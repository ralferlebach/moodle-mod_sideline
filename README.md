mod_sideline – Sideline Learning Coach
======================================

Eine Moodle-Aktivität, die Lernenden einen kurzen, persönlichen „Sportreporter“-Kommentar zu ihrem Fortschritt im Kurs zeigt.
PHP entscheidet deterministisch, was gesagt wird (Deadlines, Sperren, Erfolge); KI formuliert höchstens den Wortlaut.
Fällt KI aus oder liefert ungültigen Text, greifen lokalisierte Vorlagen, zuletzt ein generischer Text.

Status: **0.4.8 beta** (Version `2027010100`). Änderungsverlauf: `CHANGES.md` (im Paket). Alles, was für Betrieb, Upgrade, Fristen und Datenschutz nötig ist, steht in dieser Datei; die ausführliche Dokumentation (`docs/`) liegt nur im Repository, nicht im Installationspaket.

Anforderungen
-------------

* Moodle 4.5, 5.0, 5.1, 5.2 und 5.3 (klassisches und `public/`-Layout)
* PHP gemäß Moodle-Version (ab 8.1 für Moodle 4.5), PostgreSQL oder MariaDB in den von der Moodle-Version verlangten Versionen
* Oberfläche: React-Panel ab Moodle 5.3, gleichwertiges AMD-Panel für Moodle 4.5 bis 5.2
* Optional: ein aktivierter KI-Provider im Moodle-AI-Subsystem (Aktion „Text generieren“)

Installation
------------

ZIP über die Plugin-Installation hochladen oder nach `public/mod/sideline` (Moodle 4.5 und 5.0: `mod/sideline`) entpacken und das Upgrade ausführen (`php admin/cli/upgrade.php`). Die Adapter `slcmod_assign` und `slcmod_quiz` liegen unter `adapter/` und werden mitinstalliert.
Die KI-Nutzung ist standardmäßig aus (Websiteeinstellung `aienabled`) und muss zusätzlich je Aktivität aktiviert werden.

Aktualisieren
-------------

Das Verzeichnis `mod/sideline` (bzw. `public/mod/sideline`) **vollständig löschen und durch das neue Release ersetzen**, nicht das neue Release darüberkopieren oder ein Repository mit dem Inhalt des ZIP überschreiben. Beim Darüberkopieren bleiben Dateien stehen, die ein Release entfernt hat, und werden weiter geladen. Das Upgrade bricht deshalb ab, solange eine Datei aus `db/removed_files.txt` vorhanden ist, und nennt sie. Die Installation über die Plugin-Verwaltung von Moodle ersetzt das Verzeichnis ohnehin vollständig.

Hinweise zu einzelnen Upgrades (versionsgenau in `CHANGES.md`):

* **Auf 0.4.7:** Einträge im KI-Kern, die das Upgrade von einem Release vor 0.4.1 aus der Form des Prompts der Aktivität zugeordnet hat, gelten jetzt als „Herkunft erschlossen“ (siehe „KI-Aufrufe im Moodle-Kern“). Kein Widerruf, keine Frist und kein Löschen der Aktivität leert sie mehr; das Upgrade schreibt ihre Zahl ins Upgrade-Protokoll. Die Administration entscheidet über sie mit der Datenschutzprüfung.
* **Ab 0.4.3:** Das Upgrade merkt sich den Zeitpunkt, ab dem jeder KI-Aufruf seine Herkunft festhält (`aiattributionsince`). Einträge davor ohne Herkunft listet die Datenschutzprüfung.
* **Von 0.4.1:** Die Cache-Definition `groupsnapshot` von 0.4.1 enthielt Nutzer-IDs; das Upgrade entfernt ihre Dateien aus allen Dateispeichern.

Nach jedem Upgrade auf dem Zielsystem ausführen:

```
php mod/sideline/cli/privacy_check.php
```

Die Prüfung gibt nur Zahlen, Einstellungen und Pfade aus, nie Inhalte. Ergebnis je Zeile OK, WARN oder FAIL; bei FAIL endet sie mit Exit 1 (geeignet für eine Überwachung).

Aufbewahrung und Fristen
------------------------

Website-Einstellungen unter „Plugins > Aktivitäten > Sideline Learning Coach“, ausgeführt von der täglichen geplanten Aufgabe `\mod_sideline\task\purge_cache`:

| Einstellung | Voreinstellung | Was gelöscht oder geleert wird |
|---|---|---|
| `cacheretentiondays` | 90 Tage | erzeugte Kommentare je Person |
| `traceretentiondays` | 14 Tage | Entscheidungsprotokolle (nur bei eingeschalteter Ablaufverfolgung, die sich zum gesetzten Ende abschaltet) |
| `auditretentiondays` | 365 Tage | Zugriffsprotokoll des Debug-Exports |
| `answerretentiondays` | 365 Tage, 0 = unbegrenzt | Interviewantworten nach ihrer letzten Änderung |
| `consentlogretentiondays` | 0 = unbegrenzt | Nachweis der Einwilligungen |
| `airetentiondays` | 90 Tage, 0 = so lange wie im Kern | Prompt und Antwort der KI-Aufrufe des Plugins mit festgehaltener Herkunft (nicht: erschlossene Herkunft, fremde Einträge) |

Welche Fristen gelten, legt die oder der Datenschutzbeauftragte der Einrichtung fest; die Voreinstellungen sind technische Vorschläge.

Datenschutz
-----------

* Vor der Einwilligung der lernenden Person wird nichts über sie berechnet. Ein Widerruf löscht, was über die Person erzeugt wurde: Kommentare, Protokolle, Tageszählungen und die KI-Einträge dieser Aktivität mit festgehaltener Herkunft.
* Es gibt keine Lehrenden-Ansicht der Daten Lernender und keinen Endpunkt dafür.
* Vor KI-Aufrufen werden Aktivitätsnamen, Daten und Personen pseudonymisiert. Freitext von Lehrenden, der einen Namen aus dem Kurs enthält, verlässt die Website nicht.
* Privacy-API-Provider für alle personenbezogenen Tabellen.
* Gruppenmodus nur nach aktivem Opt-in der betroffenen Person, Namen nur nach gesonderter Zustimmung; anonyme Aussagen nur als Bänder ab drei Personen und nie für die ganze Gruppe.
* Debug-Export nur für Website-Administration, mit Zweckangabe und Audit-Log.
* KI-Texte werden auf Sprache und auf Aussagen geprüft, die die Fakten nicht tragen (z. B. „bestanden“ bei einem nicht bestandenen Test). Im Zweifel erscheint die Vorlage.

### KI-Aufrufe im Moodle-Kern

Moodle speichert jeden KI-Aufruf (Prompt mit Platzhaltern statt Namen, Antwort) in `ai_action_register` und `ai_action_generate_text`, ohne eigene Frist. Das Plugin registriert seine Aufrufe im Nutzerkontext der lernenden Person, in dem auch andere Plugins Aufrufe registrieren können. Deshalb hält es fest, welcher Eintrag von welchem Aufruf stammt, und leert nur diese. Vier Fälle:

| Fall | Was das Plugin festhält | Wer leert Prompt und Antwort |
|---|---|---|
| **Zugeordnet:** erfolgreiche Antwort, genau ein erfolgreicher Eintrag mit diesem Prompt und der Antwort-ID des Anbieters | Herkunft „call“ | Widerruf, Frist `airetentiondays`, Löschen der Aktivität, Privacy-API |
| **Fehlgeschlagen:** Ausnahme des Anbieters, Fehlantwort oder kein Anbieter | nichts (ein fremder Eintrag mit gleichem Prompt könnte sonst für den eigenen gehalten werden) | nur die Privacy-API des Kerns (Datenschutzanfrage der Person) |
| **Mehrdeutig:** mehrere Einträge passen | nichts, eine Meldung im Entwicklermodus | nur die Privacy-API des Kerns |
| **Altbestand:** vor 0.4.3 ohne Herkunft im Nutzerkontext, oder vor 0.4.1 im Kontext der Aktivität, vom Upgrade nur aus der Form des Prompts erschlossen (Herkunft „legacy“) | bei erschlossener Herkunft die Zuordnung, sonst nichts | nur die Administration nach Sichtung (unten); die Privacy-API des Kerns |

Fremde Einträge leert das Plugin nie. Die Grenze: Einen fremden Prompt mit genau der festen Form der Prompts dieses Plugins (etwa eine Kopie des Plugins) kann es nicht von einem eigenen unterscheiden. Deshalb wird Altbestand nie automatisch geleert.

### Altbestand bereinigen (Entscheidung der Administration)

```
php mod/sideline/cli/privacy_check.php --list-unattributed [--limit=1000]
php mod/sideline/cli/privacy_check.php --empty-unattributed --confirm=<code> [--limit=1000]
php mod/sideline/cli/privacy_check.php --keep-unattributed --confirm=<code> [--limit=1000]
```

Die Liste nennt Register-ID, Kontext, Aktivität, Person, Zeit, Art und Länge, nie Inhalte, und einen Bestätigungscode genau dieser Menge. `--empty-unattributed` leert genau die gelistete Menge; hat sie sich seitdem geändert, wird nichts geleert. `--keep-unattributed` lässt die Einträge im Kontext der Aktivität stehen und vergisst nur ihre erschlossene Herkunft. Läuft auf der Website ein Plugin, das Prompts dieser Form sendet, Einträge stehen lassen. Weitere Mengen: erneut listen und bestätigen. Die Prüfung meldet nicht entschiedene Einträge weiter als WARN. Die Zählung liest in Fenstern über den Primärschlüssel, ohne Prompts zu lesen, mit einem Zeitbudget (`--budget=<Sekunden>`, Voreinstellung 60).

Administration
--------------

* KI an/aus, Aufrufe pro Stunde, Token-Budget pro Tag (mit Verbrauchsanzeige), Kursverbünde an/aus, Aufbewahrungsfristen.
* Interview-Richtlinie für die ganze Website: an/aus, erlaubte Fragetypen, Mindestabstand, Fragen pro Person und Woche.
* Personas freigeben und widerrufen (Schaltflächen, nur mit Sitzungsschlüssel), mit Vorschau auf erfundenen Daten; ein KI-Beispiel entsteht nur auf Knopfdruck.
* Fragen und Regeln einer Aktivität werden erst nach einer Bestätigung gelöscht.

Entwicklung
-----------

Entwickelt und integriert wird auf dem Branch `development`; dort laufen die Entwicklungs-Pipeline und die statischen Prüfungen bei jedem Push. Nach `main` gelangt ein Stand nur über einen regulären Pull Request von `development` nach `main`; dort laufen die vollständige Matrix und die Pflichtprüfungen des Rulesets für `main` (`CI complete`, `npm audit`, `Static rules`, `CodeQL`, `Workflow lint`). Werkzeuge, Pipelines und Nachweise liegen im Repository unter `docs/` und `tools/` (nicht im Paket).

Lizenz: GNU GPL v3 or later.
