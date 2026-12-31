# Entscheidungsvorlagen: was der Code nicht entscheiden kann

Stand 0.4.7 (31.12.2026). Bezug: Issues #6, #12, #14, #25, #28, #35.

Diese Vorlagen sammeln die offenen Entscheidungen so, dass sie ohne Lektüre des Codes getroffen werden können: die Frage, die Optionen mit ihren Folgen, die technische Grundlage und die Empfehlung der Entwicklung. Sie sind **keine Freigabe im Code und keine Bedingung der CI**. Das Plugin läuft mit den Voreinstellungen, unabhängig davon, ob und wie entschieden wurde. Das Ergebnis wird im jeweiligen Issue festgehalten; das Feld „Entscheidung“ hier ist nur eine Hilfe zum Ausfüllen.

## E-6: Ereignismatrix des Gruppenmodus (#6, DoD 1)

**Frage:** Welche Ereignisse anderer Gruppenmitglieder darf der Coach erzählen, in welcher Form und über welchen Zeitraum?

**Grundlage:** `GRUPPENAGGREGATE.md`, Abschnitt 1 (Matrix mit Datenquellen), Tests `group_events_test`, Behat `group_events.feature`.

| Option | Inhalt | Folge |
|---|---|---|
| A (Empfehlung) | Matrix wie umgesetzt: geöffnet, darin gearbeitet, abgeschlossen, bestanden, Ergebnis verbessert (nur anonym); nie Fehlversuche, Noten, Verschlechterungen, Freischaltungen; Zeitfenster 1 bis 28 Tage, Standard 7; Voreinstellung nur „abgeschlossen“ | Lehrende wählen je Instanz; jede neue Art und jedes längere Fenster verlangen neue Entscheidungen der Lernenden |
| B | wie A, aber ohne „Ergebnis verbessert“ | kein Leistungsbezug in Gruppenaussagen; die Einstellung wird entfernt oder auf der Website gesperrt (kleine Codeänderung) |
| C | wie A, aber „Ergebnis verbessert“ erst ab Band „mehrere“ (≥ 6) | geringeres Ableitungsrisiko (R8), seltener eine Aussage (kleine Codeänderung) |
| D | nur die drei Arten von 0.4.2 (geöffnet, abgeschlossen, bestanden) | AK 2 von #6 bewusst nicht umgesetzt; Code bleibt, Arten werden ausgeblendet |

Zuständig: Produktverantwortung; bei „Ergebnis verbessert“ und „darin gearbeitet“ zusammen mit der oder dem DSB (Leistungs- und Nutzungsbezug).

**Übergang von unbekannter zu verfügbarer Datenlage (gesondert zu entscheiden):** Die Entscheidung der Lernenden gilt für die eingestellten Ereignisarten. Fehlt die Datenquelle einer Art (Standardprotokoll aus, kein Bewertungsverlauf), erzählt der Coach für diese Art nichts. Schaltet die Administration die Quelle später ein, wird die bisher stumme, aber eingestellte Art ohne neue Entscheidung erzählt; die Art selbst ist nicht neu.

| Option | Folge |
|---|---|
| Ü1 (Empfehlung) | so lassen: Die Lernenden haben der Art zugestimmt, nicht ihrer Datenquelle; kein Eingriff in den Code |
| Ü2 | als Erweiterung behandeln: die Menge der verfügbaren Arten je Instanz speichern und ihren Wechsel wie eine neue Art behandeln (erneute Entscheidung der Teilenden; kleine Codeänderung mit Regressionstest) |

Entscheidung Übergang: ☐ Ü1 ☐ Ü2 Datum: ______ Name/Rolle: ______

Entscheidung Matrix: ☐ A ☐ B ☐ C ☐ D ☐ andere: ______ Datum: ______ Name/Rolle: ______

Eine neue Ereignisart wird nicht vorweggenommen: Jede Art außerhalb der Matrix braucht eine eigene Entscheidung nach dieser Vorlage. Die Entscheidung bildet zusammen mit E-12 die Freigabe D4 (`DATENSCHUTZ.md`, Abschnitt 6).

## E-12: Restrisiken der Gruppenaggregate (#12, DoD 2)

**Frage:** Werden die Restrisiken R1 bis R9 hingenommen, oder soll eine der weiteren Maßnahmen umgesetzt werden?

**Grundlage:** `GRUPPENAGGREGATE.md`, Abschnitt 3 mit Restrisikoregister; Tests `group_privacy_test`, `group_events_test`, `day_count_test`.

Je Restrisiko ist zu entscheiden: hinnehmen (mit Begründung) oder die genannte Gegenmaßnahme umsetzen. Die Gegenmaßnahmen sind konkret und klein; mit ihnen ändert sich das Verhalten, dann werden die betroffenen Regressionstests erweitert. Ohne Entscheidung bleibt das umgesetzte Verhalten (Spalte „heute“).

| Nr. | Restrisiko (Kurzform) | heute | Empfehlung der Entwicklung | Gegenmaßnahme, falls nicht hingenommen (Aufwand, Folge) | Zuständig | Entscheidung |
|---|---|---|---|---|---|---|
| R1 | k = 3 mit Vorwissen über zwei | Mindestgröße 3 | hinnehmen: nur positive Ereignisse, nie Fehlversuche | Mindestgröße 5 als Voreinstellung (Einstellung, klein; seltener eine Aussage) | DSB | ☐ hinnehmen ☐ Gegenmaßnahme |
| R2 | Bandwechsel an der Grenze verrät eine hinzugekommene Person | Bänder, Tageswert | hinnehmen | Bandwechsel zufällig verzögern (verfälscht Aussagen; nicht empfohlen) | DSB | ☐ hinnehmen ☐ Gegenmaßnahme |
| R3 | Tageswechsel zeigt die Vortagsänderung | stabiler Tageswert | hinnehmen | Glättung über drei Tage (klein; Aussagen reagieren später) | DSB | ☐ hinnehmen ☐ Gegenmaßnahme |
| R4 | kleine Restmenge der Gruppe ohne das Ereignis | keine Aussage über die ganze Gruppe | hinnehmen | Mindestabstand zur Gruppengröße 2 statt 1 (klein) | DSB | ☐ hinnehmen ☐ Gegenmaßnahme |
| R5 | kleine Schnittmengen überlappender Gruppen | je Gruppe eigene Prüfung | hinnehmen | Aussagen nur über Gruppen ohne Überlappung (mittel; weniger Aussagen in Kursen mit Gruppierungen) | DSB | ☐ hinnehmen ☐ Gegenmaßnahme |
| R6 | kurzes Fenster (1 Tag) verortet ein Ereignis zeitlich | Fenster 1 bis 28 Tage, Standard 7 | hinnehmen | Mindestfenster 3 Tage (Einstellung, klein) | Produktverantwortung, DSB | ☐ hinnehmen ☐ Gegenmaßnahme |
| R7 | Nutzung seltener Aktivitäten verrät Aktivität | nur mit Opt-in, nur eingestellte Arten | hinnehmen | „darin gearbeitet“ nur für ausgewählte Aktivitätsarten (mittel) | Produktverantwortung, DSB | ☐ hinnehmen ☐ Gegenmaßnahme |
| R8 | „Ergebnis verbessert“ impliziert ein früheres schwächeres Ergebnis | nur anonym | vertretbar | Option C in E-6: erst ab Band „mehrere“ (≥ 6) (klein) | DSB | ☐ hinnehmen ☐ Gegenmaßnahme |
| R9 | Lehrperson schneidet Gruppen zu und schleust eine Person ein | Freigabekreis beim Opt-in, Protokoll | hinnehmen: Rolle vertrauenswürdig, Gruppenänderungen protokolliert | Freigabe nur für Gruppen, die beim Opt-in bestanden (mittel; neue Gruppen brauchen neue Entscheidung) | DSB | ☐ hinnehmen ☐ Gegenmaßnahme |

Zusammen mit E-6 die Freigabe D4. Entscheidung insgesamt: Datum: ______ Name/Rolle: ______

## E-14: Datenschutzrechtliche Grundlagen, Fristen und DSFA (#14, DoD 2 und 3)

**Grundlage:** `DATENSCHUTZ.md` (Datenregister, Abschnitt 5 Aufbewahrung, Abschnitt 7 Prozess), `cli/privacy_check.php`.

| Nr. | Frage | Optionen | Empfehlung der Entwicklung | Entscheidung |
|---|---|---|---|---|
| D1 | Rechtsgrundlage der Analyse | Einwilligung über das Gate (`consentrequired`) / Aufgabe der Einrichtung | Einwilligung, solange KI oder Gruppenmodus genutzt werden | |
| D2 | DSFA | erforderlich / nicht erforderlich (mit Begründung) | erforderlich, sobald KI-Anbieter außerhalb der Einrichtung oder Gruppenmodus genutzt werden | |
| D3a | Frist für Prompts und Antworten im KI-Kern (`airetentiondays`, ab 0.4.3) | 0 (unbegrenzt) / Tage | 90 Tage (Voreinstellung); kürzer, wenn kein Support-Bedarf. Die Frist leert Einträge in `ai_action_generate_text` wie ein Widerruf, hängt also an E-28: Fällt E-28 auf B, ist sie auf 0 zu setzen | |
| D3b | Frist Zustimmungsprotokoll (`consentlogretentiondays`) | 0 / Tage | Nachweispflicht der Einwilligung: so lange die Verarbeitung läuft plus Verjährung | |
| D3c | Frist Interviewantworten (`answerretentiondays`) | 0 / Tage | 365 (Voreinstellung) | |
| D3d | Altbestand im KI-Kern: Einträge ohne Instanz aus Releases vor 0.4.3 im Nutzerkontext und, ab 0.4.7 (#35), Einträge im Kontext der Aktivität, deren Herkunft das Upgrade von einem Release vor 0.4.1 nur aus der Form des Prompts erschlossen hat (`cli/privacy_check.php --list-unattributed`, dann `--empty-unattributed` oder `--keep-unattributed` mit `--confirm=<code>` je gelisteter Menge) | leeren / stehen lassen / nur bestimmte Mengen | leeren nach Sichtung der Liste: ein Widerruf erreicht sie nicht. Erkannt wird nur die vollständige feste Form der Prompts des Plugins; ein fremder Prompt mit genau diesem Text (etwa eine Kopie des Plugins) ist nicht unterscheidbar (`DATENSCHUTZ.md`, Abschnitt 5). Läuft auf der Website ein solches Plugin, stehen lassen | |
| D4 | Freigabe der Ereignismatrix des Gruppenmodus und der Restrisiken | E-6 und E-12 | gemeinsam mit E-6 (Matrix, Übergang) und E-12 (R1 bis R9) | |
| D5 | Auftragsverarbeitung mit dem KI-Anbieter, Protokolle beim Anbieter, verkettbare Kennung `user` des Kerns | Vertrag, Konfiguration des Anbieters | Vertrag mit Löschfrist beim Anbieter; Anbieter ohne Training auf Eingaben | |

**Stand der Nachweise (synchronisiert mit dem Re-Audit vom 31.12.2026):** Die frühere Pflicht, `cli/privacy_check.php` live auf dem Zielsystem auszuführen und das Ergebnis abzulegen, ist entfallen (CF-02): Löschung, Frist und Debug-Historie sind in einem isolierten Moodle mit echten Kern-Registereinträgen und Fristablauf belegt (`ai_records_test`, `debug_export_test`, `operational_check_test`, Upgrade-Zellen). Produktivdaten werden nicht angefordert. Offen sind nur noch fachliche Festlegungen:

* **Core-AI-Policy, Datenregister und Aufbewahrung beim Anbieter:** für die tatsächlich vorgesehene Konfiguration festhalten, ohne Rohdaten (Vorlage unten).
* **D1 bis D5** einschließlich DSFA-Entscheidung (D2), durch die zuständigen Stellen.

Vorlage Konfigurationsbeleg (eine Zeile je vorgesehenem Anbieter; Belege sind Einstellungsseiten oder Vertragsauszüge, keine Protokolle):

| Feld | Wert |
|---|---|
| Anbieter und Moodle-Plugin (`aiprovider_…`), Moodle-Version | |
| Speichert der Anbieter Eingaben? Wie lange? Beleg | |
| Nutzt der Anbieter Eingaben zum Training? Beleg | |
| Wird die Kennung `user` des Kerns übertragen (verkettbar)? | |
| Auftragsverarbeitungsvertrag: Datum, Löschfrist | |
| Auskunft: Weg für eine Anfrage an den Anbieter | |
| Löschung beim Anbieter: Weg und Frist | |
| `airetentiondays` der Website, Datum der letzten Prüfung mit `privacy_check` (Ausgabe ohne Inhalte) | |

Zuständig: DSB, Verwaltung (D5). Datum: ______ Name/Rolle: ______

## E-28: Schreibender Zugriff auf eine Kerntabelle (#28, AK 5)

**Frage:** Darf das Plugin bei Widerruf, Privacy-Löschung, Löschung der Instanz und Ablauf der Frist Prompt und Antwort seiner **eigenen**, nachweislich zugeordneten Einträge in `ai_action_generate_text` leeren?

**Grundlage:** `DATENSCHUTZ.md`, Abschnitt 3; `classes/local/ai/ai_records.php`; Tests `ai_records_test` (drei Aufrufer im selben Nutzerkontext, Frist, Altbestand).

| Option | Folge |
|---|---|
| A (Empfehlung) | Zugriff wie umgesetzt: nur die Felder, die auch die Privacy-API des Kerns leert, nur Einträge mit Herkunftssatz; Registerzeilen bleiben. Derselbe Zugriff dient der Frist `airetentiondays` (Voreinstellung 90 Tage, also ab Werk aktiv) und dem bestätigten Leeren nach D3d |
| B | kein Zugriff; der Widerruf leert nichts im Kern, nur Admins über `tool_dataprivacy` (leert alle Einträge des Nutzerkontexts, auch anderer Plugins); `airetentiondays` auf 0 |
| C | A bis zu einem Kern-Patch (Privacy-API je Eintrag), danach dessen Nutzung; Tracker-Issue anlegen |

Zuständig: Produktverantwortung, Betrieb. Entscheidung: ☐ A ☐ B ☐ C Datum: ______ Name/Rolle: ______

**Ausschluss der Fehlzuordnung (#32, ab 0.4.6):** Zugeordnet und damit geleert wird nur der Eintrag eines Aufrufs mit erfolgreicher Antwort, der erfolgreich ist und genau den gesendeten Prompt und die Antwort-ID trägt; passt mehr als einer, keiner. Nach Ausnahme, Fehlantwort oder ohne Anbieter wird nichts zugeordnet. Bis 0.4.5 konnte bei einer Ausnahme ein einzelner fremder Eintrag mit demselben Prompt zugeordnet und beim Widerruf geleert werden. Nachweis: `ai_records_test::test_an_exception_of_the_own_call_never_takes_the_single_entry_of_another_plugin` (schlägt mit dem Code von 0.4.5 fehl: ein Herkunftssatz vor dem Widerruf), `::test_a_failed_answer_to_the_own_call_never_takes_an_entry_of_another_plugin`, Wettlauf 5b mit echten Prozessen (`tools/race/run.php`); `docs/ISSUE_NACHWEISE_0.4.6.md`. Folge für Option A: Die Einträge fehlgeschlagener eigener Aufrufe bleiben wie fremde im Kern (erreichbar über die Datenschutzanfrage der Person).

**Abstimmung mit #35 (ab 0.4.7):** Option A gilt nur für Einträge mit festgehaltener Herkunft (Herkunft „call“: der Aufruf selbst hat Prompt und Antwort-ID seines Eintrags bestätigt). Einträge, deren Herkunft das Upgrade von einem Release vor 0.4.1 nur aus der Form des Prompts erschlossen hat (Herkunft „legacy“), leeren weder Widerruf noch Frist noch das Löschen der Instanz; eine vollständige Promptform allein genügt im Kontext der Aktivität nicht. Sie leert nur die Administration als bestätigte Menge (D3d), oder sie bleiben stehen. Eine Datenschutzanfrage über die Privacy-API entfernt die Herkunftssätze; die Einträge selbst leert in derselben Anfrage der Provider von `core_ai`. Nachweis: `legacy_origin_test`, Upgrade-Zellen (`tools/ci/upgrade_verify.php`), `docs/ISSUE_NACHWEISE_0.4.7.md`.

**Bewertung des Zugriffs auf `ai_action_generate_text` für 4.5 und 5.3 (#28, AK 5):** Der Kern hat in beiden Versionen keine API, die einen einzelnen Eintrag leert. Sein eigener Privacy-Provider (`core_ai\privacy\provider::delete_data_for_user()`, `delete_data_for_users()`, `delete_data_for_all_users_in_context()`) leert in 4.5 und 5.3 per `UPDATE` dieselben vier Felder (`prompt`, `responseid`, `fingerprint`, `generatedcontent`), und zwar alle Einträge einer Person in den angefragten Kontexten, unabhängig vom Plugin; 5.3 behandelt zusätzlich `ai_action_explain_text` (das Plugin nutzt nur „Text generieren“). Er löscht außerdem die Zustimmung zur KI-Richtlinie (`ai_policy_register`), die das Plugin nicht berührt, und lässt die Registerzeilen stehen. Das Plugin übernimmt genau diesen Vertrag (gleiche Felder, gleicher Wert, Registerzeilen bleiben), beschränkt auf die Einträge mit festgehaltener Herkunft. Die Grenze: Ändert ein künftiges Moodle das Schema, prüft das Plugin die Felder zur Laufzeit (`ai_records::text_fields()`) und leert dann nichts, statt falsch zu schreiben; die Herkunftssätze bleiben für einen späteren Lauf. Option C (Kern-Patch) bleibt die saubere Lösung.

**Fachlicher Review (#28, DoD 4):** Datenschutz und Datenverlust durch das gezielte Leeren (eigene Einträge ja, fremde nie; Widerrufe unter 0.4.1 haben fremde Einträge unwiderruflich geleert, `DATENSCHUTZ.md`, Abschnitt 3 „Altbestand“). Geprüft von: ______ Datum: ______ Ergebnis: ☐ ohne Einwand ☐ mit Auflagen: ______

## E-25: Manueller Screenreader-Test (#25)

Keine Entscheidung, sondern eine Durchführung: `A11Y_SMOKE.md`, Abschnitt 3, mit NVDA und Firefox oder Chrome auf 5.3 (React) und 4.5 (AMD). Ein zusätzlicher VoiceOver-Auftrag entfällt (Re-Audit 31.12.2026). Die automatische Annäherung (Abschnitt 2 dort) ersetzt sie nicht. Protokollvorlage: `A11Y_SMOKE.md`, Abschnitt 4. Durchgeführt am: ______ von: ______
