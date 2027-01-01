# Entwicklerhinweise mod_sideline

Werkzeuge, Pipelines und Testinfrastruktur. Fachliche Dokumentation: `DOCUMENTATION.md`.

## Qualitätsprüfungen (`makefile`, `phpcs.xml`, `tools/`)
- `make check`: PHPCS mit dem Moodle-Standard, PHPDoc-Prüfer, Mustache, ESLint, PHPMD, PHPCPD, Build, Jest, PHPUnit.
- `make fix`: automatische Stil- und PHPDoc-Korrekturen.
- `make test-amd`: Jest-Tests des AMD-Panels (Moodle 4.5 bis 5.2).
- `tools/mirror.sh [MOODLE_ROOT]`: spiegelt die Arbeitskopie in einen Moodle-Baum. Erkennt das Layout mit und ohne `public/`.
- `tools/bench.php`: Messung von Cache und Erzeugung ohne HTTP.
- `tools/bench_groups.php`: Abfrageprofil des Gruppenpfads für 100/1000/5000 Personen und 0/10/50/200 Gruppen (Issue #7); `--events` mit allen fünf Ereignisarten (#6).
- `tools/bench_names.php`: Kosten der Namensprüfung von Freitexten für 100 bis 20000 Einschreibungen, Worst-Case-Text, Ausführungsplan; `--siteusers` für große Websites (Issue #24).
- `tools/race/run.php`: Rennen mit echten Parallelprozessen: KI-Kontingent, Widerruf und Invalidierung während einer Erzeugung (Issues #3, #8), Privacy-Löschung während einer Erzeugung durch den KI-Kern (#28). Läuft in jeder CI-Zelle.
- `cli/privacy_check.php`: operative Datenschutzprüfung auf dem Zielsystem (#14), auch für die Administration; siehe `docs/privacy/DATENSCHUTZ.md`, Abschnitt 7.
- `tools/ci/upgrade_seed.php`, `tools/ci/upgrade_verify.php`: Daten eines älteren Releases anlegen und nach dem Upgrade prüfen, abhängig vom Ausgangsrelease (CI-Job „upgrade“).
- `tools/ci-local/`: moodle-plugin-ci lokal mit denselben Schritten wie die CI (`setup.sh`, `ci.sh`), der GitHub-Checkout (`checkout.sh`), die Frontend-Prüfungen (`js-checks.sh`, Werkzeugkette in `jest-amd/`), der Upgrade-Job (`upgrade.sh`) und der Playwright-Workflow (`playwright.sh`). Immer mit `bash` aufrufen. Pflicht vor jeder Auslieferung, siehe `environment-setup.md`.
- `tools/ci/adapter_suites.sh`: PHPUnit-Suiten der Adapter mit Moodles Haupt-Konfiguration; jede Suite läuft auch nach einem Fehler, FAIL bei Exit ≠ 0 oder ohne ausgeführten Test (#34). Main, Dev und `ci.sh`.
- `tools/ci/npm_audit.sh`: `npm audit` aller Lockfiles der Werkzeugketten, alle und Produktionsabhängigkeiten; FAIL bei jedem Advisory, fehlendem Lockfile, leerem Scan; prüft, dass das Paket kein `package.json` enthält (#38).
- `tools/ci/static_rules.sh` mit `.semgrep/sideline.yml`: zehn Regeln für Eingaben, SQL, Ausgabe, Includes, Weiterleitungen, Codeausführung, `unserialize`, rohe HTTP-Aufrufe und HTML-Injektion im JavaScript; Selbsttest mit `tools/ci/static_rules_fixtures/` (jede Regel muss anschlagen), gescannte Dateien gleich erwartete (#38). Semgrep-Version fest im Skript.
- `tools/ci/workflow_lint.sh`: actionlint und shellcheck in fester Version mit Prüfsumme über alle Workflows (#38).
- `.github/codeql/codeql-config.yml`, `tools/ci/codeql_check.py`, `tools/ci-local/codeql.sh`: CodeQL für JavaScript/TypeScript und Actions, Bundle-Version fest; FAIL ohne lesbares SARIF, bei nicht abgeschlossener Analyse, ohne Regeln der Sprache, wenn eine konfigurierte Quelle fehlt oder bei jedem Ergebnis (#38). Liest Regeln im Treiber und je Abfragepaket (so schreibt sie die GitHub-Action); Tests in `codeql_check_test.py`. Das lokale Skript prüft beide Formen.
- `tools/ci/browser_site.sh`, `browser_run.sh`, `browser_check.js`, `playwright_matrix.sh`: frisches Moodle mit Kurs, Testserver, Auswertung mit fester Testzahl und Auswahl der Moodle-Versionen für die beiden Browser-Workflows (#25, #39), unter Linux und Windows.
- `tools/ci/version_check.sh`: dieselbe Version und dasselbe Release in `version.php`, `README.md` und im neuesten Eintrag von `CHANGES.md` (#40); Dev und Main.
- `tools/ci-local/package.py`: packt einen Checkout als Auslieferung, mit der Zeit des Packens (#40).
- `tools/ci/release_docs_check.sh`: Betriebs- und Datenschutzhinweise im Release-Artefakt (README, CHANGES, Version, Verweise nur auf Dateien im Paket; #37).
- `tools/ci-local/static_checks.sh <checkout> <logs>`: die vier Prüfungen ohne Moodle-Site, die Paketdokumentation und die Negativfälle der Adapter in einem Lauf, je Zeile Exit-Code, Laufzeit und Werkzeugversion.
- `docs/privacy/`: Datenregister, KI-Protokolle, Betrieb und Löschprozess; Gruppenaggregate, Ereignismatrix und Restrisiken; Entscheidungsvorlagen (`ENTSCHEIDUNGEN.md`).
- `docs/SPRACHMATRIX.md`, `docs/A11Y_SMOKE.md`, `docs/ABHAENGIGKEITEN.md`: Sprachunterstützung; Barrierefreiheit (automatisch und mit NVDA); Abhängigkeiten und Advisories.
- `docs/ISSUE_NACHWEISE_0.4.0.md` bis `docs/ISSUE_NACHWEISE_0.4.8.md`: Nachweise je Issue.
- `docs/security/REVIEW_0.4.1.md`: unabhängiges Security-/Privacy-Review.

## Pipelines (`.github/workflows/`)
- `moodle-plugin-ci-dev.yml`: schnelle Rückmeldung auf dem Entwicklungszweig (Moodle 4.5 und 5.3), mit denselben Adapter-Suiten und denselben vier Prüfungen wie main; dort heißen die Jobs „Development: …“ (auch „Development: CI complete“), damit der Kopf-Commit eines Pull Requests nach `main` jeden der fünf Pflichtkontexte nur einmal trägt, aus Main.
- `moodle-plugin-ci-main.yml`: volle Matrix Moodle 4.5 bis 5.3 mit PostgreSQL und MariaDB (mit Adapter-Suites, Races, Behat), Frontend-Job, Upgrade-Job von vier Ausgangsreleases in acht Zellen (mit Darüberkopieren ab 0.4.1), Release-Artefakt, Coverage-Untergrenze, veraltete Dateien; „CI complete“ fasst diese Jobs nur zusammen. Daneben vier eigenständige Prüfungen, die nicht in „CI complete“ eingehen: `npm audit`, `Static rules`, `CodeQL`, `Workflow lint` (#38; mit „CI complete“ die fünf erforderlichen Checks für `main`, im Ruleset einzutragen). Kein Release-Gate, kein Versionsgleichlauf. moodle-plugin-ci, Semgrep, CodeQL, actionlint, shellcheck und die Actions sind auf Versionen beziehungsweise Commits festgelegt.
- `load-k6.yml`: HTTP-Lasttest mit k6, nur manuell (siehe `tests/load/README.md`).
- `playwright.yml`: Browser-Journeys in Chromium, bei jedem Push auf `main` mit Moodle 4.5 und 5.3, von Hand mit wählbarer Version (siehe `tests/playwright/README.md`).
- `a11y-nvda.yml`: das Panel mit echtem NVDA unter Windows, bei jedem Push auf `main` und von Hand; Moodle 4.5 und 5.3 je in Chrome und Firefox (siehe `tests/nvda/README.md`). Beide sind keine Pflichtchecks.

## Testinfrastruktur
- `tests/*.php`: PHPUnit (`mod_sideline_testsuite`). Die Adapter haben eigene Suites unter `adapter/*/tests`.
- `tests/behat/`: Ende-zu-Ende-Szenarien, mit Headless-Chrome und axe für die Barrierefreiheit: `sideline.feature`, `course_union.feature` (Kursverbund, Rechteentzug, Cache), `transfer.feature` (Downloads im HTTP-Pfad, Import, Backup und Restore), `languages.feature` (Deutsch, Französisch mit Übersetzung, Polnisch als Fallback), `group_daycount.feature`, `group_events.feature` (neue Ereignisarten mit echter Nutzung).
- `js/esm/tests/` (React-Panel, ab Moodle 5.3) und `tests/js/` (AMD-Panel): Jest.
- `tests/load/`: k6-Plan, Seed- und Prüfskript für den HTTP-Lasttest.
- `tests/playwright/`: Browser-Journeys mit Playwright und axe, Annäherung an den Screenreader (`screenreader.spec.js`), eigenes Seed-Skript.
- `tests/nvda/`: dasselbe Panel mit echtem NVDA (Guidepup), eigenes Lockfile, Node 24.
- `tests/coverage.php` legt den Umfang der Abdeckungsmessung fest, `tools/coverage_gate.php` erzwingt die Untergrenze.

## Was Pipelines schon rot gemacht hat
- **Debug-Meldungen bei der Installation.** moodle-plugin-ci bricht bei jeder `debugging()`-Ausgabe ab, etwa wenn XMLDB ein `CHAR NOT NULL` mit `DEFAULT=""` meldet. Die Entwicklungs-Site zeigt die Meldung nur an. Darum wird vor jeder Auslieferung mit moodle-plugin-ci selbst geprüft (`tools/ci-local/ci.sh`).
- **moodle-cs prüft je nach Moodle-Version anders.** Auf 4.5 zählt für die Coverage nur `@covers` im Docblock direkt vor der Klasse. Darum stehen die Attribute vor dem Docblock. Testklassen liegen im Verzeichnis ihres Namensraums.
- **`tools/` wird mitgeprüft.** moodle-plugin-ci beachtet weder `phpcs.xml`-Ausnahmen noch `.phpcsignore`.
- **Im Moodle-Baum prüfen.** Einige Regeln von moodle-cs greifen nur, wenn das Plugin in einem Moodle-Baum liegt.
- **Die Werkzeugversion der CI verwenden.** Ein älteres lokales `moodle-cs` akzeptiert, was die CI ablehnt.
- **Kein `DEFAULT=""` bei `CHAR NOT NULL`.** XMLDB gibt dann eine Debug-Meldung aus, und moodle-plugin-ci wertet jede Debug-Meldung bei der PHPUnit-Initialisierung als Fehler.
- **Testserver an `127.0.0.1` binden.** `localhost` kann zu `::1` auflösen, wo der eingebaute PHP-Server nicht lauscht.
- **Server im Schritt starten, der ihn braucht.** Ein Hintergrundserver überlebt den startenden Schritt nicht zuverlässig.
- **MariaDB-Gesundheitsprüfung mit `healthcheck.sh`.** Das Image `mariadb:11.4` enthält `mysqladmin` nicht mehr.
- **k6 und Moodle-Sitzungen:** k6 leert Cookies je Iteration. Ohne `noCookiesReset` ist jede zweite Anfrage abgemeldet.
- **Das Plugin nicht per `add-plugin` hinzufügen.** `moodle-plugin-ci install` übernimmt es schon; ein zweiter Klon bricht die Installation ab.
- **Playwright und Moodle-Login:** Erst nach `networkidle` ausfüllen, sonst ersetzt Moodles JavaScript das Feld und der Login scheitert mit „invalid login token“. Benutzertouren abschalten, ihr Dialog setzt `aria-hidden` auf die Seite.
- **`db/removed_files.txt` pflegen.** Ein Plugin-Paket löscht nie etwas. Eine entfernte Datei überlebt sonst in einem in-place aktualisierten Repository.
- **Ein Release nie über das alte Verzeichnis oder das Repository kopieren.** Entfernte Dateien bleiben sonst liegen und werden geladen; nach 0.4.2 hielt `db/caches.php` von 0.4.1 die alte Cache-Definition am Leben und machte PHPUnit, Coverage und alle Upgrade-Jobs rot (#31). Das Upgrade bricht seit 0.4.3 in diesem Fall ab.
- **`rsync -a` kopiert nicht jede Datei.** Gleiche Größe und gleiche Änderungssekunde gelten als gleich; zwei Arbeitsbäume aus derselben Sekunde (`actions/checkout` und `git worktree add`) teilen sich die Sekunde. So blieb `version.php` von 0.4.1 im Copy-over-Test stehen (Lauf 115988086541). Für Kopien über bestehende Verzeichnisse `rsync --checksum`.
- **MariaDB-Dienst-Container legen die Datenbank in `latin1` an** (11.4). Moodle verlangt `utf8mb4`; vor `install.php` umstellen (`bench.yml`). `moodle-plugin-ci install` legt die Datenbank selbst richtig an.
- **Pläne hängen an Statistiken.** Dieselbe Abfrage lief lokal über den Index und auf GitHub als sequenzieller Scan über eine Million Einschreibungen (0.4.3), dann als Merge Join über alle Nutzenden (0.4.4). Wo ein Pfad begrenzt sein muss, die Begrenzung in die Struktur der Abfrage schreiben: IDs statt Join, skalare Unterabfrage statt Join, kein `LIMIT 1` (`record_exists_sql()`), wenn ein Treffer selten ist; der Planer setzt sonst auf einen frühen Treffer.
- **Große Tabellen fremder Komponenten in Fenstern lesen.** Die Suche nach KI-Einträgen ohne Instanz (0.4.6, #33) liest das Register des KI-Kerns in Fenstern von Primärschlüssel-IDs. Ein Join auf `context` ließ MariaDB bei allen Nutzerkontexten beginnen (30 s statt 6 s bei einer Million Einträgen), und ein `NOT EXISTS` materialisiert MariaDB einmal je Abfrage über die ganze Tabelle. Abhilfe wie oben: skalare Unterabfrage statt Join, Unterabfrage auf das Fenster begrenzen. Mit `tools/bench_legacy_ai.php` messen, der Plan wird mit ausgegeben.

- **`moodle-plugin-ci codechecker` ohne Pfad.** Ohne das Argument `plugin` bricht der Befehl mit „Not enough arguments (missing: "plugin")“ ab (Dev-Lauf 142943761900, #34). Alle Aufrufe nennen das Plugin-Verzeichnis.
- **`$OUTPUT->single_button()` nimmt keine Attribute.** Das vierte Argument sind Formularoptionen; Attribute wie `aria-label` gehen nur über `new single_button(…, $attributes)` und `$OUTPUT->render()`.
- **Textspalten nicht mit `=` vergleichen.** Moodle verbietet in `get_field()` und Verwandten Bedingungen auf TEXT-Spalten; `get_field_select()` mit `sql_compare_text()` verwenden (auch in Behat-Schritten).
- **Zähler, die der Webserver schreibt, im Behat-Prozess aus der Datenbank lesen.** `get_config()` hält den Wert aus einer früheren Prüfung desselben Szenarios im statischen Cache.

## Voraussetzungen
Moodle 4.5 bis 5.3, PHP 8.1 oder neuer, Node.js für Build, Jest und Playwright, k6 für den Lasttest.
