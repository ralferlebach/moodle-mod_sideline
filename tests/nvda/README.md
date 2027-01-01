# Das Panel mit echtem NVDA

`panel.spec.js` bedient das Panel für Lernende mit NVDA unter Windows und prüft nach jeder Taste, was NVDA sagt und wo der Fokus steht (Issue #25). Was je Test erwartet wird, steht in `docs/A11Y_SMOKE.md`, Abschnitt 3.

## In GitHub

Workflow **Accessibility (NVDA)** (`.github/workflows/a11y-nvda.yml`): bei jedem Push auf `main` und von Hand. Vier Zellen, Moodle 4.5 und 5.3 je in Chrome und Firefox, `windows-2025`.

- **Moodle läuft auf dem Windows-Runner selbst** (PostgreSQL des Images, PHPs eingebauter Server, nur `127.0.0.1`). Es gibt keinen zweiten Runner, keinen Tunnel und keine öffentliche Adresse; mit dem Runner verschwindet alles.
- **NVDA** steuert [Guidepup](https://www.guidepup.dev/); Bibliothek, Setup-Werkzeug und Playwright sind in `package-lock.json` festgelegt, die NVDA-Version gehört zur Bibliothek.
- **Browser** sind die installierten Produkte: Google Chrome (Kanal `chrome`) und Mozilla Firefox (Kanal `moz-firefox`, über WebDriver BiDi).
- **Auswertung:** `tools/ci/browser_check.js --nvda` mit fester Testzahl. Wer einen Test ergänzt, ändert die Zahl im Workflow mit.

## Dateien

- `reader.js`: Tasten über NVDA, Ansagen und Fokus aufzeichnen, Protokoll nach `transcripts/` schreiben.
- `panel.spec.js`: sieben Tests, jeder mit eigener Person. Jeder Lauf braucht einen frischen Seed (`tests/playwright/seed.php`).
- `dryrun.js`: Probetreiber ohne Screenreader.

## Unter Windows lokal

```bash
npm ci && npx guidepup setup && npx guidepup install nvda
npx playwright test --project=chrome      # Werte des Seeds in der Umgebung, siehe tools/ci/browser_run.sh
```

## Probe unter Linux

`bash tools/ci-local/nvda-dryrun.sh MOODLE_503_STABLE` spielt dieselben Tastenfolgen in echtem Chrome und Firefox mit einem Ersatz für NVDA durch. Das zeigt, dass Selektoren, Tastenfolgen und Erwartungen zum Panel passen. **Es ist kein Nachweis für NVDA**, und die Auswertung lehnt solche Läufe ab.
