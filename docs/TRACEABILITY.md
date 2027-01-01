# Abdeckungsmatrix mod_sideline 0.4.8

Stand: 31.12.2026 (0.4.4 und 0.4.5 beheben nur CI- und Messbefunde, 0.4.6 die Re-Audit-Befunde #32 und #33, 0.4.7 die Befunde #34 bis #38 und bereitet #6, #12, #14, #25, #28 zur Entscheidung vor, Läufe in `docs/ISSUE_NACHWEISE_0.4.7.md`; die übrigen Nachweise der Anforderungen gelten aus 0.4.3, Läufe auf 0.4.6 in `docs/ISSUE_NACHWEISE_0.4.6.md`). Jede Zeile nennt die Umsetzung und den **ausgeführten** Nachweis. Ausgeführt heißt: lokal im Container gelaufen, nicht in GitHub-CI (siehe P-37).

Legende: ✔ umgesetzt und getestet · ◐ teilweise / mit benannter Lücke · ✘ offen

Testorte: `tests/**/*_test.php` (PHPUnit, mod_sideline_testsuite), `adapter/*/tests` (slcmod-Suites), `tests/behat/*.feature` (Behat), `js/esm/tests` und `tests/js` (Jest), `tests/playwright` (Playwright), `tests/nvda` (NVDA unter Windows).
Läufe (0.4.3, 09.11.2026): auf dem GitHub-Checkout des entpackten Auslieferungs-ZIP `mod_sideline-2026110900.zip`, mit moodle-plugin-ci 4.5.11 lokal. Ergebnisse: `docs/ISSUE_NACHWEISE_0.4.3.md`, Abschnitt „Gesamtergebnis“. Matrix 8/8, PHPUnit 500/500, Behat 35/35 Szenarien, Races 9/9, Upgrade 8/8, Coverage 90,20 %, Playwright 3 × 15/15 auf 5.3 und 4.5, k6 mit Gruppenpfad ohne Web-Service-Fehler. Neu gegenüber 0.4.2: PHPUnit `group_events_test`, `operational_check_test`, vier Fälle in `ai_records_test`; Behat `group_events.feature`; Playwright `screenreader.spec.js` (React und AMD); Jest Statusmeldung; Races Privacy-Löschung gegen den KI-Kern, gleicher Prompt eines anderen Plugins, Ende des Teilens auf zweitem Prozess; Upgrade aus vier Ausgangsständen in acht Zellen mit Darüberkopieren; Ausführungsplan und Million-Nutzende-Messung der Namensprüfung.

Läufe (0.4.2, 03.11.2026): auf dem GitHub-Checkout des entpackten Auslieferungs-ZIP, mit moodle-plugin-ci 4.5.11 lokal. Ergebnisse: `docs/ISSUE_NACHWEISE_0.4.2.md`, Abschnitt „Gesamtergebnis“. Neu gegenüber 0.4.1: PHPUnit 474 (vorher 461; `ai_records_test`, `day_count_test`), Behat 32 Szenarien (vorher 30; `group_daycount.feature`), Upgrade aus drei Ausgangsständen in sechs Zellen, Negativkontrolle zu #29, Messprofile `bench_names.php` und `bench_import.php` auf PostgreSQL und MariaDB.

Läufe (0.4.1, 03.11.2026): auf dem GitHub-Checkout (`tools/ci-local/checkout.sh`) des entpackten Auslieferungs-ZIP, mit moodle-plugin-ci 4.5.11 lokal. Ergebnisse und Einzelheiten: `docs/ISSUE_NACHWEISE_0.4.1.md`, Abschnitt „Gesamtergebnis“. Neu gegenüber 0.4.0: PHPUnit 461 (vorher 421), Behat 30 Szenarien (vorher 17; `course_union.feature`, `transfer.feature`, `languages.feature`), Playwright 10 Journeys (vorher 6; `a11y.spec.js`), Upgrade von 0.4.0 und von 0.3.2, `tools/bench_names.php`, unabhängiges Security-/Privacy-Review (`docs/security/REVIEW_0.4.1.md`).

Läufe (0.4.0, 03.11.2026), alle auf dem entpackten Auslieferungs-ZIP, mit moodle-plugin-ci 4.5.11 lokal:
- CI-Matrix 8/8 Zellen grün (4.5/8.2/pgsql, 4.5/8.3/mariadb, 5.0/8.2/pgsql, 5.0/8.3/mariadb, 5.1/8.3/pgsql, 5.2/8.3/mariadb, 5.3/8.3/pgsql, 5.3/8.3/mariadb), je 14 Schritte;
- PHPUnit 421/421 ohne Skips; Adapter-Suites grün; Behat 17/17 Szenarien, 225 Schritte; Races 5/5 (PG und MariaDB);
- Frontend: ESLint, `eslint:react`, `tsc` strict je 0 Befunde, Jest React 23/23, AMD 19/19, Bundles aktuell;
- Playwright 6/6 auf 5.3 und 4.5;
- Upgrade 0.3.2 → 0.4.0 auf 4.5/pgsql und 5.3/mariadb ohne Schemaabweichung, Datenprüfung 9/9;
- Gruppenpfad: Abfrageprofil 12/12 im Budget, k6 auf PG und MariaDB ohne Fehler.
Nachweise je Issue: `docs/ISSUE_NACHWEISE_0.4.0.md`.

Läufe (0.3.2, 02.11.2026), alle auf dem entpackten Auslieferungs-ZIP, mit moodle-plugin-ci 4.5.11 lokal (`tools/ci-local/ci.sh`, gleiche Schritte und Optionen wie `moodle-plugin-ci-main.yml`):
- CI-Matrix 8/8 Zellen grün:
  - 4.5/PHP 8.1/pgsql, 4.5/8.3/mariadb, 5.0/8.2/pgsql, 5.0/8.3/mariadb, 5.1/8.3/pgsql, 5.2/8.3/mariadb, 5.3/8.3/pgsql, 5.3/8.3/mariadb;
  - jeweils install, phplint, phpcpd, phpmd, codechecker (`--max-warnings 0`), phpdoc (`--max-warnings 0`), validate, savepoints, mustache, grunt (`--max-lint-warnings 0`), PHPUnit 302/302 (`--fail-on-warning`), Behat 13/13 Szenarien und 166/166 Schritte in Chrome.
- Adapter-Suites 3/3 auf 4.5 und 5.3.
- Frontend (`tools/ci-local/js-checks.sh`, Moodle 5.3):
  - ESLint mit Moodles Regeln über alle JS/TS-Dateien inklusive Tests und Playwright: 0 Befunde;
  - `grunt eslint:react`: 0 Befunde;
  - `tsc --noEmit` strict: 0 Befunde;
  - Jest React-Panel 20/20, AMD-Panel 17/17 (beide mit axe);
  - ESM- und AMD-Bundle entsprechen dem Neubau.
- Playwright 4/4 auf 5.3 (React-Panel) und 4.5 (AMD-Panel).
- Upgrade 0.3.1 → 0.3.2 auf 4.5 und 5.3: `check_database_schema` ohne Abweichung.

Läufe (0.3.0, 29.10.2026):
- PHPUnit 305/305 (302 Plugin, 3 Adapter):
  - PostgreSQL 17.11: Moodle 4.5 mit PHP 8.1, 5.0 mit PHP 8.2, 5.1, 5.2 und 5.3 mit PHP 8.3;
  - MariaDB 11.4.13: Moodle 4.5 und 5.3.
- Line Coverage 89,4 % (3107 von 3475 Zeilen, Klassen, Backup und lib.php).
- Behat 13/13 Szenarien mit 166 Schritten auf allen fünf Versionen (5 mit Headless-Chrome, 2 davon mit axe-WCAG-Prüfung).
- Jest: 20/20 React-Panel, 17/17 AMD-Panel.
- k6-Lasttest: 2549 Anfragen ohne Fehler.
- Code-Prüfungen:
  - phpcs Moodle-Standard: 0 Fehler, 0 Warnungen;
  - PHPCompatibility 8.1: ohne Befund;
  - Schemaabgleich nach Upgrade von 0.1.0: ohne Abweichung.

## Lastenheft

| ID | Status | Umsetzung | Nachweis |
|---|---|---|---|
| L-01 Aktivität mit Textfeldcharakter, mehrfach | ✔ | `display=inline`, `sideline_cm_info_view()`, `set_no_view_link()`; React ab 5.3, AMD-Panel 4.5–5.2 | `inline_display_test`, Behat „Two inline instances“ |
| L-02 Beobachtungsbereich | ✔ | `scope_resolver` (Kurs, Abschnitt rekursiv mit Subsektionen, Aktivitäten, Kursverbund) | `scope_test` |
| L-03 Nutzung, Abschluss, Bewertung, Bestehen, Fristen, Zugang, Kursabschluss | ✔ | `state_collector` (Log, Completion, Gradebook, Adapter, Availability), Kursabschluss über `completion_info` | `state_model_test`, `rule_evaluator_test`, Adapter-Tests |
| L-04 Statische Texte, Templates, KI | ✔ | `message_composer`, eigene Regel-Templates, `ai_gateway` | `commentary_service_test`, `custom_rules_test` |
| L-05 Drei Personas | ✔ | `persona_registry` | `ai_pipeline_test` |
| L-06 Mini-Interviews, Überspringen | ✔ | `dialog_manager`, `question_type`, `QuestionForm.tsx` | `dialog_test`, Jest, Behat „Learners answer a question“ |
| L-07 Sprache | ✔ | Templates in de/en mit Fallback auf Englisch. KI direkt in de/en, für weitere Sprachen mit Profil Erzeugung auf Englisch und gesonderter geprüfter Übersetzungsschritt, Sprachprüfung jeder Antwort, unbekannte Sprache bekommt die Vorlage | `ai_language_test`, `ai_integration_test` (Französisch über den echten Core-Provider), `state_model_test` (Zeitzone), Jest |
| L-08 KI und Kursverbünde separat schaltbar | ✔ | Einstellungen `aienabled`, `crosscourse` | `commentary_service_test`, `scope_test` |
| L-09 Subplugins `slcmod_*` | ✔ | `db/subplugins.json`, `local\adapter\{base,registry,facts}`, `slcmod_assign`, `slcmod_quiz` | `adapter_registry_test`, Adapter-Suites |
| L-10 Cache bis Zustandsänderung, Zeitabläufe | ✔ | Fingerprint über Empfehlungen, `next_transition`, Observer | `commentary_service_test`, `cache_concurrency_test` |
| L-11 Tippanimation, reduzierte Bewegung | ✔ | `useTypewriter.ts`, `prefers-reduced-motion` | Jest „respects reduced motion“, Playwright „with reduced motion …“ |
| L-12 Selektiver Export/Import ohne Personendaten | ✔ | `config_transfer`, `transfer.php` | `custom_rules_test` (Rundreise, Konflikte, Migration), Behat |
| L-13 Pseudonymisierung, lokale Auflösung | ✔ | `pseudonymizer`, Tokens für Personen, Gruppen, Aktivitäten, Daten | `ai_integration_test` (HTTP-Ebene), `group_mode_test` |
| L-14 Ohne KI / bei Ausfall | ✔ | Fallback-Kette | `ai_integration_test` (HTTP 500), `commentary_service_test` |
| L-15 Vollständige automatisierte Abdeckung | ✔ / ◐ | 461 PHPUnit (Line Coverage 87,1 %, CI-Untergrenze 80 %), Property-Test der Regeln (2000 Fälle), 30 Behat, 42 Jest, 10 Playwright, k6-Lasttest | Lücke: GitHub-CI-Lauf steht aus; die CI-Schritte laufen lokal 1:1 auf dem GitHub-Checkout (`tools/ci-local/`) |
| L-16 Vertraulichkeit | ✔ | keine Lehrenden-Endpunkte, `manage` ohne Leserechte | `external_test`, `dialog_test`, Behat |
| L-17 Admin-Debug-Export | ✔ | `debug_exporter`, `debug.php`, Audit-Log | `debug_export_test`, Behat |
| L-18 Persona-Freigabe | ✔ | `persona_manager`, `personas.php`, Teilmenge, Lernendenwahl | `persona_test`, Behat |
| L-19 Kursverbünde | ✔ | Kurse (`sideline_source`) und Kurszweige mit Unterkategorien (`sideline_sourcecat`). Gespeichert wird, wessen Rechte die Quelle tragen; bei jeder Anfrage werden diese Rechte geprüft (auch Verbote auf Kursebene) und die aktive Einschreibung der Person. Andere Lehrende überschreiben fremde Quellen nicht; höchstens 20 Kurse pro Person | `scope_test`, `course_branch_test` |
| L-20 Einwilligungsoption | ✔ | `consent_manager`, Widerruf im Panel | `commentary_service_test`, `access_security_test`, Behat |

## Pflichtenheft

| ID | Status | Umsetzung | Nachweis |
|---|---|---|---|
| P-01 Unabhängige Dimensionen, unknown explizit | ✔ | `activity_state` (inkl. Versuche, Abgabe, Sperrgrund, Nutzung) | `state_model_test`, `custom_rules_test` (unknown erfüllt nie) |
| P-02 Fristen getrennt, Öffnungs-/Schließzeiten | ✔ | Adapter-Fristen nach Overrides, `availability_analyser` | Adapter-Tests, `state_model_test` (AND/OR/NOT) |
| P-03 Core ist Autorität | ✔ | Verfügbarkeit nur aus `cm_info`, Adapter nur ergänzend, typgeprüft | `adapter_registry_test` |
| P-04 Empfehlung mit Ziel; Prüfung vor Auslieferung | ✔ | `message_composer::sanitize()` auch für Cache | `access_security_test` |
| P-05 Regeln mit Bedingungen, Cooldown, Häufigkeit | ✔ | `rule_schema`, `rule_evaluator::rule_custom()` | `custom_rules_test` |
| P-06 Deterministische Kollision | ✔ | Kategorie, Priorität, Schlüssel | `rule_evaluator_test` |
| P-07 Templates mit Sprache, Version, sicherer Ausgabe | ✔ | `template_registry`: Variablenschema mit Typen und Version je Vorlage; eigene Regeln mit `templateversion`; Versionen in Kommentar-Metadaten, Trace und Debug-Export; reine Textausgabe | `template_registry_test` (Schema gegen de/en, Versionierung) |
| P-08 Fallback-Reihenfolge | ✔ | `commentary_service` | `commentary_service_test` |
| P-09 KI ergänzt keine Fakten | ✔ / ◐ | Validator: Struktur, Tokens, Zahlen, Links. Semantik: `claim_checker` erlaubt Aussagen (bestanden, Erfolg, nicht bestanden, frei, gesperrt, Frist, Zeitangabe, Note, Versuch, Kursabschluss, Abgabe, Klick) nur, wo die Regel sie trägt. Geprüft wird jeder Block in allen Sprachen mit Phrasenlisten, die Sprache je Block; jeder Block darf nur eigene Platzhalter verwenden | `ai_language_test` (jede Vorlage de/en besteht, 19 erfundene Aussagen und 6 Mehrblock-Fälle abgelehnt), `ai_pipeline_test`. Rest: Phrasenlisten sind Heuristik, im Zweifel kommt die Vorlage. Für Übersetzungen nach fr/es/it/nl/pt gibt es keine zweite Aussagenprüfung; dort sichern gleiche Platzhalter und Zahlen sowie die Zielsprache je Block |
| P-10 Prompt-Schichten | ✔ | `prompt_builder` (Regeln zuerst, Persona, Absicht eigener Regeln, Fakten) | `persona_test` (Reihenfolge) |
| P-11–P-13 Persona-Grenzen | ✔ | Stilvorgaben, Validator | `ai_pipeline_test` |
| P-14 Custom-Personas | ✔ | versioniert, Freigabe, Prüfregeln; Vorschau für Entwurf, freigegebene und eingebaute Personas mit erfundenen Daten (Vorlagen, Prompt, KI-Beispiel mit denselben Prüfungen) | `persona_test`, `persona_preview_test`, Behat |
| P-15 Überspringen, Häufigkeit begrenzt | ✔ | Instanz- und Fragen-Cooldown | `dialog_test` |
| P-16 Fragetypen | ✔ | MC als Einfach- und Mehrfachauswahl (Mindest-/Höchstzahl, Verrechnung der Wirkungen), Freitext, Slider, semantisches Differenzial (0.4.0, #11) | `dialog_test`, `multiple_choice_test`, Jest (React, AMD), Behat „Learners select several options“, Playwright |
| P-17 Antworten, Aufbewahrung, Freitext nie an KI | ✔ | `answerretentiondays`, Freitext ohne Wirkung | `dialog_test`, `debug_export_test` |
| P-18 Nur erklärbare Wirkungen | ✔ | geschlossene Effektliste, Anzeige der Wirkung | `dialog_test`, Behat |
| P-19 Bearbeiten/Löschen | ✔ | `answer_question`, `delete_answer` | `dialog_test`, Jest, Behat |
| P-20 KI über `core_ai\manager` | ✔ | `core_text_generator` | `ai_integration_test` (echter Provider, gemocktes HTTP) |
| P-21 Placement-Entscheidung | ✔ | ADR-AI-01: kein eigenes Placement, eigene Capability `mod/sideline:useai` | `docs/adr/ADR-AI-01.md`, `ai_integration_test` |
| P-22 Nichts Identifizierendes an Provider | ✔ | Allowlist, Tokens | `ai_integration_test` prüft den HTTP-Body |
| P-23 Rückauflösung nach Validierung | ✔ | Auflösung nach Validator und Teilnehmer-Recheck | `group_mode_test` |
| P-24 Übersetzungsschritt | ✔ | Direkt in der Nutzersprache, wo die Aussagenprüfung die Sprache kennt (de, en). Sonst auf Englisch erzeugen und prüfen, dann gesonderter Übersetzungsschritt ohne Fakten. Platzhalter und Zahlen müssen identisch bleiben, die Zielsprache wird geprüft. Unbekannte Sprache bekommt die Vorlage | `ai_language_test`, `ai_integration_test` |
| P-25 Policy, Ausfall, Limits | ✔ | Policy, Capability, Stundenlimit, Fehler; websiteweit atomare Reservierung mit schlechtestem Fall (0.4.0, #8) | `ai_integration_test`, `commentary_service_test`, `ai_budget_test`, `tools/race/run.php` (20 Prozesse) |
| P-26 Core-/Provider-Protokolle prüfen | ✔ / ◐ | Technisch geprüft für 4.5 bis 5.3: Core speichert Prompt und Antwort mit Platzhaltern ohne Frist. Ab 0.4.3 leert die tägliche Aufgabe die Einträge des Plugins nach `airetentiondays`; operative Prüfung `cli/privacy_check.php`; Löschung sonst über Privacy API oder Datenregister (`docs/adr/ADR-AI-02.md`) | `ai_integration_test` (beide Aufrufe, Löschung durch `core_ai\privacy\provider`), `ai_records_test` (Frist, Einträge aus 0.4.1), `operational_check_test`, Race Privacy-Löschung. Offen: rechtliche Bewertung (E-14) |
| P-27 Cache-Key | ✔ | Fingerprint über Nutzer, Instanz, Konfiguration, Regeln, Persona-Version, Sprache, Empfehlungen | `commentary_service_test` |
| P-28 Invalidierung | ✔ | Completion, Grade, Versuche/Abgaben (Adapter), Struktur, Rollen, Einschreibung, Gruppen, Zeit | `cache_concurrency_test` |
| P-29 Observer nur markieren; atomare Versionskontrolle | ✔ | `stamp`, bedingtes UPDATE; Kursbereiche, verschobene Kurse und Kategorien, Rollen der autorisierenden Lehrperson (0.4.0, #16) | `cache_concurrency_test`, `source_authority_test` |
| P-30 Keine Neuerzeugung, nie geteilt | ✔ | | `commentary_service_test` |
| P-31 Admin-Einstellungen | ✔ | KI, Kursverbund, Personas, Aufrufe pro Stunde, Token-Budget pro Tag, Retention, Tracing; Interview-Richtlinie (an/aus, Fragetypen, Mindestabstand, Fragen pro Woche) als Obergrenze für jede Aktivität | `interview_policy_test`, `ai_language_test` (Kosten), Behat |
| P-32 Lehrende: Scope, Regeln, Templates, Persona, Dialoge | ✔ | Formular, `rules.php`, `questions.php` | Behat |
| P-33 Transfer mit Version, Vorschau, Konflikten, Mapping | ✔ | `config_transfer` Version 3: Kursverbund, Gruppen, Personas; keine stille Erstzuordnung; Rechte- und Strukturprüfung (0.4.0, #10, #18) | `custom_rules_test`, `config_transfer_test` |
| P-34 Backup/Restore, Privacy | ✔ | `backup/moodle2` (Konfiguration, Scope, Gruppen, Regeln, Fragen) | `backup_restore_test`, `debug_export_test`; Restore einer 4.5-Sicherung auf einer anderen 5.3-Website: Referenzen umgeschrieben, keine Personendaten (`tools/foreign_restore_*.php`) |
| P-35 Tests je Zustand, Regel, Persona, Dialogtyp, Subplugin, Recht | ✔ / ◐ | siehe Testorte; Property-Test der Regeln | Lücke wie L-15 |
| P-36 Negativtests | ✔ | | `access_security_test`, `state_model_test`, `rule_evaluator_test` |
| P-37 Matrix Moodle, PostgreSQL/MariaDB, CI | ◐ | lokal Moodle 4.5–5.3 auf PG 17, MariaDB 11.4 mit 4.5 und 5.3, Chrome 153; PHP 8.1 (4.5), 8.2 (5.0) und 8.3 zur Laufzeit | Lücke: GitHub-CI-Lauf steht aus; die CI-Schritte laufen lokal 1:1 (`tools/ci-local/`) |
| P-38 Barrierefreiheit | ✔ / ◐ | native Controls, Labels, Fokus, aria-live, reduzierte Bewegung; ab 0.4.3 Statusmeldung nach jeder Aktion (4.1.3) und Fokus-Umriss bei erzwungenen Farben (2.4.7) | Jest (axe), Behat mit axe (WCAG 1.3.1, 1.4.1, 4.1.2), Playwright mit axe und Tastaturbedienung, `screenreader.spec.js`; ab 0.4.8 echtes NVDA im Workflow `a11y-nvda.yml` (`docs/A11Y_SMOKE.md`, Abschnitt 3), ◐ bis zum ersten Lauf auf `main` |
| P-39 Performance-Budgets | ✔ | Budgets siehe unten, `tools/bench.php`, k6-Lasttest über HTTP | Messung unten, `cache_concurrency_test`, `tests/load/README.md` |
| P-40 Keine Lehrenden-Einsicht | ✔ | | `external_test` |
| P-41 Debug-Export | ✔ | | `debug_export_test` |
| P-42 Persona-Policy | ✔ | | `persona_test` |
| P-43 Kursverbünde | ✔ | Rechteentzug stoppt die Auswertung; Quellen ohne nachweisbare Lehrperson werden nicht ausgewertet, bis sie bestätigt sind (0.4.0, #5) | `scope_test`, `course_branch_test`, `source_authority_test`, Upgrade-Job |
| P-44 Moodle AI Policy | ✔ | | `ai_integration_test` |
| P-45 Einwilligung vor Verarbeitung | ✔ | | `commentary_service_test` |
| P-46 Protokollierung | ✔ | `sideline_consent_log` mit Art (Analyse, Freigabe, Name) | `group_mode_test`, `commentary_service_test` |
| P-47 Widerruf | ✔ | Status schreiben, dann löschen; Erzeugung schreibt, dann prüft; CAS-Konflikt verwirft den Text; letzte Prüfung vor jeder Auslieferung (0.4.0, #3); im KI-Kern nur die Einträge der eigenen Instanz, auch bei Widerruf während der Antwort (0.4.2, #28), nie nach einem fehlgeschlagenen Aufruf (0.4.6, #32); Einträge ohne Instanz aus Releases vor 0.4.3 nur in vollständiger Form und nur nach bestätigter Liste (0.4.6, #33); historische Einträge im Kontext der Aktivität mit Herkunft `legacy`, die Widerruf, Frist und Löschen der Instanz nicht mehr leeren, nur nach Sichtung (0.4.7, #35); Löschen und Persona-Status nur nach Bestätigung per POST (0.4.7, #36); Tageszählung der Gruppenaussagen (0.4.2, #30) | `delivery_atomicity_test`, `ai_records_test`, `legacy_ai_entries_test`, `legacy_origin_test`, Behat `confirmations.feature`, `tools/bench_legacy_ai.php`, `day_count_test`, `access_security_test`, `group_mode_test`, `tools/race/run.php`, Behat „A withdrawal in another tab“, `group_daycount.feature` |
| P-48 Privacy API | ✔ | alle 11 personenbezogenen Tabellen (0.4.2: `sideline_daycount`, `sideline_aicall`) und die Autor-IDs der Konfiguration; keine Personendaten im MUC | `debug_export_test`, `provider_test`, `ai_records_test`, `day_count_test`, `legacy_origin_test` (Datenschutzanfrage löscht Herkunftssätze `legacy`, 0.4.7) |
| P-49 Testabnahme | ✔ | | wie oben |

## Gruppenmodus (Konzept V1.2)

Entscheidungen (vom Auftraggeber mit „Alle umsetzen“ übernommen): nur innerhalb des Kurses; nur aktives Opt-in; keine Negativereignisse; nur Abschluss-Aggregate, Unterdrückung unter `groupminsize`.

| ID | Status | Nachweis |
|---|---|---|
| L-G01 Einzelperson | ✔ | `group_mode_test` 1; Lehrende erhalten nie Gruppenaussagen (`review_findings_test` 1) |
| L-G02 Geschlossene Gruppe, namentlich/allgemein | ✔ | `group_mode_test` 2, Behat Gruppenszenario |
| L-G03 Offene Gruppen, drei Stufen | ✔ | `group_mode_test` 3 |
| L-G04 Zugelassene Gruppen/Gruppierungen | ✔ | `group_mode_test` 3 (nicht zugelassen) |
| L-G05 Getrennte Freigabe, Namen gesondert | ✔ | `group_mode_test` 2 |
| L-G06 Widerruf inkl. Cache und laufender Erzeugung | ✔ | `group_mode_test` 6, Behat |
| L-G07 Transparenz | ✔ | Freigabetext im Panel, Jest |
| L-G08 Nichtteilnahme ohne Nachteil | ✔ | eigener Kommentar unabhängig von der Freigabe |
| P-G01 Mitgliedschaften, Wechsel, unsichtbare Gruppen | ✔ | `group_mode_test` 4, 5 |
| P-G02 Stufen als Obergrenze | ✔ | `group_mode_test` 2, 3 |
| P-G03 Versionierte Entscheidungen, kleine Aggregate, Interviews privat | ✔ | Freigabekreis mit Version (#9), Mindestgröße 3, Bänder, tagesstabiles Fenster (#12), Tageszählung in einer Tabelle mit gezielter Löschung (#30) | `group_mode_test` 6, 7, 8, `group_privacy_test`, `day_count_test`, `group_daycount.feature`; Restrisiken: `docs/privacy/GRUPPENAGGREGATE.md` |
| P-G04 Positive Ereignisarten, keine Ranglisten | ✔ | geöffnet, abgeschlossen, bestanden, einstellbar; nie Fehlversuche oder Noten (0.4.0, #6); ab 0.4.3 zusätzlich darin gearbeitet (Standardprotokoll) und Ergebnis verbessert (Bewertungsverlauf, nur anonym), Zeitfenster 1 bis 28 Tage, unbekannte Datenlage | `group_mode_test` 7, `group_privacy_test`, `group_events_test`, Behat `group_events.feature`; Matrix zur Freigabe: `docs/privacy/GRUPPENAGGREGATE.md`, Vorlage E-6 in `docs/privacy/ENTSCHEIDUNGEN.md` |
| P-G05 Cache | ✔ | `group_mode_test` 6 |
| P-G06 KI nur Tokens | ✔ | `group_mode_test` 9 |

## Performance-Budgets (P-39) und Messung

Gemessen mit `php tools/bench.php --users=200 --activities=30 --requests=1000 --workers=8` auf PostgreSQL 17, PHP 8.3 CLI, ohne KI:

| Messgröße | Budget | Gemessen |
|---|---|---|
| Erzeugung, p95 | ≤ 100 ms | 35,8 ms |
| Erzeugung, DB-Lesezugriffe | ≤ 30, unabhängig von der Aktivitätenzahl | 22 |
| Cache-Treffer, p95 | ≤ 20 ms | 8,9 ms |
| Cache-Treffer, DB-Lesezugriffe | ≤ 15 | 11 |
| Trefferquote bei 10 % Zustandswechseln | ≥ 80 % | 90,9 % |
| 8 parallele Worker, 1000 Anfragen | 0 Fehler | 0 Fehler, 218 Anfragen/s |
| KI-Aufrufe | ≤ `aihourlycap` je Stunde | per Test abgesichert |

### Über HTTP (k6, 29.10.2026)
Moodle 5.3, eingebauter PHP-Server mit 8 Workern auf 2 CPU-Kernen, 20 gleichzeitige Lernende für 60 s, danach 20 Sitzungen einer Person gleichzeitig:

| Messgröße | Budget | Gemessen |
|---|---|---|
| Fehler | 0 Web-Service-Fehler, < 1 % HTTP | 0 von 2549 Anfragen |
| Kommentar aus dem Cache, p95 | < 800 ms | 541 ms |
| Kommentar nach Zustandswechsel, p95 | < 1500 ms | 529 ms |
| Race, längste Antwort | < 10 s | 545 ms; danach genau eine aktuelle Cache-Zeile |

Nicht gemessen: KI-Latenz eines echten Providers.
