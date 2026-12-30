# Nachweise 0.4.6: Re-Audit von 0.4.5 (#32, #33)

Stand: 11.11.2026. Version `2026111101`, Release `0.4.6`, Auslieferung `mod_sideline-2026111101.zip`. Kein Upgrade-Schritt.

Grundlage: Re-Audit von 0.4.5 (`main` 0b61843) vom 11.11.2026, Nacharbeitsauftrag P1-1 (#32) und P2-2 (#33). Offen bleiben dort Entscheidungen und manuelle Durchführungen, die kein Code erledigt: #6 (E-6), #12 (R1 bis R9), #14 (`privacy_check` auf dem Zielsystem, D1 bis D5), #25 (NVDA/VoiceOver), #28 (E-28, jetzt mit dem Ausschluss der Fehlzuordnung nach Abschnitt 1).

## 1. #32: Zuordnung nach einem fehlgeschlagenen KI-Aufruf

**Befund (bestätigt):** `core_text_generator::generate()` rief `ai_records::attribute()` im `finally` auch ohne Antwort auf, mit Antwort-ID `null`. Dann verglich `attribute()` nur den Prompt. Warf der Anbieter eine Ausnahme, hatte der Kern für den Coach nichts gespeichert (`core_ai\manager::process_action()` speichert erst nach `call_action_provider()`). Hatte ein anderes Plugin im selben Moment denselben Prompt für dieselbe Person im selben Kontext gesendet, war dessen Eintrag der einzige Treffer. Er wurde dem Coach zugeordnet, und ein Widerruf hätte ihn geleert.

**Korrektur:**

- `core_text_generator::generate()` ordnet nur nach einer **erfolgreichen** Antwort zu. Der Kern speichert den Eintrag eines Anbieters, bevor er dessen Antwort zurückgibt. Nach einer erfolgreichen Antwort ist der eigene Eintrag also sicher unter den Kandidaten.
- `ai_records::attribute()` verlangt die Antwort-ID als Zeichenkette (leer, wenn der Anbieter keine liefert) und betrachtet nur erfolgreiche Registereinträge (`success = 1`) mit genau diesem Prompt und genau dieser Antwort-ID. Passt mehr als einer, wird keiner zugeordnet. Ein fremder gleicher Eintrag macht die Zuordnung also mehrdeutig, statt übernommen zu werden.
- Nach einer Ausnahme, einer fehlgeschlagenen Antwort oder ohne Anbieter wird nichts zugeordnet (fail-closed).

**Abgrenzung:** Die Einträge fehlgeschlagener eigener Aufrufe (Prompt mit Tokens, keine Antwort) bleiben wie fremde im Kern. Ein Widerruf erreicht sie nicht, die Datenschutzanfrage der Person über die Privacy-API des Kerns schon (`DATENSCHUTZ.md`, Abschnitt 3).

**Nachweise:**

| Nachweis | Aufbau | Erwartung |
|---|---|---|
| `ai_records_test::test_an_exception_of_the_own_call_never_takes_the_single_entry_of_another_plugin` | Während der Anbieter für den Coach antwortet, sendet ein anderes Plugin genau dessen Prompt (echter `core_ai\manager`, echter OpenAI-Anbieter, nur HTTP gemockt); danach wirft der Anbieter für den Coach eine Ausnahme. Genau ein Eintrag mit dem Prompt, der fremde, erfolgreich. | `sideline_aicall` vor dem Widerruf leer; Widerruf; danach weiter leer; fremder Eintrag mit Prompt und Antwort unverändert |
| `::test_a_failed_answer_to_the_own_call_never_takes_an_entry_of_another_plugin` | Wie oben, der Anbieter antwortet dem Coach mit HTTP 500: Der Kern speichert den fehlgeschlagenen Eintrag des Coachs. | ebenso |
| `::test_an_ambiguous_entry_is_never_recorded` | Zwei erfolgreiche Einträge ohne Antwort-ID, einer fehlgeschlagen, zwei mit IDs | ohne passende ID nichts; ohne ID mehrdeutig, nichts; der fehlgeschlagene nie; mit ID genau einer, nie zweimal |
| Gegenprobe mit dem Code von 0.4.5 | `ai_records.php` und `core_text_generator.php` aus 0b61843, Tests von 0.4.6 | Der Ausnahme-Test schlägt fehl („Before the withdrawal: nothing recorded for the coach“: 1 statt 0), die übrigen bleiben grün. Der Test erfasst also genau den Befund. |
| Wettlauf 5b in `tools/race/run.php` | Echte Prozesse: Erzeugung über `slow_ai_manager` mit `fail=exception` beziehungsweise `fail=error`, das andere Plugin sendet den Prompt, sobald der Aufruf läuft | genau ein erfolgreicher Eintrag (der fremde), kein Herkunftssatz vor und nach dem Widerruf, fremder Eintrag unverändert |

Der Wettlauf 5b prüft auch, dass der Kern beim Fehlerfall „error“ den fehlgeschlagenen Eintrag des Coachs tatsächlich gespeichert hat (zwei Einträge). Diese Prüfung fand in der Abnahme einen Fehler im Werkzeug: `slow_ai_manager` baute die fehlgeschlagene Antwort zuerst mit dem Argument `error`, das Moodle 4.5 nicht kennt, danach ohne `error`, das Moodle 5.x verlangt („Error code and name must exist in an error response“). In beiden Fällen wurde daraus eine Ausnahme statt einer Fehlantwort, und der Fall „error“ lief als zweiter Ausnahmefall. Das Werkzeug gibt `error` jetzt nur an, wenn der Konstruktor es hat; danach grün auf 4.5 und 5.3 mit beiden Datenbanken.

PHPUnit und die Wettläufe laufen in allen acht Zellen der Matrix, also auf 4.5 und 5.3 mit PostgreSQL und MariaDB (Abschnitt 4).

**#28 neu bewertet:** Der schreibende Zugriff auf `ai_action_generate_text` trifft jetzt nur Einträge, deren Herkunft durch eine erfolgreiche Antwort mit eindeutigem Prompt und eindeutiger Antwort-ID belegt ist. Die Fehlzuordnung aus #32 ist ausgeschlossen. Die Entscheidung E-28 (Zugriff hinnehmen, verzichten oder Kern-Patch) bleibt offen (`ENTSCHEIDUNGEN.md`).

## 2. #33: Einträge ohne Instanz aus Releases vor 0.4.3

**Befund (bestätigt):** `ai_records::unattributed()` las bei jeder `privacy_check`-Ausführung alle KI-Einträge in Nutzerkontexten vor dem Upgrade auf 0.4.3, mit Prompt, nach PHP (ein Recordset ohne Grenze) und erkannte die Herkunft an zwei Merkmalen. `--empty-unattributed` leerte alle Treffer ohne Sichtung, also auch Prompts anderer Plugins mit diesen Merkmalen.

**Korrektur:** neue Klasse `classes/local/ai/legacy_ai_entries.php`.

- **Herkunft:** Erkannt wird nur die vollständige feste Form der Prompts des Plugins (`kind()`, unverändert seit 0.2.0). Dazu gehören der ganze Regelblock am Anfang, `PERSONA`, `LANGUAGE`, `FACTS` in dieser Reihenfolge, Fakten als JSON mit dem Personentoken `[anonuser1]` und die ganze Ausgabeanweisung am Ende. Für die Übersetzung gilt dasselbe mit ihren Regeln, `TEXTS` und ihrer Ausgabeanweisung. Weitere Bedingungen: Nutzerkontext genau der Person des Aufrufs, Zeit vor `aiattributionsince`, kein Herkunftssatz. Dieselbe Form gilt jetzt für die Zuordnung der Einträge vor 0.4.1 im Upgrade (`ai_records::is_plugin_prompt()`).
- **Datenminimierung:** Die Datenbank wählt die Kandidaten, auch Anfang und Ende des festen Texts (`LIKE`, groß/klein unterschieden). Die Zählung der operativen Prüfung liest keinen Prompt nach PHP. Nur Liste und Leeren lesen die Prompts dieser Kandidaten, um die vollständige Form zu prüfen. Ausgegeben wird nie ein Inhalt.
- **Grenzen:** Gelesen wird in Fenstern von 10 000 Register-IDs über den Primärschlüssel, vom kleinsten bis zum größten. Auch die Herkunftssätze im `NOT EXISTS` sind auf das Fenster begrenzt, weil MariaDB die Unterabfrage je Abfrage materialisiert. Der Lauf endet nach einem Fenster, das nur Einträge mehr als eine Stunde nach dem Upgrade enthält. Die Zählung hat ein Zeitbudget (`--budget`, Voreinstellung 60 s); reicht es nicht, meldet die Prüfung WARN „at least N … at register id X of Y“.
- **Fehlerfall:** Ein Datenbankfehler ergibt WARN „could not be counted“, nicht OK und keinen Abbruch der übrigen Prüfungen.
- **Verfahren:** `--list-unattributed [--limit=n]` listet Register-ID, Nutzer-ID, Zeit, Art und Länge sowie einen Bestätigungscode der Menge. `--empty-unattributed --confirm=<code> [--limit=n]` leert genau diese Menge. Ohne Code bricht der Aufruf ab; hat sich die Menge geändert, wird nichts geleert. Weitere Mengen: erneut listen.
- **Abgrenzung (bleibt offen, dokumentiert):** Ein fremder Prompt mit genau dem festen Text des Plugins (etwa eine Kopie des Plugins) ist nicht unterscheidbar; deshalb wird nichts automatisch geleert, die Entscheidung D3d bleibt bei der Administration. Nicht bestätigte Einträge gelten nicht als bereinigt, die Prüfung meldet sie weiter als WARN. Einträge, deren Prompt nicht die vollständige Form hat, findet das Verfahren nicht; sie sind über die Datenschutzanfrage der Person erreichbar (`DATENSCHUTZ.md`, Abschnitt 5).

**Tests** (`tests/local/ai/legacy_ai_entries_test.php`, 7 Tests; `ai_records_test`; `tools/ci/upgrade_verify.php`):

| Fall | Erwartung |
|---|---|
| Prompts, die das Plugin heute baut (Generierung, Übersetzung), und die Sprachzeile von 0.2.0 | erkannt |
| Nur die Merkmale der alten Heuristik („respond with JSON only“, „FACTS:“/„TEXTS:“), angehängter Text, geänderte Regel, fehlendes Personentoken, kein JSON, fremder Abschnitt, mehrzeilige Sprache | nicht erkannt |
| Fremdes Plugin mit den Merkmalen im Nutzerkontext vor dem Upgrade (Negativtest des Issues) | nie gezählt, gelistet oder geleert |
| Form des Plugins im Nutzerkontext einer anderen Person, im Kurskontext, nach dem Upgrade, mit Herkunftssatz | ebenso |
| Falscher Code; Code einer Menge, aus der inzwischen ein Eintrag geleert wurde | nichts geleert |
| Fünf Einträge, Grenze 2 | drei Läufe aus Liste und Bestätigung, dann leer; wiederholtes Leeren ändert nichts |
| Website ohne `aiattributionsince` (installiert ab 0.4.3) | keine Abfrage, nichts gefunden |
| Historie über vier Fenster; Budget 0 | vier Fenster; mit Budget 0 ein Fenster, unvollständig, WARN „at least 1“ |
| Ein Fenster nur mit Einträgen nach dem Upgrade | der Lauf endet dort |
| Datenbankfehler | WARN „could not be counted“ |
| Upgrade vor 0.4.1: Einträge mit den Merkmalen im Kontext der Aktivität | nicht zugeordnet |
| Upgrade von 0.4.1 mit echten Altdaten (Seed in vollständiger Form, dazu zwei fremde Einträge mit den Merkmalen) | nur der eigene gelistet; falscher Code leert nichts; bestätigt geleert; fremde unverändert; zweiter Lauf findet nichts |

## 3. Messung (#33)

`tools/bench_legacy_ai.php`, neu auch in `bench.yml`. Historie je 100 Einträge über 500 Personen: 1 gesuchter Eintrag, 1 zugeordneter, 2 fremde mit den Merkmalen, 1 in fremdem Nutzerkontext, 1 im Kurskontext, 94 andere Prompts (300 bis 900 Zeichen; die Prompts des Plugins rund 2 KB). Alle vor dem Upgrade: Das ist der ungünstigste Fall, jedes Fenster muss gelesen werden. Gemessen werden die Zählung der operativen Prüfung, die Liste der ersten 1000 und das Leeren der bestätigten Menge. Spitzenspeicher ist der Zuwachs über dem Stand vorher. Lokal im Container, Moodle 5.3, PHP 8.3.

| Datenbank | Einträge | gefunden | Zählung: Zeit / Fenster / Abfragen / Spitzenspeicher | Liste (1000): Zeit / Abfragen / Spitzenspeicher | Leeren (1000) |
|---|---|---|---|---|---|
| PostgreSQL 17 | 0 | 0 | 4 ms / 0 / 3 / – | 0 ms / 1 / 1 KiB | – |
| | 10 000 | 100 | 15 ms / 1 / 3 / 9 KiB | 19 ms / 5 / 77 KiB | 20 ms |
| | 1 000 000 | 9 900 | 2,7 s / 100 / 201 / 9 KiB | 0,3 s / 45 / 491 KiB | 0,3 s |
| MariaDB 11.4 | 0 | 0 | 4 ms / 0 / 3 / – | 0 ms / 1 / 17 KiB | – |
| | 10 000 | 100 | 17 ms / 1 / 3 / 24 KiB | 18 ms / 3 / 350 KiB | 20 ms |
| | 1 000 000 | 9 900 | 5,9 s / 100 / 201 / 24 KiB | 0,7 s / 23 / 764 KiB | 0,9 s |

„Gefunden“ ist bei 1 000 000 die Zahl nach dem Leeren der ersten 100 bei 10 000: 9 900, wie erwartet. In allen Fällen listete die Liste nur gesuchte Einträge, und das Leeren entfernte genau die bestätigten Prompts; kein fremder Eintrag wurde geändert. Der Spitzenspeicher der Zählung hängt nicht von der Größe der Historie ab (bei 0 Einträgen enthält er das Laden der Klassen).

Plan eines vollen Fensters bei 1 000 000 Einträgen:

```
PostgreSQL 17
Aggregate rows=1 time=41.85ms
  Nested Loop rows=100
    Merge Join rows=5000
      Index Scan on mdl_ai_action_register using mdl_aiactiregi_id_pk rows=5100   (10 000 IDs des Fensters)
        Index Scan on mdl_context using mdl_cont_id_pk rows=1                    (Kontext je Eintrag)
      Index Only Scan on mdl_sideline_aicall using mdl_sideaica_act_uix rows=100
    Memoize
      Index Scan on mdl_ai_action_generate_text using mdl_aiactigenetext_id_pk

MariaDB 11.4
table r   access=range  key=PRIMARY              r_rows=10000
table t   access=eq_ref key=PRIMARY              r_rows=1
table a   access=range  key=mdl_sideaica_act_uix r_rows=100
table ctx access=eq_ref key=PRIMARY              r_rows=1
```

**Zwei Befunde der Messung, beide behoben, bevor die Zahlen oben entstanden:**

- Mit einem Join auf `context` begann MariaDB bei 1 000 000 Einträgen bei allen Nutzerkontexten (21 552 Zeilen) und las das Register über den Index der Nutzer-ID: 0,3 s je Fenster, 30,8 s insgesamt. Der Kontext wird jetzt über eine skalare Unterabfrage je Eintrag gelesen. Damit gibt es keinen Join, mit dem der Planer anders anfangen könnte; beide Datenbanken lesen das Fenster über den Primärschlüssel (MariaDB 5,9 s statt 30,8 s).
- MariaDB materialisiert das `NOT EXISTS` auf `sideline_aicall` einmal je Abfrage und las dabei alle Herkunftssätze (`access=index`). Die Unterabfrage ist jetzt auf das Fenster begrenzt (`access=range`, 100 Zeilen).

Auf GitHub ist die Messung mit dem nächsten Lauf von `bench.yml` (neuer Schritt „AI entries without an instance in a history of a million entries“) zu bestätigen.

Die Fehlerfälle zeigen sich ohne Messung: Zählung mit Budget, WARN bei unvollständiger Zählung und bei Datenbankfehlern (Abschnitt 2, Tests).

## 4. Abnahme auf dem Checkout des ZIP

Läufe vom 11./12.11.2026 im Container, mit moodle-plugin-ci 4.5.11, auf dem Checkout des entpackten ZIP `mod_sideline-2026111101.zip` (inhaltsgleich mit `tools/ci-local/checkout.sh`: 279 Dateien, keine ignoriert).

| Prüfung | Ergebnis |
|---|---|
| CI-Matrix (8 Zellen: 4.5/8.2/pgsql, 4.5/8.3/mariadb, 5.0/8.2/pgsql, 5.0/8.3/mariadb, 5.1/8.3/pgsql, 5.2/8.3/mariadb, 5.3/8.3/pgsql, 5.3/8.3/mariadb) | **8/8**, je 14 Schritte grün, darunter phpcpd, Codechecker und phpdoc mit `--max-warnings 0` |
| PHPUnit | **508/508**, 29 975 Assertions, in jeder Zelle (0.4.5: 500) |
| PHPUnit der Adapter (jetzt mit Moodles Haupt-`phpunit.xml`, Abschnitt 5) | `slcmod_assign` 2 Tests, `slcmod_quiz` 1 Test, in jeder Zelle |
| Behat | **35/35 Szenarien, 538/538 Schritte** in jeder Zelle |
| Wettläufe | **11/11** in jeder Zelle (0.4.5: 9; neu 5b mit Ausnahme und Fehlantwort) |
| Upgrade (`upgrade.sh`, acht Zellen wie der Job) | **8/8:** „previous“ ist jetzt 0.4.5 (`0b61843`), auf 4.5/pgsql und 5.3/mariadb je 35/35; 0.4.1 mit Darüberkopieren auf 4.5/mariadb und 5.3/pgsql je 39/39 (Abbruch mit `db/caches.php`, danach Upgrade; Einträge ohne Instanz: nur der von 0.4.1 gelistet, falscher Code leert nichts, bestätigt geleert, fremde mit den Merkmalen unverändert, `privacy_check` danach „none“); 0.4.0 je 35/35; 0.3.2 je 37/37 |
| Coverage, Methode von GitHub (nur `mod_sideline_testsuite`) | **87,87 %** (4166/4741), Untergrenze 80 % |
| Coverage mit den Suiten der Adapter | 90,38 % (4285/4741) |
| Frontend | ESLint 0, `tsc` 0, Jest React 24/24, AMD 20/20, Bundles aktuell |
| Release-Artefakt (`git archive` wie der Job), veraltete Dateien | 273 Einträge, keine Entwicklerwerkzeuge, Pflichtdateien vorhanden (auch `classes/local/ai/legacy_ai_entries.php`); kein Pfad aus `db/removed_files.txt` vorhanden |
| Messung #33 | Abschnitt 3 |

**Reihenfolge der Läufe:** Die Zellen 4.5 und 5.3 liefen vollständig auf einem Stand, auf dem danach noch drei Dinge geändert wurden. Das waren der Schritt der Adapter (Abschnitt 5), die fehlgeschlagene Antwort in `tools/race/slow_ai_manager.php` (Abschnitt 1) und `tools/ci-local/ci.sh`. Der Code des Plugins blieb unverändert. Auf dem endgültigen Stand liefen in diesen vier Zellen Installation, Adapter und Wettläufe erneut, alle grün. Die Zellen 5.0, 5.1 und 5.2, Coverage, Frontend und Upgrades liefen vollständig auf dem endgültigen Stand. Das ausgelieferte ZIP unterscheidet sich vom geprüften Checkout nur in Dokumentation unter `docs/`.

Nicht wiederholt, weil Oberfläche und Gruppenpfad unverändert sind: Playwright und k6. Die Läufe auf GitHub zu 0.4.5 (Playwright 43005401789, k6 43005425545) gelten weiter.

## 5. Befund unterwegs: Der CI-Schritt der Adapter führte keinen Test aus

Bei der Abnahme fiel im Protokoll des Schritts „adapters“ zweimal „No tests executed!“ auf. Der Schritt auf GitHub („PHPUnit tests of the adapters (slcmod_assign, slcmod_quiz)“) rief `moodle-plugin-ci phpunit --testsuite slcmod_assign_testsuite` auf. `moodle-plugin-ci` verwendet die `phpunit.xml` von `mod_sideline`, und dort steht nur `mod_sideline_testsuite`. Die Suiten der Adapter sind eigene Komponenten und stehen nur in Moodles Haupt-`phpunit.xml`. PHPUnit fand also keinen Test und endete mit Exit 0. Das betraf GitHub und den lokalen Nachbau gleichermaßen, seit der Schritt besteht. Die Angabe „slcmod_assign/slcmod_quiz-Suites auf getesteter Matrix erfolgreich“ war damit nicht belegt. Ausgeführt wurden die drei Tests der Adapter nur in der lokalen Coverage-Messung (siehe Abschnitt 6).

**Korrektur:** Der Schritt ruft PHPUnit im Moodle-Verzeichnis mit der Haupt-Konfiguration auf (`php vendor/bin/phpunit --testsuite …`, dieselben `--fail-on-…`-Optionen). Er schlägt fehl, wenn eine Suite nicht mit „OK (n tests …)“ und n ≥ 1 endet. Das ist kein neuer Job und keine neue Abhängigkeit von `ci-complete`, sondern der bestehende Schritt mit echter Wirkung. Lokal gilt dasselbe in `tools/ci-local/ci.sh`.

## 6. Coverage lokal und auf GitHub

Die Coverage auf GitHub für 0.4.5 betrug 87,93 % (4094/4656), lokal 90,18 % (4199/4656). Beide Werte zählen dieselben 4656 Zeilen. Der Unterschied liegt an der Methode: Der Coverage-Job auf GitHub führt nur die Testsuite `mod_sideline_testsuite` aus (`moodle-plugin-ci phpunit --coverage-pcov`). Die Testsuiten der Adapter `slcmod_assign` und `slcmod_quiz` laufen dort im Matrix-Job ohne Coverage. Lokal liefen sie mit (über Moodles Haupt-`phpunit.xml`), und 105 Zeilen des Plugins werden nur durch sie ausgeführt. Maßgeblich für die Untergrenze von 80 % ist der Wert auf GitHub. Ab 0.4.6 wird lokal deshalb nach beiden Methoden gemessen (Abschnitt 4): 87,87 % nach der Methode von GitHub, 90,38 % mit den Adaptern; 119 Zeilen werden nur von den Tests der Adapter ausgeführt.
