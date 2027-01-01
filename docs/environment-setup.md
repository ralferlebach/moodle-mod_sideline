# environment-setup.md – Entwicklungs- und Prüfumgebung für mod_sideline

Diese Anleitung baut die Umgebung auf, in der `mod_sideline` entwickelt und **vor jeder Auslieferung** geprüft wird.

Grundsatz: Geprüft wird mit denselben Werkzeugen und Optionen wie auf GitHub, nicht mit Nachbauten. Kern ist **moodle-plugin-ci 4**, lokal ausgeführt (Abschnitt 4). Dazu kommen die Frontend-Prüfungen, die moodle-plugin-ci nicht abdeckt (Abschnitt 5), und die Abnahme des ausgelieferten ZIP (Abschnitt 8).

> **Konvention:** QUELLE = `/home/claude/work/moodle-mod_sideline` (Arbeitskopie, wird ausgeliefert).
> Moodle-Bäume unter `/home/claude/moodle*` sind Entwicklungs-Sites. `tools/mirror.sh [ROOT]` spiegelt die Quelle hinein.
> Nie im Spiegel entwickeln: Er wird bei jedem Lauf überschrieben.
> CI-Läufe legen eigene Wegwerf-Bäume unter `/home/claude/ci/<version>-<db>-<php>/` an.

---

## 0. Zielzustand

| Komponente | Wert |
|---|---|
| Moodle | 4.5, 5.0, 5.1, 5.2, 5.3 (Branches `MOODLE_405_STABLE` … `MOODLE_503_STABLE`) |
| PHP | 8.3 (Standard), 8.2 parallel für die Matrix (8.1 nur noch für Laufzeittests außerhalb der Matrix) |
| Datenbanken | PostgreSQL 17 (Port 5432), MariaDB 11.4 (Port 3307) |
| moodle-plugin-ci | 4.5.x unter `/opt/mpci/ci`, mit Wrappern unter `/opt/mpci/wrap` |
| Browser | Chromium 153 aus Playwright (`/opt/pw-browsers`), ChromeDriver 153, Xvfb |
| Node.js | 22 (`/opt/node22`) |
| Speicher | Die Plattensumme ist begrenzt (etwa 40 GB). Ein CI-Lauf belegt mit den Wrappern etwa 1,5 GB. |

Layout: Ab Moodle 5.1 liegt das Plugin unter `public/mod/sideline`, in 4.5 und 5.0 unter `mod/sideline`.

## 1. Systempakete und PHP

```bash
apt-get update -qq
apt-get install -y -qq php8.3-cli php8.3-{xml,mbstring,curl,zip,gd,intl,pgsql,mysql,soap,xmlrpc,pcov} \
    composer locales xvfb openjdk-17-jre-headless
locale-gen en_AU.UTF-8 && update-locale          # PHPUnit-Init braucht en_AU.UTF-8
```

PHP 8.1 und 8.2 kommen aus dem PPA `ondrej/php`. `add-apt-repository` fehlt, deshalb wird das Repository von Hand eingetragen:

```bash
curl -fsSL "https://keyserver.ubuntu.com/pks/lookup?op=get&search=0x14AA40EC0831756756D7F66C4F4EA0AAE5267A6C" \
  | gpg --dearmor > /usr/share/keyrings/ondrej-php.gpg
echo "deb [signed-by=/usr/share/keyrings/ondrej-php.gpg] https://ppa.launchpadcontent.net/ondrej/php/ubuntu noble main" \
  > /etc/apt/sources.list.d/ondrej-php.list
apt-get update
for v in 8.1 8.2; do apt-get install -y php$v-cli php$v-{pgsql,mysql,intl,xml,mbstring,curl,zip,gd,soap,bcmath}; done
update-alternatives --set php /usr/bin/php8.3
```

`max_input_vars` muss für **jede** PHP-Version mindestens 5000 sein. Das `-d`-Flag erreicht Unterprozesse nicht:

```bash
for v in 8.1 8.2 8.3; do echo "max_input_vars=5000" > /etc/php/$v/cli/conf.d/99-moodle.ini; done
```

## 2. Datenbanken

**PostgreSQL 17** (die Distribution hat nur 16):

```bash
apt-get install -y -qq postgresql-common && /usr/share/postgresql-common/pgdg/apt.postgresql.org.sh -y
apt-get install -y -qq postgresql-17
pg_ctlcluster 17 main start
su postgres -c "psql -c \"CREATE USER moodle WITH PASSWORD 'moodle' CREATEDB SUPERUSER;\""
su postgres -c "psql -c \"CREATE DATABASE moodle OWNER moodle ENCODING 'UTF8';\""
```

`CREATEDB` braucht moodle-plugin-ci, weil es seine Datenbank selbst anlegt. Der Cluster überlebt keinen Container-Neustart: `pg_ctlcluster 17 main start` (macht auch `tools/mirror.sh`).

**MariaDB 11.4** als Binärarchiv (die Distribution hat 10.11):

```bash
curl -O https://archive.mariadb.org/mariadb-11.4.13/bintar-linux-systemd-x86_64/mariadb-11.4.13-linux-systemd-x86_64.tar.gz
tar xzf mariadb-11.4.13-linux-systemd-x86_64.tar.gz -C /opt && ln -sfn /opt/mariadb-11.4.13-linux-systemd-x86_64 /opt/mariadb
/opt/mariadb/scripts/mariadb-install-db --basedir=/opt/mariadb --datadir=/home/claude/mariadb-data --user=root
/opt/mariadb/bin/mariadbd --basedir=/opt/mariadb --datadir=/home/claude/mariadb-data --user=root --port=3307 \
    --bind-address=127.0.0.1 --socket=/tmp/mariadb.sock \
    --character-set-server=utf8mb4 --collation-server=utf8mb4_unicode_ci &
# Etwa zehn Sekunden warten, bis "ready for connections" im Log steht.
/opt/mariadb/bin/mariadb -uroot --socket=/tmp/mariadb.sock -e "
  CREATE USER IF NOT EXISTS 'moodle'@'127.0.0.1' IDENTIFIED BY 'moodle'; GRANT ALL ON moodle.* TO 'moodle'@'127.0.0.1';
  CREATE USER IF NOT EXISTS 'ci'@'127.0.0.1' IDENTIFIED BY 'ci'; GRANT ALL ON *.* TO 'ci'@'127.0.0.1' WITH GRANT OPTION;"
```

## 3. Moodle-Bäume 4.5 bis 5.3

Die Bäume sind Entwicklungs-Sites. Ihre Git-Klone sind außerdem die Quelle für die CI-Läufe (`file://`), damit nicht jeder Lauf Moodle neu von GitHub holt.

| Baum | Branch | Layout | PHPUnit | DB (PG) | wwwroot / Behat |
|---|---|---|---|---|---|
| `/home/claude/moodle` | MOODLE_503_STABLE | `public/` | 11 | `moodle` | 8000 / 8090 |
| `/home/claude/moodle405` | MOODLE_405_STABLE | klassisch | 9.6 | `moodle405` | 8105 / 8205 |
| `/home/claude/moodle500` | MOODLE_500_STABLE | klassisch | 11 | `moodle500` | 8110 / 8210 |
| `/home/claude/moodle501` | MOODLE_501_STABLE | `public/` | 11 | `moodle501` | 8111 / 8211 |
| `/home/claude/moodle502` | MOODLE_502_STABLE | `public/` | 11 | `moodle502` | 8112 / 8212 |

```bash
B=405   # 503: Zielordner /home/claude/moodle
git clone --depth 1 -b MOODLE_${B}_STABLE https://github.com/moodle/moodle.git /home/claude/moodle$B
cd /home/claude/moodle$B && COMPOSER_ALLOW_SUPERUSER=1 composer install --no-interaction --prefer-dist
# Composer holt die Pakete hier als Git-Klone (kein Zugriff auf die GitHub-API): .git in vendor löschen spart GB.
find vendor -mindepth 2 -maxdepth 3 -type d -name .git -prune -exec rm -rf {} +
/home/claude/work/moodle-mod_sideline/tools/mkconfig.sh $B      # config.php, Datenroots, Datenbank
/home/claude/work/moodle-mod_sideline/tools/mirror.sh /home/claude/moodle$B
php admin/cli/install_database.php --agree-license --adminpass='Admin-123!' --fullname=M$B --shortname=m$B
```

Für die tägliche Entwicklung (schneller als ein CI-Lauf):

```bash
bash tools/mirror.sh /home/claude/moodle && cd /home/claude/moodle
php admin/cli/upgrade.php --non-interactive
php public/admin/tool/phpunit/cli/init.php && vendor/bin/phpunit --testsuite mod_sideline_testsuite
```

**Achtung:** `init.php` gibt Debug-Meldungen (etwa von XMLDB) nur aus und läuft weiter. moodle-plugin-ci bricht bei jeder solchen Meldung ab. Die Entwicklungs-Site ersetzt daher nie den CI-Lauf aus Abschnitt 4.

## 4. moodle-plugin-ci lokal (Pflicht vor jeder Auslieferung)

### 4.1 Einrichtung

```bash
mkdir -p /tmp/claude-0/cd && cd /tmp/claude-0/cd && npx -y @puppeteer/browsers install chromedriver@159.0.8154.112
/home/claude/work/moodle-mod_sideline/tools/ci-local/setup.sh
```

`setup.sh` installiert moodle-plugin-ci nach `/opt/mpci/ci` in der Version, die `moodle-plugin-ci-main.yml` festlegt (0.4.7: 4.5.13, `composer create-project … moodlehq/moodle-plugin-ci ci 4.5.13`, wie im Workflow); weicht die installierte Version ab, installiert es neu. Dazu kommen drei Anpassungen an diesen Container. Keine davon ändert, was geprüft wird:

| Hindernis | Lösung (`tools/ci-local/`) |
|---|---|
| Der Proxy blockt GitHub-Archive (`github.com/<owner>/<repo>/archive/<tag>.tar.gz`), Git selbst geht. Moodles `npm-shrinkwrap.json` verweist auf zwei solche Pakete (`shifter`, `istanbul`, Forks von andrewnicols). | `npm`-Wrapper: baut das Archiv aus dem Git-Tag und trägt es als lokale Datei ein, nur in der Wegwerf-Kopie des Laufs. Identische `node_modules` werden als Hardlinks wiederverwendet. |
| Composer holt ohne GitHub-API jedes Paket als vollen Git-Klon: mehrere GB pro Lauf. Die Platte läuft voll. | `composer`-Wrapper: verlinkt `vendor/` eines Moodle-Baums mit identischer `composer.lock` als Hardlinks. Composer prüft dann nur noch. |
| Kein Docker, also kein Selenium-Container. Chrome startet als root nur mit `--no-sandbox`. | `/opt/google/chrome/chrome` ist ein Wrapper um Playwrights Chromium mit `--no-sandbox`. ChromeDriver läuft unter Xvfb auf Port 4444 (`/wd/hub`), wie Selenium. |

### 4.2 Ein Lauf

Alle Skripte werden mit `bash` aufgerufen, nie direkt: Kommt die Codebasis ohne Dateirechte ins Repository (Upload im Browser, Windows), fehlt das Ausführungsrecht, und ein direkter Aufruf scheitert mit `Permission denied` (so geschehen im Frontend-Job von 0.4.0).

**Abnahme immer auf dem GitHub-Checkout, nicht auf der Arbeitskopie.** `checkout.sh` baut, was GitHub Actions auschecken würde: Es übernimmt die Codebasis mit `git add -A` (also mit `.gitignore`) in ein Wegwerf-Repository, klont sie neu und entfernt alle Ausführungsrechte. Es meldet jede Datei, die `.gitignore` ausschließt, und endet dann mit Fehler. In 0.4.0 hat das unverankerte Muster `ci/` in `.gitignore` das Verzeichnis `tools/ci/` mit der Upgrade-Fixture versteckt; lokal fiel das nicht auf, weil die Läufe die Arbeitskopie kopierten.

```bash
bash tools/ci-local/checkout.sh /tmp/co                     # GitHub-Checkout; Fehler, wenn .gitignore etwas versteckt
SRC=/tmp/co bash /tmp/co/tools/ci-local/ci.sh MOODLE_503_STABLE pgsql 8.3            # alle Schritte
SRC=/tmp/co bash /tmp/co/tools/ci-local/ci.sh MOODLE_405_STABLE pgsql 8.2 "codechecker phpdoc"   # einzelne Schritte, nach einem install
MOODLE_REPO=github SRC=/tmp/co bash /tmp/co/tools/ci-local/ci.sh MOODLE_503_STABLE pgsql 8.3 install   # Moodle-Stand von GitHub statt lokalem Baum
```

Schritte und Optionen sind die aus `.github/workflows/moodle-plugin-ci-main.yml`:

- `install`;
- `phplint`;
- `phpcpd` und `phpmd` (informativ, wie in der CI);
- `codechecker --max-warnings 0 --exclude=PSR1.Classes.ClassDeclaration,moodle.Commenting.TodoComment`;
- `phpdoc --max-warnings 0`;
- `validate`, `savepoints`, `mustache`;
- `grunt --max-lint-warnings 0`;
- `phpunit --fail-on-warning --fail-on-skipped --fail-on-incomplete` (ein übersprungener Test ist ein Fehler);
- `adapters`: dieselbe PHPUnit-Prüfung für `slcmod_assign_testsuite` und `slcmod_quiz_testsuite`, ab 0.4.6 mit Moodles Haupt-`phpunit.xml` (in der von `mod_sideline` stehen diese Suiten nicht; bis 0.4.5 lief der Schritt deshalb ohne Test durch) und mit Fehler, wenn eine Suite keinen Test ausführt;
- `race`: installiert die Hauptseite (`admin/cli/install_database.php`) und startet `tools/race/run.php`, echte Parallelprozesse für KI-Kontingent, Widerruf und Invalidierung (Issues #3, #8) sowie, ab 0.4.3, Privacy-Löschung während und nach einer Erzeugung durch den KI-Kern (`slow_ai_manager`, nur der Netzaufruf des Anbieters ist ersetzt; #28) sowie, ab 0.4.6, derselbe Prompt eines anderen Plugins während einer fehlschlagenden Erzeugung (Ausnahme und Fehlantwort, #32);
- `behat --profile chrome --tags "@mod_sideline&&~@broken"`.

Dazu kommen zwei weitere Jobs des Workflows:

```bash
SRC=/tmp/co MPCI=/tmp/leer bash /tmp/co/tools/ci-local/js-checks.sh /home/claude/ci/<tag>/moodle   # Job "frontend" (Abschnitt 5)
git -C <klon> worktree add /tmp/prev-0.4.0 <commit von 0.4.0>                          # alte Releases aus der Historie
SRC=/tmp/co bash /tmp/co/tools/ci-local/upgrade.sh MOODLE_405_STABLE pgsql 8.3 /tmp/prev-0.4.0   # Job "upgrade"
SRC=/tmp/co bash /tmp/co/tools/ci-local/playwright.sh push                             # Workflow "playwright" wie bei einem Push auf main: 4.5 und 5.3
SRC=/tmp/co bash /tmp/co/tools/ci-local/nvda-dryrun.sh MOODLE_503_STABLE               # Tastenfolgen der NVDA-Suite, ohne NVDA (kein Nachweis)
```

`upgrade.sh` installiert Moodle mit einem älteren Release und legt mit dessen Code Daten an (`tools/ci/upgrade_seed.php`). Dann ersetzt es das Plugin durch die volle aktuelle Codebasis, führt das Upgrade aus, prüft das Schema (`check_database_schema.php`) und die Daten (`tools/ci/upgrade_verify.php`). Was angelegt und geprüft wird, hängt vom Ausgangsrelease ab: Daten wie vor 0.4.0 (damit die Upgrade-Schritte von 0.4.0 auf echten Daten laufen) oder Daten wie ab 0.4.0 (sie müssen unverändert bleiben). Jeder Ausgangsstand bekommt eine Gruppe mit teilenden Mitgliedern und einen KI-Aufruf so, wie das alte Release ihn registriert hat, neben dem Aufruf eines anderen Plugins; 0.4.1 zusätzlich einen Eintrag in seinem Anwendungscache `groupsnapshot`. Die Prüfung liest danach die Cache-Konfiguration (`muc/config.php`) und den Dateispeicher, bevor Code des Plugins läuft, erzeugt sofort eine Gruppenaussage ohne Debug-Meldung und prüft Zuordnung und gezieltes Leeren der KI-Einträge. Der GitHub-Job prüft vier Ausgangsstände in acht Zellen: den direkten Vorgänger (ab 0.4.3: 0.4.2 in dem Stand von GitHub, mit der veralteten `db/caches.php`), 0.4.1, 0.4.0 und 0.3.2, jeden auf 4.5 und 5.3 und auf PostgreSQL und MariaDB. Die Zellen ab 0.4.1 (`COPYOVER=1` in `upgrade.sh`) kopieren zuerst über das alte Verzeichnis und erwarten den Abbruch mit `db/caches.php` (#31). Am Ende läuft die operative Datenschutzprüfung (`operational_check`).

Alte Releases für `upgrade.sh` aus der Historie: `git archive <commit> | tar -x -C /home/claude/prev-<release>` (0.4.1 = `afabccc`, 0.4.0 = `af87491`; 0.3.2 und 0.4.2 aus dem ZIP; „previous“ wie auf GitHub: 0.4.2 plus `db/caches.php` von 0.4.1).

`playwright.sh` nutzt dieselben Skripte wie der Workflow: `browser_site.sh` (frischer Moodle-Klon, `install.php`, `seed.php`), `browser_run.sh` (`php -S 127.0.0.1:8000`, `npx playwright test`) und `browser_check.js` (Testzahl, nichts übersprungen). Ohne Wiederholung fehlgeschlagener Tests (`retries: 0`).

`nvda-dryrun.sh` spielt die Suite aus `tests/nvda` mit einem Ersatz für NVDA durch. Es braucht Node 24 (`NODE24`), Google Chrome, Xvfb und Mozilla Firefox (kein Snap, etwa aus `ppa:mozillateam/ppa`) unter `/snap/bin/firefox`, wo Playwright den Kanal `moz-firefox` sucht. NVDA selbst gibt es nur unter Windows, also im Workflow `a11y-nvda.yml`.

Ein Release-Gate oder einen Versionsgleichlauf gibt es nicht mehr (Issue #2). „CI complete“ fasst nur die funktionalen Jobs zusammen: Matrix, Frontend, Upgrade, Artefakt, Coverage, veraltete Dateien.

Ergebnis je Schritt steht in `/home/claude/ci/<tag>/ci-logs/rc.txt`, das Protokoll in `<schritt>.log`. Behat-Läufe warten aufeinander (gemeinsame Ports 8000 und 4444), alles andere kann parallel laufen.

### 4.3 Matrix

Wie in der CI:

| Moodle | PHP | DB |
|---|---|---|
| 4.5 | 8.2 | pgsql |
| 4.5 | 8.3 | mariadb |
| 5.0 | 8.2 | pgsql |
| 5.0 | 8.3 | mariadb |
| 5.1 | 8.3 | pgsql |
| 5.2 | 8.3 | mariadb |
| 5.3 | 8.3 | pgsql |
| 5.3 | 8.3 | mariadb |

PHP 8.1 und älter laufen in keiner Matrix mehr (Issue #1). Moodle 4.5 unterstützt 8.1 weiterhin; `version.php` bleibt unverändert.

Vor einer Auslieferung laufen mindestens 4.5/8.2/pgsql und 5.3/8.3/pgsql vollständig grün. Vor einem Release läuft die ganze Matrix. Was moodle-plugin-ci auf welcher Version anders prüft, steht in Abschnitt 9.

## 5. Frontend-Prüfungen

moodle-plugin-ci prüft mit `grunt` nur `amd/src`, CSS und Gherkin. Die React-Quellen (TypeScript), die Tests und die Playwright-Skripte prüft:

```bash
bash tools/ci-local/js-checks.sh /home/claude/ci/503-pgsql-8.3/moodle    # nach einem ci.sh-Lauf auf 5.3
```

| Prüfung | Werkzeug |
|---|---|
| ESLint mit Moodles Regeln für alle JS/TS-Dateien (`amd/src`, `js/esm/src`, `js/esm/tests`, `tests/js`, `tests/playwright`) | `npx eslint --max-warnings 0` |
| Moodles React-Lint | `grunt eslint:react --max-lint-warnings=0` (vorher `grunt esm`: erzeugt `tsconfig.aliases.json` und die Jest-Aliase) |
| TypeScript strikt, nur das Plugin | `tsc --noEmit` mit eingeschränktem `include` |
| Jest React-Panel (mit axe) | `npx jest public/mod/sideline/js/esm/tests` (dazu `jest-axe@11.0.0`, `--no-save`) |
| Jest AMD-Panel (mit axe) | `tests/js/jest.config.js` mit eigener Werkzeugkette, festgelegt durch `tools/ci-local/jest-amd/package-lock.json` und mit `npm ci` nach `$MPCI/jest-amd` installiert (Moodles Babel 7.17 ist zu alt für babel-jest 30); läuft außerhalb des Moodle-Baums, sonst findet Node Moodles `node_modules` zuerst. Ändert sich die Lockdatei, wird neu installiert. |
| ESM-Bundle und AMD-Bundle aktuell | `grunt esm` und `grunt amd` neu bauen, mit der Quelle vergleichen |

Nach einer Änderung an `js/esm/src` oder `amd/src` werden die Bundles im CI-Baum gebaut und zurückkopiert:

```bash
cd /home/claude/ci/503-pgsql-8.3/moodle && npx grunt esm --root=public/mod/sideline && npx grunt amd --root=public/mod/sideline
cp -r public/mod/sideline/js/esm/build /home/claude/work/moodle-mod_sideline/js/esm/
cp public/mod/sideline/amd/build/* /home/claude/work/moodle-mod_sideline/amd/build/
```

Das AMD-Bundle ist auf 4.5 und 5.3 byte-gleich, die CI kann es also auf jeder Version prüfen.

## 5a. Prüfungen ohne Moodle-Site (#38)

Die vier eigenständigen Prüfungen der Workflows, dazu die Paketdokumentation (#37) und die Negativfälle der Adapter (#34), auf einem Checkout mit Commit (für `git archive`):

```bash
python3 -m venv /opt/semgrep && /opt/semgrep/bin/pip install semgrep==1.180.0     # Version wie in tools/ci/static_rules.sh
mkdir -p /opt/codeql && cd /opt/codeql && curl -L -o b.tgz https://github.com/github/codeql-action/releases/download/codeql-bundle-v2.27.6/codeql-bundle-linux64.tar.gz && tar xzf b.tgz
SEMGREP=/opt/semgrep/bin/semgrep TOOLS=/opt/wl bash tools/ci-local/static_checks.sh <checkout> /home/claude/ci/static
```

| Prüfung | Skript | Version | FAIL bei |
|---|---|---|---|
| `npm audit` | `tools/ci/npm_audit.sh` | npm der Node-22-Umgebung | jedem Advisory (alle und Produktion), fehlendem Lockfile, leerem Scan, `package.json` im Paket |
| `Static rules` | `tools/ci/static_rules.sh`, `.semgrep/sideline.yml` | Semgrep 1.180.0 | jedem Befund, einer Regel, die im Selbsttest nicht anschlägt, gescannten ≠ erwarteten Dateien |
| `CodeQL` | `tools/ci-local/codeql.sh`, `tools/ci/codeql_check.py` | Bundle 2.27.6, `security-extended` | fehlendem oder defektem SARIF, nicht abgeschlossener Analyse, keiner Regel der Sprache, einer nicht analysierten eigenen Quelle, jedem Ergebnis |
| `Workflow lint` | `tools/ci/workflow_lint.sh` | actionlint 1.7.11, shellcheck 0.11.0 (Prüfsummen im Skript) | jedem Befund |

`workflow_lint.sh` lädt die beiden Werkzeuge nach `TOOLS` (Voreinstellung `/tmp/workflow-lint`) und prüft die Prüfsumme; liegen sie dort schon, wird nichts geladen. Ergebnis je Zeile in `static-rc.txt`.

## 6. Browser-Journeys und Lasttest

- Playwright: `tests/playwright/README.md` (`make playwright` gegen eine laufende Entwicklungs-Site, 5.3 und 4.5).
- k6: `tests/load/README.md`. Der Server läuft mit `PHP_CLI_SERVER_WORKERS=8`.

Hintergrundserver überleben das Ende eines Befehls nicht zuverlässig. Server, Seed und Test laufen deshalb im selben Befehl, am Ende wird der Server mit `pkill` beendet.

## 7. Coverage

```bash
cd /home/claude/moodle
php -d pcov.enabled=1 -d pcov.directory=$PWD/public/mod/sideline vendor/bin/phpunit \
  --testsuite mod_sideline_testsuite,slcmod_assign_testsuite,slcmod_quiz_testsuite --coverage-clover /tmp/clover.xml
php public/mod/sideline/tools/coverage_gate.php /tmp/clover.xml 80
```

Ab 5.1 muss `pcov.directory` auf `public/mod/sideline` zeigen, sonst misst pcov nichts. Gezählt wird nur Code, der in `CoversClass` oder `CoversFunction` steht (PHPUnit 11).

## 8. Auslieferung

Reihenfolge, ohne Ausnahme:

1. Version in `version.php` anheben: **Datum plus laufende Nummer** (`JJJJMMTTNN`, am selben Tag `…00`, `…01`, `…02`), immer höher als die zuletzt ausgelieferte, auch bei kleinen Änderungen. Jede Änderung unter `db/` (Tabellen, Caches, Aufgaben, Rechte, Ereignisse, Dienste) braucht eine höhere Nummer, sonst liest Moodle sie beim Update nicht ein (#29). Die Adapter nur, wenn sie sich ändern; es gibt keinen Versionsgleichlauf.
2. `CHANGES.md` (im Paket) ergänzen, bei Hinweisen für Betrieb und Upgrade auch `README.md`. Entfernte oder verschobene Dateien in `db/removed_files.txt` eintragen.
3. ZIP bauen: volle Codebase ohne `.git`, `node_modules`, `test-results`, `playwright-report`. Name `<Plugintyp>_<Pluginname>-<Versionsnummer>.zip`, also `mod_sideline-2026110900.zip` (ab 0.4.3; vorher `mod_sideline-<release>.zip`), Wurzelordner `sideline/`. Die Versionsnummer ist Datum plus laufende Nummer (`JJJJMMTTNN`).
4. ZIP in ein leeres Verzeichnis entpacken und daraus mit `checkout.sh` den GitHub-Checkout bauen (Abschnitt 4.2). Meldet `checkout.sh` eine ignorierte Datei, ist `.gitignore` zu korrigieren.
5. Auf diesem Checkout: die Matrix aus Abschnitt 4.3, `js-checks.sh` mit leerem `MPCI`, `upgrade.sh` mit den acht Zellen des Upgrade-Jobs, `playwright.sh` auf 4.5 und 5.3. Bei Änderungen an Namensprüfung, Import oder Gruppenpfad zusätzlich `tools/bench_names.php` (auch mit `--siteusers=1000000`, gibt den Ausführungsplan aus), `tools/bench_import.php`, `tools/bench_groups.php` (auch mit `--events=viewed,active,completed,passed,improved`) auf PostgreSQL und MariaDB (Workflow `bench.yml`); bei Änderungen an der Suche nach KI-Einträgen ohne Instanz `tools/bench_legacy_ai.php` (0, 10 000 und 1 000 000 Einträge, gibt den Plan aus). Nach dem Upgrade einer Website: `php mod/sideline/cli/privacy_check.php`.
6. Zusätzlich: die Stale-Files-Liste (kein Pfad aus `db/removed_files.txt` existiert).
7. Erst wenn alles grün ist, wird ausgeliefert.

## 9. Stolpersteine

- **Debug-Meldungen brechen die CI ab.** moodle-plugin-ci wertet jede `debugging()`-Ausgabe bei Installation und PHPUnit-Init als Fehler. Typisch: `CHAR NOT NULL` mit `DEFAULT=""` in `install.xml` oder `upgrade.php`. XMLDB „repariert“ das zwar, meldet es aber.
- **moodle-cs prüft je nach Moodle-Version anders.**
  - 4.5 (PHPUnit 9) kennt keine Coverage-Attribute und sucht `@covers` im Docblock **direkt** vor der Klasse.
  - Ab 5.0 reichen die Attribute.
  - Lösung für beide: erst die Attribute, dann der Docblock mit `@covers`, dann die Klasse.
- **Namensraum = Verzeichnis** auch für Tests: `namespace mod_sideline\local\ai` gehört nach `tests/local/ai/`.
- **`tools/` wird mitgeprüft.** moodle-plugin-ci beachtet weder `phpcs.xml`-Ausnahmen noch `.phpcsignore`.
- **Test-Fixtures** per `$CFG->dirroot` laden, mit `global $CFG;` auf Dateiebene. PHPUnit lädt Testdateien aus einer Funktion heraus.
- **Das Plugin nicht per `add-plugin` hinzufügen.** `install --plugin` übernimmt es schon; ein zweiter Klon bricht ab.
- **Testserver an `127.0.0.1` binden** (`localhost` kann `::1` sein) und im selben Schritt starten, der ihn braucht.
- **MariaDB-Gesundheitsprüfung** mit `healthcheck.sh`; das Image `mariadb:11.4` hat `mysqladmin` nicht mehr.
- **Laufende Skripte nicht bearbeiten.** bash liest ein Skript stückweise; wer `ci.sh` während eines Laufs ändert, bekommt Syntaxfehler mitten im Lauf. Änderungen in eine neue Datei schreiben und mit `mv` ersetzen.
- **Parallele moodle-plugin-ci-Läufe** teilen sich dessen `.env` (Pfad des zuletzt installierten Baums). `ci.sh` setzt `MOODLE_DIR` und `PLUGIN_DIR` deshalb selbst. Gesetzte Variablen haben Vorrang vor der Datei.
- **`pkill -f <muster>`** trifft auch die eigene Shell, wenn das Muster in ihrer Befehlszeile steht. Server besser über ihre PID beenden (`… & SPID=$!; …; kill $SPID`).
- **Platte voll** zeigt sich als „Avail 0“ bei wenig „Used“ und als seltsame Composer-Fehler („sha1 file … write error“). Alte CI-Bäume und `~/.cache/composer/vcs` löschen.
- **Races und Maschinenlast:** Feste Verzögerungen reichen unter Last nicht. Der erzeugende Prozess war noch nicht im Anbieteraufruf, als die Invalidierung kam (4.5/mariadb mit acht parallelen Zellen). Die Prozesse warten deshalb auf ein Signal aus dem Anbieteraufruf (`--signal`, `--waitfor`).
- **PostgreSQL nach Masseneinfügen:** Ohne Statistik plant PostgreSQL die Gruppenabfrage schlecht (rund 400 ms statt 20 ms bei 5000 Personen). Messwerkzeuge führen vorher `ANALYZE` aus.
- **Gruppen direkt in die Datenbank geschrieben:** Moodles Gruppencaches (`groupdata`, `user_group_groupings`) müssen invalidiert werden, sonst sieht der Code die Gruppen nicht. `cache_helper::purge_all()` allein reicht im selben Prozess nicht.
- **Moodle 5.x CLI:** `admin/cli/*.php` liegt im Wurzelverzeichnis, nicht unter `public/`.
- **k6 und Moodle-Sitzungen:** `noCookiesReset`, sonst ist jede zweite Anfrage abgemeldet.
- **Playwright-Login:** erst nach `networkidle` ausfüllen; Benutzertouren im Seed abschalten.
- **Playwright, mehrere Personen:** jede Person in einem eigenen Browserkontext (`browser.newContext()`). Werden Cookies unter einer Seite gelöscht, deren JavaScript noch läuft, leitet deren nächste AJAX-Antwort zum Login um und bricht die folgende Navigation ab (`net::ERR_ABORTED`, Gruppen-Journey 0.4.0). Journeys stellen ihren Ausgangszustand selbst her, Wiederholungen sind abgeschaltet.
- **`.gitignore` verankern:** `/ci/` statt `ci/`. Ein Muster ohne führenden Schrägstrich gilt in jedem Verzeichnis.
- **Ausführungsrechte:** Skripte immer mit `bash <skript>` aufrufen, im Workflow wie lokal.
- **`http_build_query()` in Moodle-Code:** Moodle 4.5 bis 5.1 setzen `arg_separator.output` auf `&amp;`. Ein so gebauter POST-Body kommt als `amp;feld` an. Das Trennzeichen immer angeben: `http_build_query($daten, '', '&')`.
- **`admin/cli` liegt im Moodle-Wurzelverzeichnis,** auch ab 5.1, wenn das Web-Root `public/` ist. Workflows rufen `moodle/admin/cli/install.php` auf, nicht `$web/admin/cli/...`.
- **Testdatenbank für `install.php`:** Lokal mit `CREATE DATABASE` anlegen; auf GitHub legt sie der PostgreSQL-Dienst an.
- `core_ai\manager::user_policy_accepted()` **schreibt**; zum Lesen `get_user_policy_status()`.
- **Personenbezogenes nie in den Moodle-Cache (MUC).** Der Dateispeicher löscht abgelaufene Einträge erst beim nächsten Lesen; Schlüssel mit Datum werden nie wieder gelesen und bleiben liegen. Zudem lässt sich ein gezieltes Löschen über alle Knoten und Speicherarten nicht nachweisen. Für Daten von Personen eine Tabelle mit Privacy-API (Beispiel `sideline_daycount`).
- **Privacy-API von `core_ai` nie für den Nutzerkontext aufrufen,** um eigene KI-Einträge zu löschen: Sie leert die Einträge aller Plugins dort und löscht die Zustimmung zur KI-Richtlinie. Eigene Einträge über `ai_records` (#28).
- **Behat ohne JavaScript zeigt kein Panel.** Kommentare lädt das Panel per AJAX; Szenarien, die Text des Coachs prüfen, brauchen `@javascript`. Ein Feature, das nach der Installation hinzukommt, kennt Behat erst nach `php public/admin/tool/behat/cli/util.php --enable`.

## 10. Verifikationsstand

Stand 31.12.2026, Version 0.4.8 (`2026123101`): siehe `docs/ISSUE_NACHWEISE_0.4.8.md` (Qualitätsmatrix mit Werkzeugversion, Stand, Umfang, Exit-Code, Laufzeit und Protokoll je Prüfung) und `docs/ISSUE_NACHWEISE_0.4.3.md`. Alle Läufe dort liefen auf dem GitHub-Checkout (`checkout.sh`) des entpackten Auslieferungs-ZIP.

Nicht lokal nachgebildet: der Selenium-Container (stattdessen ChromeDriver mit demselben Chromium, Profil `chrome`) und die GitHub-Dienste für PostgreSQL und MariaDB (stattdessen lokale Server derselben Hauptversionen).
