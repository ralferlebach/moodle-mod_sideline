# Abhängigkeiten und bekannte Schwachstellen (Issue #27)

Stand 0.4.1, geprüft am 03.11.2026 mit `npm audit` gegen die GitHub Advisory Database.

## 1. Im Plugin ausgeliefert (Laufzeit)

| Bestandteil | Herkunft | Fremdcode | Befund |
|---|---|---|---|
| PHP-Code (`classes/`, `*.php`, `db/`, `backup/`, `adapter/`) | eigen | keiner, kein Composer, keine `thirdpartylibs.xml` nötig | – |
| AMD-Build `amd/build/panel.min.js` | eigen, gebaut mit Moodles `grunt amd` | keiner; nutzt `core/ajax` von Moodle | – |
| ESM-Build `js/esm/build/*.js` (Moodle 5.3) | eigen, gebaut mit Moodles `grunt esm` | keiner gebündelt: `react`, `react/jsx-runtime` und `@moodle/lms/core/ajax` sind Imports, die Moodle selbst bereitstellt (Import-Map) | React-Version und -Sicherheit liegen bei Moodle |
| `styles.css`, Sprachdateien, Templates | eigen | keiner | – |

Ergebnis: Das Plugin bündelt keine Bibliothek. Schwachstellen in React oder anderen Frontend-Bibliotheken betreffen es nur über die Moodle-Version der Website.

## 2. Nur für Entwicklung und Tests (nicht im Plugin-ZIP von `git archive`)

| Werkzeug | Festgelegt durch | Direkte Pakete | `npm audit` |
|---|---|---|---|
| Playwright-Journeys | `tests/playwright/package-lock.json` | `@playwright/test` 1.63.0, `@axe-core/playwright` 4.11.0 | 0 Befunde |
| NVDA-Suite (ab 0.4.8, nur Windows-Runner, Node 24) | `tests/nvda/package-lock.json` | `@guidepup/guidepup` 0.41.1, `@guidepup/playwright` 0.22.0, `@guidepup/setup` 0.30.0, `@playwright/test` 1.63.0; der NVDA-Build ist in Guidepups Manifest mit SHA-256 festgelegt | 0 Befunde |
| Jest für das AMD-Panel | `tools/ci-local/jest-amd/package-lock.json` (neu in 0.4.1; vorher ungepinnt installiert) | `jest` 30.5.2, `jest-environment-jsdom` 30.5.2, `babel-jest` 30.5.2, `@babel/core` 7.29.7, `@babel/preset-env` 7.29.7, `jest-axe` 11.0.0 (ab 0.4.7) | 0 Befunde (ab 0.4.7) |
| Jest und ESLint für das React-Panel | Moodles eigene `node_modules` (`npm ci` im Moodle-Baum) | – | Sache von Moodle |
| k6-Lasttest | Binärdatei, Version in `tests/load/README.md` | – | nicht mit npm prüfbar |
| moodle-plugin-ci | Composer, fest 4.5.13 (ab 0.4.7, vorher `^4`) | – | Sache des Projekts moodlehq |
| Semgrep, CodeQL, actionlint, shellcheck | Version in `tools/ci/static_rules.sh`, Bundle-URL im Workflow, Prüfsummen in `tools/ci/workflow_lint.sh` | – | – |

**Bis 0.4.6** meldete `npm audit` für die Jest-Werkzeugkette 19 Befunde (3 niedrig, 16 mittel) aus drei Advisories in transitiven Paketen (`deepmerge` über Jest, GHSA-gcqx-w48m-w2h4; `glob` ≤ 14.0.1, GHSA-3g3m-2fjr-6pw4; `minimatch` < 11.0.1, GHSA-g3hv-75wg-m249); sie waren als nicht ausnutzbar akzeptiert. **Ab 0.4.7 (#38)** schlägt der Job `npm audit` bei jedem Advisory fehl. Die Lockdatei setzt deshalb `overrides` für `glob` 15.0.20, `minimatch` 11.0.31 und `parse5` 8.1.1 (über `jest-environment-jsdom`) und hebt `jest-axe` auf 11.0.0; `npm audit` meldet 0 Befunde, die 20 Jest-Tests des AMD-Panels laufen unverändert. Ein Override auf eine neue Hauptversion kann bei einem Jest-Update brechen; dann zuerst prüfen, ob Jest die Pakete selbst angehoben hat, und den Override entfernen.

## 3. GitHub Actions

Die Aktionen von GitHub selbst (`actions/*`) laufen mit Haupt-Tag. Fremde Aktionen sind ab 0.4.7 auf Commits festgelegt (`shivammathur/setup-php` 2.41.0, `grafana/setup-k6-action` v1.3.0, `github/codeql-action` v4.39.6; Kommentar mit Tag hinter dem Commit), und alle Workflows haben oben `permissions: contents: read`; nur der CodeQL-Job erhält zusätzlich `security-events: write`. CodeQL (Actions) und actionlint prüfen das bei jedem Lauf.

## 4. Erneut prüfen

```bash
bash tools/ci/npm_audit.sh tools/ci-local/jest-amd tests/playwright
```
