# Teststrategie

Ergänzung 2026-12-05: Die Gesamtüberarbeitung erhält eigene Regressionen für endgültige Shortcode-HTML-Bereinigung, Namenspflicht/Einladungsannahme, per-Person-Anforderungen, Bestätigungs-/Rücknahmemails, eingefrorene Phasenempfänger und Duplikatschutz, Medienreferenzen, gemeinsame lesende Teamansichten, Archivabschluss mit bewusster Ersatzbildfreigabe und den fortsetzbaren Bestandsassistenten. Browserprüfungen umfassen Tickertexte/Bilder/Rotation, externe Medienfreigabe, Kampagnen, Vorlagen und Teamfilter/Ranglisten bei 320/375/768 Pixeln samt Tastatur/Axe. JavaScript-Tests prüfen zusätzlich den Stopp vor Archivveröffentlichung bei Medienbefunden und fehlende automatische Wiederholungen. Ausgeführte Versionen, Ergebnisse und Grenzen ausschließlich nach [verification.md](verification.md); alle manuellen Fälle nach [erneuter Abnahme](renewed-acceptance.md) bleiben bis zur jeweiligen Bestätigung offen.

## Bestandsannahmen und Grenzen

Grüne synthetische Tests bestätigen die geprüften Fälle, keine vollständige Freigabe beliebiger übernommener Datenbanken. Neben dem eingerichteten InnoDB-Referenzbestand werden ab AB-R03-B01 auch gemischte Tabellen-Engines geprüft: transaktionale Fachtabellen mit nichttransaktionaler WordPress-Benutzer- bzw. Benutzermetadatentabelle. Erwartet sind ein erklärter Abbruch, unveränderte Daten und geschlossene Transaktionen, anschließend Erfolg nach kontrollierter Umstellung der synthetischen Tabelle. Abnahmebefunde erhalten Regressionen und dokumentierte Voraussetzungen; reale Kontotabellen werden für Tests weder umgebaut noch beschrieben.

Offener Abnahmepunkt: Die Teilnahmevoraussetzungen des Speichers vor Beginn der Teilnehmerabläufe sichtbar prüfen. Ein erfolgreich eingerichteter Zusatzspeicher allein bestätigt nicht die Engine aller beteiligten Bestands-/WordPress-Tabellen. Einzelne Speichermeldungen ersetzen keinen vollständigen Bereitschaftsnachweis.

## Ausführbare Referenzprüfungen

PHPUnit-Referenztests prüfen die bestehende Platz-/Punktetabelle, Telefonnummern-Normalisierung sowie Teamfreigabe, Pflichtfelder, Einladungsgrenzen und Routenauswahl. Klassen werden ohne Konstruktor verwendet; kein WordPress-Bootstrap, keine Datenbank, keine Netzwerk-/Mailzugriffe. Nur synthetische Eingaben. Das belegt keine Sicherheit oder Vollkompatibilität des übrigen Plugins.

TeamRulesTest führt die echten Legacy-Methoden mit partiellen Doubles für deren Abhängigkeiten aus. Die Datenbankattrappe akzeptiert ausschließlich die erwarteten Abfragen/Schreibziele und führt Änderungen im Speicher nach. Mailaufrufe werden lediglich aufgezeichnet. Globale Werte und POST werden nach jedem Test wiederhergestellt. tests/Support/LegacyEnvironment.php ist ausschließlich Testcode und verweigert einen laufenden WordPress-Kontext. Diese Tests sind keine WordPress-Integrationstests. Zuordnung und Grenzen: [Fachregeln](business-rules.md).

- composer install: gesperrte Entwicklungsabhängigkeiten installieren (CLI PHP >= 8.2).
- composer test: isolierte Referenztests.
- composer test:integration: separate echte WordPress-/wpdb-Referenzsuite; ausdrücklich bereitgestellte synthetische Testressourcen erforderlich, keine vorhandene Website verwenden.
- composer test:js: vier Ereignis-/Uploadregressionen mit Node.js 24 und DOM-Doubles; keine Browserabnahme.
- composer check: Composer-Metadaten, PHP-Syntax und Dokumentations-/Inventarkonsistenz.
- python tools/build-inventory.py: Inventar regenerieren, danach Diff prüfen.

GitHub Actions enthält PHP 8.2/8.3/8.4/8.5, jeweils isolierte Tests und WordPress-Integration mit WordPress 7.1.4 sowie MariaDB 11.4.13. Das Corearchiv ist per Version und SHA-256 festgelegt. Alle vier PHP-Versionen wurden mit beiden Suiten ausgeführt; das ist kein bereits ausgeführter Remote-GitHub-Lauf. Details in verification.md und [Referenzabschluss](block-0-acceptance.md).

Lint erfasst den Altbestand, blendet Veraltungsdiagnosen bewusst aus: Nur Syntaxfehler führen zum Abbruch. Veraltungen sind in analysis.md dokumentiert. PHPUnit läuft für die abgedeckten Pfade mit strenger Warnungsbehandlung.

## Ergebnis- und Darstellungsreferenz

RankingSubmissionTest und RankingDisplayTest ergänzen Summierung, feste/variable Boni, fehlende Etappengrenze, Fehler nach früheren Schreibaufrufen, Phasenanzeige, Ranggleichheit und Top-Grenzen. Known-defect-Fälle erwarten bewusst das fehlerhafte Ist-Verhalten bzw. TypeError; sie sind keine Sollfreigabe für Version 2. Renderer-Doubles simulieren nur benötigte WordPress-Funktionen ohne echten Shortcodeaufruf. POST/GET und verwendete globale Werte werden wiederhergestellt. Tests verwenden ausschließlich synthetische Daten und Speicherobjekte, keine SQL-Ausführung, WordPress-Hooks oder Netz-/Mailzugriffe. Befunde und Einzelbeispiele: [Ergebnisreferenz](ranking-reference.md). Archiv-/Migrationstests stehen weiterhin aus.

## WordPress-Integration

phpunit.integration.xml.dist lädt echte Core-APIs in einem getrennten Prozess ohne die Funktions-Doubles der isolierten Suite. Verwendete Software: WordPress 7.1.4, MariaDB 11.4.13, PHPUnit gemäß composer.lock und PHP aus der Matrix. Der Workflow enthält die ausführbare Bereitstellung und Prüfkommandos; keine Testdaten aus bestehenden Websites.

Der Bootstrap verlangt COR_TEST_WP_ROOT mit einer ausdrücklichen Fixturemarkierung, fehlende wp-config.php, leere Plugin-/Themeordner und einen eigenen eingeschränkten Datenbankbenutzer. Datenbanknamen müssen cor_mgmt_test_* entsprechen, der Host muss ein Loopback-Endpunkt mit eigenem Port sein; fehlende/unsichere Vorgaben brechen ab. Das Werkzeug tools/create-wordpress-fixture.php kopiert ausschließlich Coredateien in ein neues Ziel und übernimmt weder Sitekonfiguration noch Inhalte. Zugangswerte nur über die Prozessumgebung, keine Zugangsdaten im Repository.

Die Suite installiert frisches WordPress und lädt den echten Plugin-Bootstrap; danach ruft sie dessen init einmal auf. Minimale synthetische Tabellen sind Referenzfixtures, keine Ziel-DDL oder bestandene Legacy-Neuinstallation. Pro Test Transaktion/Rollback und Cachebereinigung. Rollen, Benutzer, Metadaten, tatsächliche SQL-Abfragen/Schreibzugriffe, Shortcodes und wp_mail-Hook sind real. Mail wird vor Transport abgefangen; WP-HTTP blockiert. Providerzugriffe verwenden jetzt WordPress-HTTP und werden im Test vor dem Transport abgefangen.

Bekannte Ladeveraltungen werden eng nach Dateiname und Meldungsmuster aus utilities (implizit nullable) und XChange (Interpolation) protokolliert. Andere Warnungen bleiben Fehler. Nach WordPress-Bootstrap wird E_ALL wiederhergestellt. Die Referenzen für Börseneigentum, Profilabschnitte, Selbstmail, schreibende GET-Aufrufe und Einladungskanonisierung wurden nach Block 1 zu Regressionen für das korrigierte Verhalten. Solche Referenzen sind keine Bestätigung korrekter oder sicherer Zielimplementierung.

Primärquellen: [WordPress wp_install](https://developer.wordpress.org/reference/functions/wp_install/), [Core-Teststrategie](https://make.wordpress.org/core/handbook/testing/automated-testing/), [WordPress 7.1.4](https://wordpress.org/documentation/wordpress-version/version-7-1-4/). Die schlanke Integration verwendet PHPUnit direkt; sie behauptet nicht, auf WP_UnitTestCase zu basieren.

## Weitere Testebenen

| Ebene | Werkzeug | Inhalt |
|---|---|---|
| Fachlogik | PHPUnit | Punkte, Zusatzpunkte, Status, Einladungen, Geld |
| WordPress | WordPress-PHPUnit-Umgebung | Hooks, Shortcodes, Objektberechtigungen, REST, Datenzugriff |
| Migration | PHPUnit + MariaDB | Neu/Alt, Zeichensätze, Orphans, Abbruch, Wiederaufnahme, Vergleich |
| Dienste | Injizierte HTTP-/Mail-/Zeit-/Zufallsadapter | Fehler, Timeout, Wiederholungen, ungültige Bestätigungen |
| Browser | Playwright | Teilnahme, Admin, Ergebnisse, simulierte Spenden, Medien/Ticker |
| Statische Analyse | PHPStan | Neue Fachmodule streng, Altbestand schrittweise mit belegter Baseline |
| Standards | PHPCS + WPCS + PHPCompatibility | Neue/geänderte Module zuerst, Altlasten sichtbar halten |
| Frontend | ESLint und Barrierefreiheitsprüfung | JS, Labels, Fokus, mobile Formulare; manuelle Tastaturtests ergänzen |

WordPress-Referenzintegration ist eingerichtet; umfassende WP-Modul-/REST-/Aktivierungs-/Migrationstests bleiben offen. PHPStan, PHPCS, PHPCompatibility und ESLint sind mit dem in [Block 2](block-2-foundation.md) beschriebenen Umfang eingerichtet. Playwright und Accessibility werden mit den Fachabläufen ergänzt. Keine leeren Tests als Abdeckung ausweisen. Werkzeugversionen bei Einführung auf Kompatibilität prüfen und mit Lockdateien festschreiben.

## Allgemeine Testgrundsätze

Die Zielmatrix in [phases.md](phases.md) umfasst jetzt fünf Phasen. Zusätzlich prüfen: Rückwechsel 0..3 stellt Rechte der Zielphase wieder her; Teilnehmer-Adminausnahmen überschreiben keine gesperrten Eventeinstellungen; Kapazitätskonflikte warnen, erlaubte Änderung bleibt möglich ohne automatische Löschung. Zusatzantworten vorläufig alle bearbeitbar. Archivphase weist sämtliche rennbezogenen Schreib-/Neuberechnungswege auch im Adminbereich ab. Migration aller Bestandsrennen mit Ausgangsstatus 3 in das Archiv ohne Neuberechnung, einschließlich Wiederholung/Wiederaufnahme und unveränderter historischer Darstellung bei späteren Profiländerungen, benötigt eigene Tests. Diese Erweiterungen sind geplant, noch nicht implementiert oder ausgeführt.

Synthetische Testdaten verwenden und bestehende Anwendungsdaten unangetastet lassen. Externe Dienste einschließlich Mail- und Zahlungsversand werden simuliert. Echte Provider-Vertragstests nur separat aktiviert, nicht im Standard-PR-Lauf.

## Eigenständigkeit und Installationspaket

Die Fälle I-01 bis I-12 aus dem [Installationsvertrag](installation.md) sind verpflichtende Integrations-, Paket- und Browserprüfungen. Das tatsächliche Release-ZIP auf frischem WordPress mit Standardtheme und ohne weitere Fachplugins prüfen, nicht nur den Entwicklungscheckout. Neuinstallation und Bestandsupgrade getrennt abdecken; Wiederholbarkeit, fehlende Voraussetzungen, optionale Integrationen, Deaktivierung/Reaktivierung und datenerhaltende Deinstallation prüfen. Noch nicht implementiert oder ausgeführt.

## Qualitätsregeln

Tests sichern Verhalten und müssen bei plausiblen Fehländerungen scheitern. Bugfixes erhalten Regressionstests. Kritische Regeln benötigen Grenz-, Fehler- und Berechtigungsfälle. Keine bloßen Methodennamen-Tests oder pauschale Snapshot-Flut. Coverage ist Orientierung, kein Ersatz für Fachfälle.

CI-Artefakte nur mit synthetischen Daten, Screenshots/Traces bei Browserfehlern und mit begrenzter Aufbewahrung. Manuelle Fälle bleiben offen, bis ausgeführt.

## Primärquellen

- [PHPUnit 11: PHP >= 8.2](https://docs.phpunit.de/en/11.5/installation.html)
- [PHPStan](https://phpstan.org/user-guide/getting-started)
- [WordPress Coding Standards](https://github.com/WordPress/WordPress-Coding-Standards)
- [PHPCompatibilityWP](https://github.com/PHPCompatibility/PHPCompatibilityWP)

## Sicherheitsregressionen ab Block 1

SecurityBoundaryTest prüft echte WordPress-Nonces, globale/eigene Rechte, fremde IDs/Routen, Sammelaktionen, Archivschutz, Einladungs-SQL, Ranglistenannahme, Profilvalidierung, Ausgaben, Uploads, signierte Gateways und geschützte Wartung. Zulässige und unzulässige Vorgänge gehören zusammen. Ein synthetisches PNG prüft Registrierung, Eigentümer/Rennen und optionale GD-Komposition; keine Benutzerbilder. Die HTTP-Echtheit hochgeladener Temporärdateien wird im Negativfall geprüft, der positive multipart-HTTP-/Browserablauf bleibt Teil der Medien-Gesamtabnahme.

RankingSubmissionTest ruft nach Einführung der Sicherheitsgrenze bewusst die private Legacy-Berechnung als Referenz auf. Dort erwartete Altfehler sind keine akzeptierten öffentlichen Requests; SecurityBoundaryTest prüft den geschützten Eingang. TeamRulesTest prüft nun insbesondere, dass reine Abfragen nicht schreiben oder mailen. Zulässige Speicherung/Mail nach Team-POST wird zusätzlich mit echtem WordPress geprüft.

JavaScript-Tests verwenden den eingebauten node:test-Runner ohne npm-Abhängigkeiten. Sie prüfen Session/Nonce bei Upload, verweigerten Upload, serverseitige Bestätigung und abgebrochene Löschaktion mit DOM-Doubles. Playwright-Gesamtabnahme, Accessibility und vollständige Fachabdeckung stehen weiterhin bei ihren Arbeitspaketen. Statische Prüfungen für das neue Fundament und eigene JavaScript-Dateien sind eingerichtet. Prüfbelege: [verification.md](verification.md).

## Fundament und Paket ab Block 2

RequirementsTest, RuntimeTest, LoggerTest und UtilitiesTest prüfen Versionsgrenzen, fehlende Extensions, austauschbare Uhrzeit, sichere Zufallsgrenzen und kompatible Datumsdarstellung ohne WordPress. FoundationTest ergänzt echte WordPress-/SQL-Prüfungen für Schemaerkennung, Aktivierung, Netzwerkablehnung, Cron-Eigentum, Datenerhalt bei beiden Uninstall-Einstiegspunkten, begrenzte HTTP-Aufrufe und weiterhin abgefangenen Mailversand. Die Test-Schemaerkennung verwendet eigene synthetische Tabellenpräfixe und eine separate Verbindung; Anwendungstabellen werden nicht dafür geändert.

Zusätzliche Kommandos: `composer analyse`, `composer lint:standards`, `composer lint:compatibility`, `npm ci --ignore-scripts`, `npm run lint`, `composer build` und `php tools/check-package.php`. Der Paketbau benötigt die PHP-zip-Extension, alle Befehle verwenden gesperrte Entwicklungsabhängigkeiten. Die CI führt diese Prüfungen in der PHP-Matrix aus. Paket-Smoketest ist noch keine Abnahme der Erstinstallation oder vollständiger Bedienabläufe.

## Installation und Migration ab Block 3

Die WordPress-Referenzsuite erzeugt nun das echte Schema über den neuen Installer statt der früheren neun Minimalfixtures. Ein frischer CI-Datenbankstart prüft somit dieselbe DDL, die der Installer verwendet. Gemeinsame Ticker-Daten bleiben bis Block 9 separat synthetisch eingerichtet. Vorhandene Minimalfixtures werden nicht still zu neuen Vollschemas erklärt.

TextCodecTest prüft erklärte Zeichensätze und byteidentische Rückkonvertierung. MigrationTest verwendet zusätzlich eigene synthetische Präfixe und Verbindungen. Geprüft werden Quell-/Zielvergleich, Wiederholung, Unterbrechung, atomarer Rollback, Eigentumskollision, Parallelsperre, verlorener Lock, Schemaabweichung, MyISAM-Quelle, latin1/utf32/Binärdaten, BIGINT-IDs bis zum Maximum, unbekannte Phasen, Orphans, unklare Geldwerte und Etappenzuordnung. SchemaToolsTest prüft echte WordPress-Rechte/Nonces/JSON-Grenzen; RawRowTest prüft das bytegenaue Format ohne WordPress. Node-Tests simulieren geschützte Batchfortsetzung, Abbruch und Same-Origin-Regeln. Keine Browser-Gesamtabnahme daraus ableiten.

`php tools/export-schema.php --write` aktualisiert die Schema-Referenz; `composer check` kontrolliert sie. Die komplette WordPress-Suite wird mit frischem Schema in der bestehenden PHP-8.2-bis-8.5-CI-Matrix ausgeführt. Umfang und noch fehlende echte MySQL-/Browser-/Wiederherstellungsprüfungen stehen in verification.md.

## Rennen-/Routenverwaltung ab Block 4

[EventPolicyTest](../tests/Foundation/EventPolicyTest.php) prüft Feldgruppen über alle fünf Phasen. [EventManagementTest](../tests/Integration/EventManagementTest.php) verwendet echte WordPress-Rechte/Nonces, transaktionale Daten, eine weitere DB-Verbindung und eigene MyISAM-Testtabellen. Abgedeckt sind Warnung/Bestätigung ohne stille Umverteilung, Revisionen, verknüpfte Struktur, Rückwechsel, unveränderte Zusatzfelder/Zeitstempel, begrenzte Routenkonten, Lockkonflikt und Rollback. Renderingprüfungen ersetzen keine Browser-/Tastaturabnahme. Gemeinsame konkurrierende Teilnehmerwriter werden in Block 5 ergänzt. Ergebnisse in verification.md.

## Teams und Profile ab Block 5

TeamPolicyTest prüft die Phasenmatrix und Freigabe als reine Fachlogik. TeamManagementTest verwendet echte WordPress-Konten/Rechte/Nonces und transaktionale Daten für Anmeldung, Codes, Bestätigungen, Profil, Adminlisten, Widerruf und Fehler-Rollback. ParticipationInstallationTest verwendet disposable Präfixe für Modul-DDL. TeamConcurrencyTest startet getrennte PHP-Prozesse mit einer gemeinsamen Startbarriere und prüft die letzten Mitglieds-/Routenplätze sowie MyISAM-Legacycodes. Alle Ressourcen sind synthetisch und unterliegen der bestehenden Bootstrap-Isolation. Die PHP-Matrix führt diese Fälle automatisch mit aus.

`php tools/export-schema.php --participation --write` aktualisiert die separate Modulreferenz; composer check vergleicht beide Schemareferenzen. Kein Test führt Engine-Änderungen an Anwendungsdaten aus. Native Formular-/Avataradapter sind serverseitig geprüft; vollständiger Browser-, Tastatur-, Accessibility- und positiver multipart-Uploadnachweis steht noch aus. Umfang: [Block 5](block-5-teams.md).


## Ergebnis-Modul

Block 6 ergänzt reine Punkte-/Rangfolgetests sowie WordPress-Integration für Versionierung, mehr als sechs Etappen, variable Summen, Rechte/Nonces, Revisionen einschließlich Journalgeneration, atomare Mehrteam-Verarbeitung und schreibfreien historischen Vergleich. ResultConcurrencyTest verwendet zwei getrennte PHP-Prozesse mit derselben Formularrevision; genau ein Stand gewinnt. ResultsInstallationTest prüft additive Einrichtung, Wiederholung, Kollisionen, Manifestwiederaufnahme und Engine-/Planabweichungen. Browser-/Tastaturabnahme bleibt ausdrücklich offen; siehe [Block 6](block-6-results.md) und [Prüfbelege](verification.md).

## Ergänzung Block 7 (2026-11-05)

[Betterplace und Spenden](block-7-donations.md) dokumentiert den bestätigten Ablauf, das additive Modul 1.0.0, den Schutz historischer Daten und die noch offene Automatisierungs-/Anbieter-/Browserabnahme. Neue Beträge werden in EUR-Cent geführt; keine geratene Bestandskonvertierung. Ausgeführte Prüfungen: [verification.md](verification.md).

Ergänzung: [Spendenverwaltung und Übergangsvorbereitung](block-7-administration.md) beschreibt Objektberechtigungen, Revisionen, Sammelrollback, Journale und die Grenze zwischen protokollierter Altprüfung und noch ausstehender belegter Übernahme. Das Frontend zeigt gemäß D-42 ganze Euro; interne Reader behalten Centbeträge.

## Kommunikations-Vorlagenbasis

AutoResponseTemplateTest prüft bekannte Aktionen, Sprachschlüssel, nicht rekursive Platzhalter und Headergrenzen. ResponseTemplatesTest prüft Eventtrennung, Rechte, Revisionen, Archive, unveränderte globale Originale, unabhängiges Kopieren, Quellkonflikte und Rollback ohne Mailversand. CommunicationInstallationTest prüft additive Einrichtung und den eindeutigen Event-/Aktions-/Sprachschlüssel. Neue Systemstatus-Aktion separat gegen GET, fehlende Rechte und ungültige Nonce prüfen. Diese Fälle sind kein Nachweis eines Queue-Workers oder einer Versandumschaltung. Aktuelle ausgeführte Matrix in [verification.md](verification.md).


Queue-Grundlage Block 8: `composer test` prüft die Vorgangsidentität und Eingabegrenzen von MailRequest. `composer test:integration` prüft zusätzlich `MailQueueTest`, `MailQueueInstallationTest` und die Queue-Einrichtungsgrenze in `SchemaToolsTest`. Abgedeckt sind gemeinsame Rücknahme von Fach-/Queueänderung, getrennte Events, fixierte Inhalte, konkurrierende Datenbankverbindungen, Anspruchstoken, maximale Fehlerwiederholungen, unklare Transportausgänge und Archive. Transport-Doubles ersetzen jeden echten Versand. Der vollständige Pfad der bestehenden Mailauslöser ist noch nicht angebunden und damit auch nicht durch diese Fälle abgenommen. Details: [Queue-Grundlage](block-8-queue.md).


Teamauslöser/Verwaltung Block 8: `CommunicationDeliveryTest` prüft echte Teamvorgänge, gemeinsame Rücknahme, Platzhalter, zwei Events, beide Empfängersprachen, alte notify-Wiederholung, erneute Bestätigung, Einzelversand, Server-/Eventblockade, Objekt-/Nonce-/Revisionsschutz, Nachbereitung, Retrygrenzen, ungültige Einladungen und unklare Ausgänge. `tools/communication-worker.php` ist ausschließlich ein CLI-Testwerkzeug mit bewachter synthetischer WordPress-Bootstrapgrenze. Getrennte PHP-Prozesse prüfen den registrierten Teilnehmer-/Gasteinstieg und einen gleichzeitigen Anspruch zweier Worker. Der Transport schreibt nur eine synthetische Annahmequittung. Die vorhandenen Team-Paralleltests prüfen zusätzlich, dass nur erfolgreiche Platz-/Beitrittsänderungen Nachrichten hinterlassen. Keine echte Zustellung oder Browserabnahme daraus ableiten.


## Kommunikationsoberflächen

Festgeschriebene Entwicklungswerkzeuge: Playwright Test 1.65.0 und @axe-core/playwright 4.14.0, siehe package-lock.json. `npm run test:browser` prüft die nativen Kampagnen-/Börsen-/Moderations-/Berichtsseiten auf einer ausschließlich synthetischen, bereits durch die WordPress-Testwerkzeuge geschützten Referenz. CI installiert Chromium und führt diese Prüfungen nach den Integrationssuiten unter PHP 8.2/8.5 aus. Werkzeugreferenzen: [Playwright Browser](https://playwright.dev/docs/browsers), [axe-core](https://github.com/dequelabs/axe-core).

Browserfixture verwendet nur erlaubte synthetische Konten, eine isolierte Testdatenbank, kurzlebige Testidentitäten und blockierten WordPress-Mail-/HTTP-Transport. Das ist kein Nachweis der echten WordPress-Anmeldung oder eines vollständigen Admin-/Theme-Layouts. Fremde Browseranfragen werden blockiert; temporärer Server und Fixtureinhalte werden nach dem Lauf entfernt. Kein Tool wird im Plugin-ZIP ausgeliefert. Tests decken Vorschau, Auftrag, Queue-Stapellauf über HTTP, Pause, Rechteverweigerung, Börsen-CRUD, Revisionskonflikt, Tastatur-Submit und WCAG-2.1-A/AA-Regeln ab. Zusätzliche Node-Regressionen prüfen Nonce/Identität, Revisionsfortschritt, ausdrückliche Versandbestätigung, Stop ohne Abbruch des laufenden Requests, Fehler ohne Retry und Ablehnung fremder Ziele/Weiterleitungen. Tatsächlich ausgeführte Versionen und Grenzen in verification.md; manuelle Bedienungs-/Inhaltsabnahme und echter Anbietertransport bleiben separat.


## Ergänzung Block 9 (2026-11-09)

[Integrierter Webticker](block-9-ticker.md): additives Ticker-Modul 1.0.0, eigener Writer/Renderer, kontrollierte schrittweise Übernahme mit Original-IDs und Rohdatenvergleich. SMS-/MMS-/Gateway-Eingänge sind stillgelegt. Das Nebenplugin und direkte Dateien sind gesonderte Ausrolländerungen; keine automatische Anwendungsmigration. Historische Tabellen und Medien bleiben erhalten. Fachliche und visuelle Gesamtabnahme in Block 10.

## Paketinstallation und Gesamtprüfung

`tools/check-standalone.php` prüft das fertige ZIP in einer eigenen synthetischen WordPress-Installation mit Twenty Twenty-Five und produktivem Autoloader. Getrennte Aktivierungs-/Folgeanfrage, Seitenanlage und vollständige Themeausgabe sowie Deaktivierung, Reaktivierung und datenerhaltende Deinstallation/Wiederinstallation. Keine zusätzlichen Fachplugins; ein ausschließlich synthetischer Must-use-Guard verhindert Mail und externe HTTP-Verbindungen. Zufälliger eigener Tabellenpräfix und markierte temporäre Dateien begrenzen die Bereinigung. Fehlende Guardwerte oder nicht fertig durchlaufene Prüfungen liefern Fehlerstatus, auch bei vorzeitigem WordPress-Ausgang. CI führt den Test auf PHP 8.2/8.5 nach dem ZIP-Bau aus; dies ist ohne tatsächlich grünen Wiederholungslauf keine entfernte CI-Freigabe.

Reale Bestandsproben bleiben von synthetischen Regressionssuiten getrennt. Nur aggregierte Befunde dokumentieren; keine Personen, Zeileninhalte, Tokens oder Zugangsdaten als Testfixtures übernehmen. Eine vorhandene ältere Sicherung ersetzt die frische Produktionsprobe vor dem tatsächlichen Wechsel nicht. [Ausgeführte Probe und Abnahmeliste](block-10-acceptance.md).
