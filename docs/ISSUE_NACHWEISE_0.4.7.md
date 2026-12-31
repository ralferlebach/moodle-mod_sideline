# Nachweise 0.4.7: Abschlussrunde zum Re-Audit von 0.4.6

Stand: 31.12.2026. Version `2026123100`, Release `0.4.7`, Auslieferung `mod_sideline-2026123100.zip`. Upgrade-Schritt `2026123100` (Feld `origin` in `sideline_aicall`). Basis: `eb072882e55f968bf8ab4e9e27ec9207fd78f401` (0.4.6, `main` = `development`), Ziel `development`.

Grundlage: Re-Audit vom 31.12.2026 („Sideline Learning Coach · Re-Audit und Nacharbeitsauftrag“, geprüfter Stand `2026111101`). Ziel und Mindestziel: 10 von 10 offenen Issues in einer Runde. Die Issues verwaltet das Audit; Kommentarentwürfe liegen im Kommentar-ZIP, auf GitHub wurde nichts geschrieben.

**Geplant und erreicht:**

- **Geplant:** 10 von 10.
- **In dieser Lieferung technisch vollständig umgesetzt und lokal belegt:** 5 (#34, #35, #36, #37, #38).
  - Ohne weiteren Lauf abschließbar: **3** (#35, #36, #37).
  - Je ein Remote-Lauf nach dem Push fehlt: **2** (#34 Dev-Lauf am Freeze; #38 die fünf Kontexte am regulären PR `development` → `main`).
- **Vollständig vorbereitet, Abschluss liegt außerhalb der Entwicklung:** 5.
  - #6, #12, #14, #28: Entscheidungen der Produktverantwortung, des Datenschutzes und des Betriebs.
  - #25: manueller NVDA-Durchlauf.

## 0. Gelesene Issues

Alle zehn Issues am 31.12.2026 über die REST-API gelesen. „Stand“ ist `updated_at` des Issues. Die Texte decken sich mit Abschnitt 5 des Re-Audits. Unklarheiten, die ein Aussetzen verlangt hätten, gab es nicht. Zusätzlicher Umfang wurde nicht eingeführt.

| Issue | Stand gelesen | Komponenten | Offene Kriterien | Abweichung |
|---|---|---|---|---|
| [#34](https://github.com/ralferlebach/moodle-mod_sideline/issues/34) | 2026-12-30 23:37 | `moodle-plugin-ci-dev.yml`, `moodle-plugin-ci-main.yml`, `tools/ci-local/` | AK 1–3, DoD 1–2 | keine |
| [#38](https://github.com/ralferlebach/moodle-mod_sideline/issues/38) | 2026-12-30 23:38 | alle Workflows, `tools/ci/`, `tools/ci-local/`, Lockfiles | AK 1–4, DoD 1–2 | keine; Ruleset 30932514 per API gelesen (5 Kontexte, `integration_id` 15368, strikt) |
| [#35](https://github.com/ralferlebach/moodle-mod_sideline/issues/35) | 2026-12-30 23:37 | `db/`, `classes/local/ai/`, `classes/privacy/`, `cli/privacy_check.php`, `tools/ci/upgrade_*` | AK 1–2, DoD 1–2 | keine |
| [#36](https://github.com/ralferlebach/moodle-mod_sideline/issues/36) | 2026-12-30 23:37 | `questions.php`, `rules.php`, `personas.php`, `lang/`, `tests/behat/` | AK 1–2, DoD 1–2 | keine |
| [#37](https://github.com/ralferlebach/moodle-mod_sideline/issues/37) | 2026-12-30 23:37 | `README.md`, `CHANGES.md`, `.gitattributes`, Job „Release artefact contents“ | AK 1–2, DoD 1 | keine |
| [#6](https://github.com/ralferlebach/moodle-mod_sideline/issues/6) | 2026-11-11 17:59 | `docs/privacy/ENTSCHEIDUNGEN.md` E-6 | DoD 6 (Matrix fachlich abgenommen) | keine |
| [#12](https://github.com/ralferlebach/moodle-mod_sideline/issues/12) | 2026-12-30 23:38 | E-12, `GRUPPENAGGREGATE.md` §3 | DoD 6 (Bewertung, Restrisiken) | keine |
| [#14](https://github.com/ralferlebach/moodle-mod_sideline/issues/14) | 2026-12-30 23:36 | E-14, `DATENSCHUTZ.md` | AK 3, DoD 7 | keine |
| [#25](https://github.com/ralferlebach/moodle-mod_sideline/issues/25) | 2026-11-11 17:59 | `docs/A11Y_SMOKE.md` | AK 1–2, DoD 3–4 | VoiceOver entfällt laut Re-Audit |
| [#28](https://github.com/ralferlebach/moodle-mod_sideline/issues/28) | 2026-12-30 23:36 | E-28, `ai_records.php` | AK 5, DoD 4 (Review) | keine |

## 1. Abschlussmatrix

Logstellen beziehen sich auf das Nachweis-ZIP (`ci/<zelle>/ci-logs/…`, `static/…`, `negative/…`, `upgrade/…`).

### #34 · Dev: Codechecker und Adapter-Suiten

- **Restkriterien:** Codechecker mit Pluginpfad und unveränderten Schwellen. Toolversionen lokal und in CI angeglichen. Adapter in jeder Dev-Zelle aus Moodles Konfiguration, leere oder fehlende Suite und Fehler beider Durchläufe rot. PHPMD/PHPCPD als informativ gekennzeichnet. CI complete mit den Rulesets abgeglichen.
- **Dateien:** `.github/workflows/moodle-plugin-ci-dev.yml`, `.github/workflows/moodle-plugin-ci-main.yml`, `tools/ci/adapter_suites.sh` (neu), `tools/ci-local/ci.sh`, `tools/ci-local/setup.sh`.
- **Umsetzung:**
  - `codechecker … plugin` mit `--max-warnings 0`.
  - `adapter_suites.sh` in Dev, Main und lokal: Jede Suite läuft auch nach einem Fehler, FAIL bei Exit ≠ 0 oder ohne ausgeführten Test, Zusammenfassung mit aggregiertem Exit.
  - moodle-plugin-ci fest **4.5.13** in allen Workflows. `setup.sh` liest die Version aus dem Main-Workflow.
  - `phpmd`/`phpcpd` heißen „(informative, never fails the job)“.
  - Dev-Jobs heißen „Development: …“, auch „Development: CI complete“. Damit trägt der Kopf-Commit eines PRs nach `main` den Pflichtkontext „CI complete“ nur aus Main (es gibt kein Ruleset für `development`, per API geprüft).
- **Test und Ergebnis:**
  - In allen vier Zellen (§2): `codechecker rc=0` sowie `PASS slcmod_assign_testsuite: 2 tests`, `PASS slcmod_quiz_testsuite: 1 tests`, `adapter suites: passed (exit 0)`. Logs: `ci/<zelle>/ci-logs/codechecker.log`, `adapters.log`.
  - Negativproben (§3, N1/N2): leere bzw. fehlschlagende erste Suite, zweite erfolgreich; jeweils Exit 1, die zweite Suite lief und steht als PASS in der Zusammenfassung.
- **Offene Abweichung:** keine.
- **Blocker:** Der Dev-Lauf am Freeze-Commit (DoD 1) entsteht erst mit dem Push auf `development`. Gepusht wird von Ralf.
- **Nächster Abschlussweg:** Nach dem Push im Dev-Lauf „Code analysis“ (codechecker ausgeführt) sowie „PHPUnit / MOODLE_405_STABLE …“ und „PHPUnit / MOODLE_503_STABLE …“ prüfen: je 2 Assign- und 1 Quiz-Test, `adapter suites: passed`.
- **Abnahmestatus:** technisch vollständig; abschließbar mit dem Dev-Lauf.

### #38 · Die fünf Pflichtkontexte für main

- **Restkriterien:** die Kontexte CI complete, npm audit, Static rules, CodeQL und Workflow lint mit fachlicher Ausführung und passendem Anbieter; vorhandene Erzeuger prüfen, keine Doppelmeldung. Weitere Kriterien:
  - Umfang der Prüfungen;
  - kein Erfolg bei fehlender Eingabe;
  - geringe Tokenrechte und reproduzierbare Werkzeugstände;
  - Dateimodi unter `tools/`;
  - lokale Negativproben, Beleg am regulären PR.
- **Dateien:**
  - Workflows: alle fünf Workflows, `.github/codeql/codeql-config.yml` (neu);
  - Regeln: `.semgrep/sideline.yml` (neu);
  - Prüfskripte (neu): `tools/ci/npm_audit.sh`, `tools/ci/static_rules.sh`, `tools/ci/static_rules_fixtures/`, `tools/ci/codeql_check.py`, `tools/ci/workflow_lint.sh`, `tools/ci-local/codeql.sh`, `tools/ci-local/static_checks.sh`;
  - Werkzeugkette: `tools/ci-local/jest-amd/package.json` und `package-lock.json`, `tools/ci-local/js-checks.sh`;
  - Jest-Tests: `js/esm/tests/CommentaryPanel.test.tsx`, `tests/js/panel.test.js`;
  - Dokumentation: `docs/ABHAENGIGKEITEN.md`.
- **Umsetzung:** Vier Jobs in Main mit genau den Kontextnamen. Sie gehen nicht in „CI complete“ ein und ergeben keine neue Abhängigkeit.
  - **npm audit:** `tools/ci-local/jest-amd` und `tests/playwright` mit Lockfile, jeweils alle und Produktionsabhängigkeiten. FAIL bei Advisory, fehlendem Lockfile, leerem Scan, npm-Fehler, `package.json` im Paket. Das Paket liefert keine npm-Abhängigkeit aus. Die Jest-Kette hatte 25 Advisories (1 kritisch, 6 hoch, 18 mittel); mit Overrides (`glob` 15.0.20, `minimatch` 11.0.31, `parse5` 8.1.1) und `jest-axe` 11.0.0 sind es 0.
  - **Static rules:** Semgrep 1.180.0, 10 eigene Regeln (Superglobals, Codeausführung, `unserialize`, rohe HTTP-Aufrufe, rohe Parameter; Taint-Regeln für SQL, Ausgabe, Include, Weiterleitung; HTML-Injektion in JS). Selbsttest an Fixtures, gescannte = erwartete Dateien, jeder Befund FAIL. PHP ist damit abgedeckt, weil CodeQL PHP nicht unterstützt.
  - **CodeQL:** Bundle 2.27.6, `security-extended`, Sprachen `javascript-typescript` und `actions` über eigene Quellen, Tests und Workflows. `codeql_check.py` meldet FAIL ohne SARIF, ohne extrahierte Datei, ohne Regel oder bei jedem Ergebnis.
  - **Workflow lint:** actionlint 1.7.11 und shellcheck 0.11.0 mit Prüfsumme über alle fünf Workflows.
  - **Rechte:** `permissions: contents: read` oben in allen Workflows. Nur der CodeQL-Job erhält `actions: read` und `security-events: write`.
  - **Festgelegte Stände:** fremde Aktionen auf Commits (`shivammathur/setup-php` 2.41.0, `grafana/setup-k6-action` v1.3.0, `github/codeql-action` v4.39.6); Werkzeugversionen fest.
  - **Behobene Befunde:** Shell-Quoting in Workflows und zwei ReDoS-anfällige Ausdrücke in Jest-Tests.
  - **Dev:** dieselben Jobs unter „Development: …“.
  - **Dateimodi:** Das ZIP hat alle Dateien mit 0644 wie Git (100644, §4). Alle Skripte werden über `bash`/`php`/`python3` aufgerufen, die Wrapper `npm`/`composer` installiert `setup.sh` mit `install -m 755`. Alle Läufe dieser Lieferung liefen auf einem Checkout ohne Ausführungsbits (`checkout.sh`).
- **Test und Ergebnis:**
  - §2: npm audit PASS, Static rules PASS (106 Dateien, 0 Befunde, Selbsttest 10/10), CodeQL PASS (javascript 0 Ergebnisse, actions 0 Ergebnisse), Workflow lint PASS (5 Workflows).
  - §3, N3 bis N7: jede Negativprobe Exit 1.
- **Offene Abweichung:** keine.
- **Blocker:**
  1. Der Beleg der fünf Kontexte am regulären PR `development` → `main` (DoD 1) entsteht erst nach dem Push und dem PR durch Ralf. Ein künstlicher PR wird nicht erzeugt.
  2. **Externe Konfiguration:** Ob die CodeQL-Standardeinrichtung (Settings → Code security → Code scanning) aktiv ist, war mit dem Token nicht lesbar (HTTP 403). Ist sie aktiv, lehnt GitHub den Upload der erweiterten Konfiguration ab, und der Job „CodeQL“ wird rot. Dann die Standardeinrichtung abschalten. Der Kontext „CodeQL“ verlangt im Ruleset die App GitHub Actions (15368), die Standardeinrichtung kann ihn nicht liefern.
  3. Das Ruleset ist strikt: Der PR muss auf dem Stand von `main` sein.
- **Nächster Abschlussweg:** PR-Lauf: die fünf Checks mit Job, SHA und Ergebnis ablesen. Main-Stand und öffentliche Badges nach dem Merge getrennt belegen.
- **Abnahmestatus:** lokal vollständig belegt; abschließbar mit dem PR-Lauf.

### #35 · Herkunft historischer KI-Einträge im Modulkontext

- **Restkriterien:** unsichere Altzuordnungen von Widerruf, Frist und Instanzlöschung ausnehmen, gesicherte bleiben bereinigbar; bereits durchlaufene Upgrades einbeziehen; begrenztes Verfahren mit D3d/E-28; isolierter Upgrade-Nachweis; Regression und Doku.
- **Dateien:**
  - Datenbank: `db/install.xml`, `db/upgrade.php`;
  - KI-Kern: `classes/local/ai/ai_records.php`, `classes/local/ai/legacy_ai_entries.php`;
  - Prüfung und Datenschutz: `classes/local/privacy/operational_check.php`, `classes/privacy/provider.php`, `cli/privacy_check.php`, `lang/*/sideline.php`;
  - Tests: `tests/local/ai/legacy_origin_test.php` (neu), `tests/local/ai/legacy_ai_entries_test.php`, `tools/ci/upgrade_seed.php`, `tools/ci/upgrade_verify.php`;
  - Dokumentation: `docs/privacy/DATENSCHUTZ.md`, `docs/privacy/ENTSCHEIDUNGEN.md`, `README.md`, `CHANGES.md`.
- **Umsetzung:**
  - **Herkunftsfeld:** `sideline_aicall.origin` mit `call` | `legacy`.
  - **Upgrade-Schritt `2026123100`:** markiert jeden Herkunftssatz mit Registereintrag im Kontext einer Aktivität als `legacy`, in Blöcken und mit Hinweis im Upgrade-Protokoll. Das gilt auch auf Websites, die 0.4.2 bis 0.4.6 schon durchlaufen haben; das Plugin registriert seit 0.4.1 nur im Nutzerkontext. Der Schritt `2026110302` schreibt auf neuen Upgrades gleich `legacy`.
  - **Automatische Wege:** `forget()` (Widerruf, Instanzlöschung) und `forget_older_than()` (Frist) wirken nur auf `call`.
  - **Bestätigtes Verfahren:** `--list-unattributed` listet `legacy` zuerst, ohne Inhalte, mit Code. `--empty-unattributed --confirm` leert genau diese Menge, `--keep-unattributed --confirm` gibt sie frei; dabei wird der Herkunftssatz gelöscht, der Eintrag bleibt.
  - **Datenschutzanfrage:** `forget_for_privacy_request()` löscht die Herkunftssätze `legacy`; die Einträge leert in derselben Anfrage `core_ai` (4.5 und 5.3).
  - **Operative Prüfung:** zählt Nutzer- und Aktivitätskontext getrennt.
- **Test und Ergebnis:**
  - **`legacy_origin_test` (4 Tests), im isolierten Moodle in allen vier Zellen grün (512 Tests).** Testdaten: eigener und fremder Datensatz mit gleicher vollständiger Form im Modulkontext, ein Editor-Prompt, eine heutige belegte Aktion (`ai_records::attribute`). Ablauf:
    1. Markierung auf einer neuen und einer bereits migrierten Website.
    2. Widerruf, Task `purge_cache` und Instanzlöschung lassen `legacy` stehen und leeren die heutige Aktion. Danach Liste, falscher Code, Leeren, Wiederholung, Prüfung OK.
    3. Freigeben.
    4. Datenschutzanfrage.
  - **Upgrade-Zellen (§2):**
    - ab 0.4.6 auf 5.3/pgsql und 4.5/mariadb (bereits migrierter Bestand), ab 0.3.2 und ab 0.4.0 (vor `2026110302`), ab 0.4.1 mit Darüberkopieren auf 5.3/mariadb und 4.5/pgsql;
    - jede Zelle 41–43 PASS, 0 FAIL, unter anderem: „entries of the same complete form in the activity context: origin inferred (legacy)“, „withdrawal leaves every entry with an inferred origin“, „retention leaves every entry with an inferred origin“, „a wrong confirmation code empties nothing“, „the confirmed set is emptied … a second run finds nothing“.
- **Offene Abweichung:** keine. Grenze dokumentiert: Ein fremder Prompt mit genau dem festen Text bleibt ununterscheidbar, deshalb entscheidet die Administration nach Sichtung.
- **Blocker:** keiner. Die Entscheidung D3d gehört zu #14.
- **Nächster Abschlussweg:** Abnahme durch das Audit.
- **Abnahmestatus:** abschließbar.

### #36 · Bestätigung vor Löschen und Persona-Aktionen

- **Restkriterien:** GET ohne Mutation und ohne KI-Auftrag; Änderungen nur per POST mit sesskey, Capability und Objektbindung; Löschen mit Objektangabe, Bestätigung und Abbruch; echte Requests für Lesen, Abbruch, Bestätigung, fehlende Berechtigung und fremdes Objekt; KI über kontrollierten Testprovider; Fragen, Regeln und Personas einzeln.
- **Dateien:**
  - Seiten: `questions.php`, `rules.php`, `personas.php`, `lang/en/sideline.php`, `lang/de/sideline.php`;
  - Behat: `tests/behat/behat_mod_sideline.php`, `tests/behat/confirmations.feature` (neu), `tests/behat/sideline.feature`;
  - Generator: `tests/generator/behat_mod_sideline_generator.php` (Entität `personas`).
- **Umsetzung:**
  - **Fragen und Regeln:** Der Link führt zur Bestätigung (`$OUTPUT->confirm`) mit dem Namen des Objekts, „Löschen“ (POST, sesskey) und „Abbrechen“. Gelöscht wird nur per POST mit `require_sesskey()`, und nur ein Objekt dieser Instanz. Sonst ergibt sich `invalidrecordunknown`.
  - **Persona:** Freigeben und Zurückziehen sind Schaltflächen per POST mit `aria-label` samt Namen. GET, fehlender Schlüssel, unbekannte ID und unveränderter Status ergeben eine Fehlerseite ohne Änderung. Die KI-Vorschau erzeugt nur per POST mit sesskey.
- **Test und Ergebnis:** `confirmations.feature`, 5 Szenarien mit HTTP-Requests (GET/POST mit und ohne sesskey). Geprüft werden Anzahl der Fragen und Regeln, Persona-Status und Anzahl der Prompts des Testproviders:
  - Fragen: GET 0 Löschungen, Abbrechen, bestätigtes Löschen, ohne sesskey, fremde Aktivität, Lernende;
  - Regeln: dieselben Fälle;
  - Persona: GET-Link, POST ohne Schlüssel, ID 999999, Wiederholung, Lehrperson ohne Capability;
  - Vorschau: GET 0, POST ohne Schlüssel 0, POST mit Schlüssel 1.

  Alle 40 Behat-Szenarien sind in allen vier Zellen grün (`ci/<zelle>/ci-logs/behat.log`).
- **Offene Abweichung:** keine.
- **Blocker:** keiner.
- **Nächster Abschlussweg:** Abnahme durch das Audit.
- **Abnahmestatus:** abschließbar.

### #37 · Betriebs- und Datenschutzhinweise im Paket

- **Restkriterien:** Upgrade-, Fristen-, Privacy- und Legacy-Hinweise und Änderungsverlauf aus dem Paket erreichbar; interne Unterlagen ausgeschlossen; vier Fälle der KI-Aufrufe und Grenzen der Bereinigung; Branchweg; Artefakttest am tatsächlichen `git archive`.
- **Dateien:** `README.md`, `CHANGES.md` (aus `docs/CHANGELOG.md` verschoben), `.gitattributes`, `tools/ci/release_docs_check.sh` (neu), `.github/workflows/moodle-plugin-ci-main.yml` (Job „Release artefact contents“), `docs/environment-setup.md`.
- **Umsetzung:**
  - `README.md` ist eigenständig: Status 0.4.7/`2026123100`, Anforderungen, Installation, Aktualisieren, Aufbewahrung und Fristen, Datenschutz mit „KI-Aufrufe im Moodle-Kern“ (Zugeordnet, Fehlgeschlagen, Mehrdeutig, Altbestand) und „Altbestand bereinigen“, Administration, Entwicklung mit `development` → PR → `main`.
  - `CHANGES.md` liegt in der Wurzel.
  - `.semgrep/` ist ausgeschlossen und steht auf der Verbotsliste.
  - `release_docs_check.sh` prüft das Archiv:
    - Pflichtdateien, Release und Version, der Eintrag in CHANGES, Abschnitte und Begriffe;
    - jede Datei, auf die README verweist, liegt im Paket;
    - README verweist auf keine einzelne Datei unter `docs/`, `tools/` oder `.github/`.
- **Test und Ergebnis:**
  - §2: PASS am `git archive` des Freeze-Commits; Inhaltsliste in `static/release.list`.
  - §3, N8 bis N11: jede Negativprobe Exit 1.
  - Ein separates Release-ZIP ist nicht beigelegt.
- **Offene Abweichung:** keine.
- **Blocker:** keiner.
- **Nächster Abschlussweg:** Abnahme. Der Job läuft im PR-Lauf mit.
- **Abnahmestatus:** abschließbar.

### #6 · Ereignismatrix des Gruppenmodus

- **Restkriterium:** Matrix der zulässigen Gruppenereignisse fachlich abgenommen.
- **Datei:** `docs/privacy/ENTSCHEIDUNGEN.md` E-6.
- **Vorbereitet:**
  - Optionen A (Empfehlung, Stand), B, C, D mit Folgen, Bezug `GRUPPENAGGREGATE.md` §1.
  - Übergang von unbekannter zu verfügbarer Datenlage gesondert: Ü1 (Empfehlung) oder Ü2.
  - Keine neue Ereignisart vorweggenommen; D4 gemeinsam mit E-12.
- **Test:** Verhalten unverändert. Die bestehenden Gruppen-Tests laufen in allen Zellen grün mit.
- **Blocker:** Entscheidung der Produktverantwortung (mit DSB bei „darin gearbeitet“ und „Ergebnis verbessert“).
- **Nächster Abschlussweg:** E-6 ausfüllen und im Issue dokumentieren. Bei B, C oder Ü2 kleine Codeänderung mit Regression.
- **Abnahmestatus:** vorbereitet, extern.

### #12 · Restrisiken der Gruppenaggregate

- **Restkriterium:** Datenschutzbewertung und akzeptierte Restrisiken dokumentiert.
- **Datei:** E-12.
- **Vorbereitet:** Je R1–R9: Verhalten heute, Empfehlung, konkrete Gegenmaßnahme mit Aufwand und Folge, Zuständigkeit, Entscheidungsfeld. D4 gemeinsam mit E-6.
- **Test:** Verhalten unverändert, daher keine neue Regression.
- **Blocker:** Bewertung durch DSB.
- **Nächster Abschlussweg:** Tabelle ausfüllen. Bei gewählter Gegenmaßnahme betroffene Regressionen erweitern.
- **Abnahmestatus:** vorbereitet, extern.

### #14 · Datenschutzgrundlagen, Fristen, DSFA

- **Restkriterien:** Core-AI-Policy, Datenregister und Anbieter-Aufbewahrung mit operativer Prüfung, Lösch- und Auskunftsprozess; Datenschutz- und DSFA-Entscheidung ohne unzulässige Rohlogs.
- **Dateien:** E-14, `docs/privacy/DATENSCHUTZ.md` (§1, §3, §5, §7 um #35 ergänzt), `README.md`.
- **Vorbereitet:**
  - Der veraltete Live-Testauftrag unter D5 ist durch „Stand der Nachweise“ ersetzt.
  - D1–D5 mit Optionen und Empfehlung; D3d um `legacy` und `--keep-unattributed` erweitert.
  - Konfigurationsbeleg je Anbieter als Vorlage, ohne Rohdaten.
- **Test:** `operational_check_test`, `legacy_origin_test` und die Upgrade-Zellen mit `privacy_check` ohne FAIL, alle grün.
- **Blocker:** D1, D2, D3a–d, D5 durch DSB und Verwaltung; Konfigurationsbeleg durch den Betrieb.
- **Nächster Abschlussweg:** Vorlagen ausfüllen und im Issue ablegen.
- **Abnahmestatus:** vorbereitet, extern.

### #25 · NVDA-Durchlauf

- **Restkriterien:** NVDA mit Firefox/Chrome auf 5.3 (React) und 4.5 (AMD), Ergebnismatrix, Protokoll, gegebenenfalls Befunde.
- **Datei:** `docs/A11Y_SMOKE.md` §3 (Matrix mit 8 Abläufen × 4 Spalten), §4 (Protokollvorlage).
- **Vorbereitet:** Matrix, Vorlage, Seed (`tests/playwright/seed.php`). VoiceOver entfällt.
- **Test:** Die automatische Annäherung (Jest/axe, Playwright `screenreader.spec.js`) ist unverändert. Die Behat-axe-Prüfungen laufen in allen Zellen grün mit.
- **Blocker:** In dieser Umgebung gibt es keinen Screenreader. Die Durchführung braucht Windows mit NVDA, durch die Entwicklung oder eine qualifizierte Testperson.
- **Nächster Abschlussweg:** einmal durchführen, Protokoll ins Issue. Nur bei Befunden korrigieren und Regression sichern.
- **Abnahmestatus:** vorbereitet, Durchführung offen.

### #28 · Zugriff auf `ai_action_generate_text`

- **Restkriterien:** 4.5 und 5.3 mit den Varianten der Core-AI-Privacy-API berücksichtigt, kein Tabellenupdate ohne begründeten API-Vertrag; fachlicher Review der Kollision.
- **Datei:** E-28.
- **Vorbereitet:**
  - Bewertung des Kern-Providers in 4.5 und 5.3: gleiche vier Felder per `UPDATE`, alle Einträge der Person in den angefragten Kontexten; `ai_policy_register` wird gelöscht; 5.3 zusätzlich `ai_action_explain_text`.
  - Das Plugin übernimmt den Feldvertrag nur für `call`. Abgestimmt mit #35: Die Promptform allein genügt nicht.
  - Optionen A/B/C und das Review-Feld.
- **Test:** `ai_records_test`, `legacy_origin_test`, Wettläufe 5/5b, alle grün in allen Zellen.
- **Blocker:** Entscheidung der Produktverantwortung und des Betriebs; Review durch DSB.
- **Nächster Abschlussweg:** E-28 ankreuzen, Review ausfüllen. Bei B oder C folgt die Änderung.
- **Abnahmestatus:** vorbereitet, extern.

## 2. Qualitätsmatrix des Freeze

Alle Läufe auf einem sauberen Checkout (`tools/ci-local/checkout.sh`: Commit in ein Wegwerf-Repository nach `.gitignore`, neu geklont, ohne Ausführungsbits).

- **Geprüfter Tree:** `2d9cb7bdfcacdce0cd848386795f7788b1530e55`.
- **Lieferstand:** Er unterscheidet sich davon nur in Dateien, die keine dieser Prüfungen ausführt: Jobnamen und Kommentare im Dev- und Main-Workflow, `CHANGES.md`, `docs/` und die strengere Verweisprüfung in `tools/ci/release_docs_check.sh`, die nur die Prüfung „Release artefact docs“ ausführt. Die Liste steht im Nachweis-ZIP (`freeze/diff-tested-delivered.txt`). Die Prüfungen ohne Moodle-Site sind auf dem Lieferstand wiederholt (`freeze/static-rc.txt`).
- **Umgebung:**
  - Moodle 5.3.2+ (Build 20261215, `e1db652a`) und 4.5.17+ (Build 20261215, `6c9700dc`);
  - Datenbanken PostgreSQL 17.12 und MariaDB 11.4.13;
  - PHP 8.3.6 und 8.2.36;
  - moodle-plugin-ci 4.5.13, Node 22.24.0, Chrome for Testing 159.0.8154.112.
- **Adapter:** unverändert 0.4.0 (`2026110300`).

**moodle-plugin-ci je Zelle** (Exit-Code/Laufzeit in Sekunden; Log `ci/<zelle>/ci-logs/<schritt>.log`, Übersicht `rc.txt`, Versionen `versions.txt`). Umfang: das ganze Plugin samt Adaptern im Moodle-Baum. Codechecker und PHPDoc laufen mit `--max-warnings 0`, Grunt mit `--max-lint-warnings 0`. PHPUnit läuft mit `--fail-on-warning --fail-on-skipped --fail-on-incomplete`, ein übersprungener Test ist also ein Fehler.

| Schritt | 5.3 pgsql 8.3 | 5.3 mariadb 8.3 | 4.5 pgsql 8.2 | 4.5 mariadb 8.3 |
|---|---|---|---|---|
| install | 0 / 142 | 0 / 105 | 0 / 87 | 0 / 71 |
| phplint | 0 / 2 | 0 / 1 | 0 / 1 | 0 / 1 |
| phpcpd (informativ) | 0 / 0 | 0 / 0 | 0 / 0 | 0 / 0 |
| phpmd (informativ) | 0 / 7 | 0 / 7 | 0 / 7 | 0 / 7 |
| codechecker (moodle-cs) | 0 / 9 | 0 / 10 | 0 / 9 | 0 / 9 |
| phpdoc | 0 / 1 | 0 / 1 | 0 / 1 | 0 / 1 |
| validate | 0 / 0 | 0 / 0 | 0 / 0 | 0 / 0 |
| savepoints (Upgrade/XMLDB) | 0 / 0 | 0 / 0 | 0 / 0 | 0 / 0 |
| mustache | 0 / 0 | 0 / 0 | 0 / 0 | 0 / 0 |
| grunt (AMD, ESLint, Stylelint, Gherkin, Build) | 0 / 11 | 0 / 13 | 0 / 8 | 0 / 9 |
| phpunit: 512 Tests, 30 027 Assertions | 0 / 65 | 0 / 113 | 0 / 56 | 0 / 97 |
| Adapter: assign 2, quiz 1 | 0 / 3 | 0 / 3 | 0 / 2 | 0 / 3 |
| race: 11 PASS | 0 / 54 | 0 / 50 | 0 / 51 | 0 / 51 |
| behat: 40 Szenarien, 665 Schritte | 0 / 197 | 0 / 186 | 0 / 201 | 0 / 159 |

**Upgrade** (`tools/ci-local/upgrade.sh`). Ablauf: altes Release installieren, Seed, Plugin ersetzen, Upgrade, `upgrade_verify.php`. Log `upgrade/<zelle>.out`.

| Von | Moodle / DB / PHP | Darüberkopieren | Exit / s | Ergebnis |
|---|---|---|---|---|
| 0.4.6 (`2026111101`) | 5.3 / pgsql / 8.3 | nein | 0 / 185 | 41 PASS, 0 FAIL |
| 0.4.6 (`2026111101`) | 4.5 / mariadb / 8.3 | nein | 0 / 123 | 41 PASS, 0 FAIL |
| 0.3.2 (`2026110201`) | 5.3 / pgsql / 8.3 | nein | 0 / 171 | 43 PASS, 0 FAIL |
| 0.4.0 (`2026110300`) | 4.5 / pgsql / 8.2 | nein | 0 / 148 | 41 PASS, 0 FAIL |
| 0.4.1 (`2026110300`) | 5.3 / mariadb / 8.3 | ja: Abbruch mit `db/caches.php`, dann ersetzt | 0 / 153 | 43 PASS, 0 FAIL |
| 0.4.1 (`2026110300`) | 4.5 / pgsql / 8.2 | ja: Abbruch mit `db/caches.php`, dann ersetzt | 0 / 149 | 43 PASS, 0 FAIL |

**Ohne Moodle-Site und Frontend** (Log `static/`; Wiederholung auf dem Lieferstand `freeze/`):

| Prüfung | Werkzeug / Version | Umfang | Exit / s | Ergebnis |
|---|---|---|---|---|
| Release artefact docs (#37) | `git archive`, `release_docs_check.sh` | Archiv des Freeze-Commits | 0 / 0 | README und CHANGES 0.4.7, alle Verweise im Paket |
| npm audit (#38) | npm 10.9.9, Node 22 | jest-amd (441 Abhängigkeiten), playwright (6), je alle und Produktion | 0 / 1 | 0 Advisories, kein `package.json` im Paket |
| Static rules (#38) | Semgrep 1.180.0, `.semgrep/sideline.yml` | 100 PHP, 6 JS/TS (ausgelieferter Code), Selbsttest 3 Fixtures | 0 / 6 | 0 Befunde, 10/10 Regeln im Selbsttest |
| CodeQL (#38) | Bundle 2.27.6, `security-extended` | javascript-typescript 24 Dateien / 103 Regeln, actions 24 Dateien / 23 Regeln | 0 / 136 | 0 Ergebnisse |
| Workflow lint (#38) | actionlint 1.7.11, shellcheck 0.11.0 | 5 Workflows | 0 / 0 | 0 Befunde |
| Frontend (`js-checks.sh`) | ESLint, `grunt eslint:react`, `tsc`, Jest 30, jest-axe 11 | alle JS/TS des Plugins | 0 / 26 | esm/amd-Build aktuell, ESLint, React-Lint, tsc ohne Fehler; Jest React 24/24, AMD 20/20 |
| Coverage | PHPUnit mit pcov, `coverage_gate.php` | Plugin und Adapter, 515 Tests | 0 / 152 | 90,4 % (4330/4790), Untergrenze 80 % |
| PHPCS (Moodle) | moodle-cs aus moodle-plugin-ci 4.5.13 | ganzes Repository | 0 | keine Meldung |

## 3. Negativproben

Lokal, auf einer Kopie des Checkouts, ohne roten Remote-Lauf. Erwartet ist jeweils Exit ≠ 0. Log in `negative/` bzw. `static/`.

| Nr. | Prüfung | Eingriff | Exit | Meldung |
|---|---|---|---|---|
| N1 | `adapter_suites.sh` | erste Suite ohne Test, zweite erfolgreich | 1 | FAIL empty_suite, PASS passing_suite, `adapter suites: failed (exit 1)` |
| N2 | `adapter_suites.sh` | erste Suite schlägt fehl, zweite erfolgreich | 1 | FAIL failing_suite, PASS passing_suite |
| N3 | `npm_audit.sh` | Lockfile der Jest-Kette von 0.4.6 | 1 | FAIL jest-amd (all): 25 advisories (critical=1 high=6 moderate=18) |
| N4 | `static_rules.sh` | `$_GET` und SQL-Verkettung in `view.php` | 1 | FAIL sideline-superglobal-input view.php:50/51 |
| N5 | `static_rules.sh` | Fixture ohne `unserialize` | 1 | FAIL self-test: rules without a finding: sideline-unserialize |
| N6 | `workflow_lint.sh` | Job mit `${{ github.event.issue.title }}` und unquotierter Variable | 1 | actionlint „potentially untrusted“, shellcheck SC2086 |
| N7 | CodeQL + `codeql_check.py` | DOM-XSS in `amd/src` | 1 | FAIL js/xss amd/src/negative_sample.js:2 |
| N8 | `release_docs_check.sh` | README nennt `docs/privacy/DATENSCHUTZ.md` | 1 | refers to …, which only the repository has |
| N9 | `release_docs_check.sh` | README verlinkt nach `docs/` | 1 | dieselbe Meldung und „links into docs/ or tools/“ |
| N10 | `release_docs_check.sh` | CHANGES ohne `## 0.4.7` | 1 | no entry "## 0.4.7" |
| N11 | `release_docs_check.sh` | CHANGES.md nicht im Archiv | 1 | CHANGES.md is not in the package |

## 4. Paket und Abgleich mit Git

- **Codebase:** `mod_sideline-2026123100.zip`, Wurzelordner `sideline/`. Enthalten ist die ganze Codebase ohne `.git`, `node_modules` und lokale Laufartefakte, also auch `docs/`, `tools/`, `.github/`.
- **Dateimodi:** alle Dateien 0644, Verzeichnisse 0755, wie Git (100644 für alle Dateien).
- **Abgleich:** Das ZIP wurde in ein leeres Verzeichnis entpackt, mit `git add -A` in ein frisches Repository übernommen und mit dem Tree des Lieferstands verglichen. Tree-Hash, SHA-256 des ZIP und Dateizahl stehen in `freeze/manifest.txt` im Nachweis-ZIP.
- **Release-Artefakt:** `git archive` mit `export-ignore` ist davon getrennt (§2, #37). Ein eigenes Release-ZIP wird nicht geliefert.

## 5. Weggelassen

Laut Re-Audit, Abschnitt „Abbestellungen“:

- keine Gegenprobe mit 0.4.5;
- kein erneutes Millionenprofil für den unveränderten Nutzerkontext;
- kein Live-Test, keine Produktivprotokolle;
- keine erneuten Zoom-, RTL-, Mobil- oder Reduced-Motion-Sonderpakete und kein VoiceOver-Auftrag;
- keine Vollkopien unveränderter Altbelege.

Playwright bleibt manuell.
