# Nachweise 0.4.8

**Maßgeblich ist Version `2027010100`**, Release `0.4.8`, Auslieferung `mod_sideline-2027010100.zip`. Teil A beschreibt diese Korrekturlieferung vom 01.01.2027, Teil B die Runde vom 31.12.2026 mit der nie veröffentlichten Nummer `2026123101`.

# Teil A: Korrekturlieferung `2027010100` (Re-Audit vom 01.01.2027)

Basis: `development` `ce81e7aed34d16de65ce01cf50b23ec80289cab3`. Ziel 8 von 8. Abschließbar nach dem Push mit grünem Dev-Lauf und nach dem Main-Lauf: **#40**. Die übrigen sieben brauchen Läufe auf GitHub oder Entscheidungen.

## #40: Versionsangaben

- **Befund bestätigt, Ursache gefunden:** Das ausgelieferte ZIP `2026123101` enthielt die richtige `version.php`. Im Commit fehlen gegenüber dem ZIP genau zwei Dateien, `version.php` und `README.md`; alles andere ist identisch.
- **Warum gerade diese:** Alle Auslieferungen trugen denselben festen Zeitstempel (31.12.2026, 00:00). Git vergleicht zuerst Größe und Zeit. In genau diesen zwei Dateien blieb auch die Größe gleich (nur Ziffern geändert), Git hielt sie deshalb für unverändert. Mit `core.checkStat=minimal`, `core.trustctime=false` und beiden ZIPs nachgestellt: dieselben zwei Dateien fehlen (`negative/git-stat.log`).
- **Nummer:** `2027010100` (Datum und Zähler). `2026123101` wird nicht wiederverwendet, weil sich der Inhalt geändert hat. Release bleibt 0.4.8, es gab keine Veröffentlichung.
- **Behoben:** `tools/ci-local/package.py` packt mit der aktuellen Zeit. `tools/ci/version_check.sh` verlangt dieselbe Version und dasselbe Release in `version.php`, `README.md` und im neuesten Eintrag von `CHANGES.md`, in Dev (bestehender Job „Stale files“) und in Main (bestehender Job „Release artefact contents“). Kein neuer Job, keine neue Bedingung.
- **Gegenprobe:** Auf `ce81e7a` meldet die Prüfung FAIL (`negative/version-check-ce81e7a.log`).
- **Kein Datenbankschritt.** Der Plugin-Code ist gegenüber Teil B unverändert, nur `version.php`.

## Abschlussmatrix

| Issue | Stand | Blocker | Nächster Schritt |
|---|---|---|---|
| [#40](https://github.com/ralferlebach/moodle-mod_sideline/issues/40) | behoben, lokal belegt | Main-Lauf (DoD 2) | Push, dann PR nach `main` |
| [#38](https://github.com/ralferlebach/moodle-mod_sideline/issues/38) | Dev-Lauf [53063093463](https://github.com/ralferlebach/moodle-mod_sideline/actions/runs/53063093463) grün | fünf Kontexte am regulären PR | PR `development` → `main` |
| [#39](https://github.com/ralferlebach/moodle-mod_sideline/issues/39) | unverändert aus Teil B | Läufe auf GitHub | auf `development` von Hand für 4.5 und 5.3 starten |
| [#25](https://github.com/ralferlebach/moodle-mod_sideline/issues/25) | unverändert aus Teil B, **kein Lauf mit echtem NVDA** | Workflow muss auf `main` liegen | Merge, dann Start von Hand |
| [#6](https://github.com/ralferlebach/moodle-mod_sideline/issues/6), [#12](https://github.com/ralferlebach/moodle-mod_sideline/issues/12), [#14](https://github.com/ralferlebach/moodle-mod_sideline/issues/14), [#28](https://github.com/ralferlebach/moodle-mod_sideline/issues/28) | Vorlagen unverändert | fachliche Entscheidungen | `docs/privacy/ENTSCHEIDUNGEN.md` ausfüllen |

## Läufe auf diesem Stand

| Lauf | Exit / s | Ergebnis | Log |
|---|---|---|---|
| moodle-plugin-ci 4.5.13, 5.3 pgsql, PHP 8.3 | 0 / 761 | alle Schritte rc=0; 512 PHPUnit-Tests, Adapter, 11 Race-Prüfungen, 40 Behat-Szenarien | `ci/503-pgsql-8.3/` |
| moodle-plugin-ci 4.5.13, 4.5 mariadb, PHP 8.3 | 0 / 763 | ebenso | `ci/405-mariadb-8.3/` |
| Upgrade `ce81e7a` → `2027010100`, 5.3 pgsql | 0 / 388 | 41 PASS, 0 FAIL | `upgrade/` |
| Upgrade 0.4.7 → `2027010100`, 4.5 mariadb | 0 / 259 | 41 PASS, 0 FAIL | `upgrade/` |
| Playwright, Zellen eines Push auf `main` | 0 / 443 | 4.5 und 5.3 je 15/15 | `playwright/` |
| Prüfungen ohne Moodle-Site, auf dem Lieferstand | 0 | Versionen, Paket, npm audit, Static rules, CodeQL, Workflow lint, Tests der Auswertung | `freeze/` |

Nicht wiederholt, weil der Plugin-Code unverändert ist: 5.3 mariadb, 4.5 pgsql, Upgrades ab 0.3.2 und 0.4.6, Probe ohne NVDA, Jest (Teil B).

# Teil B: Runde zum Re-Audit von 0.4.7

Stand: 31.12.2026. Version `2026123101`, Release `0.4.8`, Auslieferung `mod_sideline-2026123101.zip`, kein Datenbankschritt. Basis: `development` `693f7cb69e355538bc85587a4fef2801dbbc8c9d` (0.4.7). Die Issues verwaltet das Audit; auf GitHub wurde nichts geschrieben.

**Ziel 7 von 7. Mit dieser Lieferung allein ist keines der sieben abschließbar:**

- **#38, #39, #25:** umgesetzt und so weit belegt, wie es ohne Push geht. Zum Abschluss fehlen Läufe auf GitHub.
- **#6, #12, #14, #28:** Es liegt keine bestätigte Entscheidung vor, daher keine Codeänderung.

**Die wichtigste Grenze:** Die NVDA-Suite ist noch nie mit echtem NVDA oder unter Windows gelaufen. Belegt sind hier Aufbau, Tastenfolgen und Auswertung.

## 1. Abschlussmatrix

| Issue (gelesen am 31.12.2026) | Offene Kriterien zu Beginn | Ergebnis | Rest und Blocker | Nächster Schritt |
|---|---|---|---|---|
| [#38](https://github.com/ralferlebach/moodle-mod_sideline/issues/38) | AK 1, 3; DoD 1, 2 | Prüfer, Tests, lokaler Abgleich, Dev-Meldung, Änderungsverlauf | Dev-Lauf; fünf Kontexte am regulären PR | Push, dann PR `development` → `main` |
| [#39](https://github.com/ralferlebach/moodle-mod_sideline/issues/39) | AK 1–4; DoD 1, 2 | Workflow, Matrix, Auswertung; lokal 2 × 15/15 | Kandidatenläufe von Hand; erstes main-Ereignis | nach dem Push von Hand für 4.5 und 5.3 starten |
| [#25](https://github.com/ralferlebach/moodle-mod_sideline/issues/25) | AK 1, 2; DoD 1, 2; geänderter Auftrag 1–3 | Workflow, sieben Tests, Protokoll; zwei Panelfehler behoben | jeder Lauf mit echtem NVDA | erster Push auf `main`, danach Start von Hand |
| [#6](https://github.com/ralferlebach/moodle-mod_sideline/issues/6) | Abnahme der Ereignismatrix | Vorlage E-6 unverändert | Produktverantwortung, Datenschutz | E-6 ausfüllen |
| [#12](https://github.com/ralferlebach/moodle-mod_sideline/issues/12) | Bewertung R1–R9 | Vorlage E-12 unverändert | Datenschutz | E-12 ausfüllen, D4 mit E-6 |
| [#14](https://github.com/ralferlebach/moodle-mod_sideline/issues/14) | D1, D2, D3a–d, D5 | Vorlage E-14 unverändert | Datenschutz, Betrieb, Verwaltung | E-14 und Konfigurationsbeleg |
| [#28](https://github.com/ralferlebach/moodle-mod_sideline/issues/28) | AK 5; Review | Vorlage E-28 unverändert | Produktverantwortung, Betrieb | E-28 ausfüllen |

Vorlagen: `docs/privacy/ENTSCHEIDUNGEN.md`.

### #38

- **Ursache:** Das Protokoll des Jobs 163899104714 zeigt `--sarif-group-rules-by-pack`. Mit diesen Argumenten schreibt Bundle 2.27.6 die Regeln in `tool.extensions[]`. Der Prüfer aus 0.4.7 meldet auf so erzeugten Dateien dieselben zwei Zeilen wie auf GitHub (`negative/codeql-check-0.4.7-on-packs.log`).
- **Dateien:** `tools/ci/codeql_check.py`, `tools/ci/codeql_check_test.py` (neu), `tools/ci-local/codeql.sh`, `.github/codeql/codeql-config.yml`, beide `moodle-plugin-ci-*.yml`, `docs/CHANGELOG.md`.
- **Zahlen:** Der neue Prüfer nennt für 0.4.7 16 JS/TS-Quellen und 5 Workflows wie das CodeQL-Protokoll; die 24 extrahierten Dateien weist er getrennt aus.
- **`docs/CHANGELOG.md`:** Ein ZIP überschreibt, löscht aber nichts. Die Datei ist deshalb Teil der Lieferung und verweist nur noch auf `CHANGES.md`. Damit sind Git und ZIP deckungsgleich.

### #39

- **Dateien:** `.github/workflows/playwright.yml`, `tools/ci/playwright_matrix.sh`, `browser_site.sh`, `browser_run.sh`, `browser_check.js` mit Tests (alle neu), `tools/ci-local/playwright.sh`, `tests/playwright/playwright.config.js`, `tests/playwright/seed.php`.
- **Push ohne Eingaben:** Selbsttest mit zehn Fällen, darunter fehlende Eingabe, unbekannter Branch, Pull Request (`freeze/playwright-matrix-tests.log`). `playwright.sh push` führt genau diese Zellen aus.

### #25

- **Dateien:** `.github/workflows/a11y-nvda.yml`, `tests/nvda/` (neu), `tools/ci-local/nvda-dryrun.sh` (neu), `amd/src/panel.js`, `js/esm/src/CommentaryPanel.tsx`, Builds, `lang/*/sideline.php` (`ui_answerdeleted`), `docs/A11Y_SMOKE.md`.
- **Abweichung vom Beispiel:** Moodle läuft auf dem Windows-Runner selbst, ohne zweiten Runner und ohne Tunnel.
- **Behobene Befunde:** Löschen wurde nur als „Saved.“ angesagt; die Persona-Auswahl in React sprang bis zur Serverantwort zurück. Regression in Jest beider Panels bzw. im React-Panel.
- **Gegenprobe:** Mit dem React-Panel aus 0.4.7 schlagen genau die Tests „persona“ und „deleting an answer“ fehl (`negative/panel-0.4.7.log`).

## 2. Qualitätsmatrix

**Stände.** Geprüfter Tree `6ab9f6070b884e6b86384369c70242d922e21436`. Danach geändert: `tools/ci/upgrade_seed.php` (Upgrade-Zellen damit wiederholt, siehe unten) und dieses Dokument. Die Prüfungen ohne Moodle-Site sind auf dem Lieferstand wiederholt (`freeze/`). Tree, SHA-256 und Differenz: `freeze/manifest.txt`.

**Umgebung.** Moodle 5.3.2+ (`e1db652a`) und 4.5.17+ (`6c9700dc`), Build 20261215; PostgreSQL 17, MariaDB 11.4.13; PHP 8.3.6 und 8.2.36; moodle-plugin-ci 4.5.13.

**moodle-plugin-ci** (Exit-Code / Sekunden; `ci/<zelle>/ci-logs/`)

| Schritt | 5.3 pgsql 8.3 | 4.5 pgsql 8.2 | 5.3 mariadb 8.3 | 4.5 mariadb 8.3 |
|---|---|---|---|---|
| install | 0 / 90 | 0 / 77 | 0 / 72 | 0 / 64 |
| phplint | 0 / 0 | 0 / 1 | 0 / 0 | 0 / 1 |
| phpcpd, phpmd (informativ) | 0 / 10 | 0 / 6 | 0 / 5 | 0 / 5 |
| codechecker | 0 / 8 | 0 / 10 | 0 / 9 | 0 / 8 |
| phpdoc, validate, savepoints, mustache | 0 / 1 | 0 / 1 | 0 / 1 | 0 / 1 |
| grunt | 0 / 9 | 0 / 7 | 0 / 9 | 0 / 7 |
| phpunit: 512 Tests, 30 027 Assertions | 0 / 66 | 0 / 48 | 0 / 93 | 0 / 91 |
| Adapter: assign 2, quiz 1 | 0 / 3 | 0 / 2 | 0 / 3 | 0 / 3 |
| race: 11 PASS | 0 / 51 | 0 / 51 | 0 / 50 | 0 / 50 |
| behat: 40 Szenarien, 665 Schritte | 0 / 184 | 0 / 159 | 0 / 173 | 0 / 153 |

**Weitere Läufe**

| Prüfung | Umfang | Exit / s | Ergebnis | Log |
|---|---|---|---|---|
| Upgrade 0.4.7 → 0.4.8 | 5.3 pgsql 8.3 | 0 / 183 | 41 PASS, 0 FAIL | `upgrade/` |
| Upgrade 0.4.7 → 0.4.8 | 4.5 mariadb 8.3 | 0 / 128 | 41 PASS, 0 FAIL | `upgrade/` |
| Upgrade 0.4.6 → 0.4.8 | 5.3 mariadb 8.3 | 0 / 150 | 41 PASS, 0 FAIL | `upgrade/` |
| Upgrade 0.3.2 → 0.4.8 | 4.5 pgsql 8.2 | 0 / 152 | 43 PASS, 0 FAIL | `upgrade/` |
| Playwright, Zellen eines Push auf `main` | 4.5 (PHP 8.2) und 5.3 (PHP 8.3) | 0 / 288 | je 15/15 | `playwright/` |
| Frontend (`js-checks.sh`) | ESLint, React-Lint, tsc, Jest, Builds | 0 / 15 | React 25/25, AMD 20/20, Builds aktuell | `js.log` |
| CodeQL 2.27.6 | beide SARIF-Formen | 0 | 103 Regeln / 22 Quellen, 23 Regeln / 6 Workflows, 0 Ergebnisse | `freeze/codeql.log` |
| npm audit | jest-amd 441, playwright 6, nvda 57 Abhängigkeiten | 0 | 0 Advisories | `freeze/npm-audit.log` |
| Static rules, Semgrep 1.180.0 | ausgelieferter Code | 0 | 0 Befunde, Selbsttest 10/10 | `freeze/static-rules.log` |
| Workflow lint | 6 Workflows | 0 | 0 Befunde | `freeze/workflow-lint.log` |
| Tests der Auswertung | CodeQL 15, Browser 5, Matrix 10 | 0 | alle bestanden | `freeze/` |
| **Probe ohne NVDA** | 4.5 und 5.3, je Chrome 159 und Firefox 162 | 0 / 1121 | je 7/7, **kein NVDA-Nachweis** | `probe-ohne-nvda/` |

**N/A in dieser Runde:** Coverage (kein PHP-Verhalten geändert, zuletzt 90,4 % in 0.4.7), YUI (kein YUI-Code), vollständige Main-Matrix (nur auf GitHub).

**Zwischenbefund:** Der erste Durchlauf der Upgrades ab 0.4.7 war rot. Das Seed-Skript legte historische Einträge ohne Herkunft an, wie Releases bis 0.4.6; auf einer Website mit 0.4.7 sind sie bereits als `legacy` markiert. Behoben im Seed, nicht im Plugin. Der Upgrade-Job in Main (Vorgänger ab jetzt 0.4.7) wäre sonst fehlgeschlagen.

## 3. Negativproben

| Eingriff | Ergebnis | Log |
|---|---|---|
| Prüfer aus 0.4.7 auf gruppiertem SARIF | Exit 1, „no query ran“ | `negative/codeql-check-0.4.7-on-packs.log` |
| DOM-XSS in `amd/src` | FAIL js/xss in beiden Formen | `negative/codeql-xss.log` |
| NVDA-Suite unter Linux ohne Ersatz | Exit 1, Auswertung FAIL | `negative/nvda-missing.log` |
| Probe ohne NVDA als Nachweis eingereicht | Auswertung FAIL „ran without a real NVDA“ | `negative/dryrun-as-evidence.log` |
| React-Panel aus 0.4.7 | zwei Tests FAIL | `negative/panel-0.4.7.log` |
| Zweiter Testserver auf demselben Port | Abbruch „something else already answers“ | – |
