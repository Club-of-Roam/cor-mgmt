# Eigenständigkeit, Installation und Plugin-Lebenszyklus

Ergänzung zur Überarbeitung 2026-12-05: Acht Eventseitenrollen einschließlich Ergebniseingabe und Ticker senden; neue Entwürfe mit Eventnamen, bestehende Zuordnungen/Titel bleiben erhalten. Die Neuinstallation richtet den normalen Betrieb ein und bietet keinen historischen Bestandsassistenten an. Der einmalige eigene 1.x-Umstieg ist davon getrennt und auf verifizierte MariaDB-Ausgangslagen begrenzt. Aktueller Code-/Prüfstand in [Umsetzungsbericht](renewed-implementation.md), [Prüfbelegen](verification.md) und [Wiederabnahme](renewed-acceptance.md). Frühere unten stehende Paketbelege gelten nur für ihren damaligen Stand.

Aktuelles ZIP eigenständig geprüft, 2026-12-04: Paket mit überprüftem Composer 2.11.3 aus getrenntem Produktionsstaging gebaut; vorhandenes Entwicklungs-vendor und Versionsheader unverändert. Paket umfasst 328 Dateien, SHA-256 deef7641cb593393e4041d97519ee28fec94aceaead8d88a4680f915751b3e15. check-package unter PHP 8.2 und 8.4 erfolgreich: Produktionsautoloader/Klassen vollständig, keine Entwicklungsabhängigkeiten oder privaten Artefakte. check-standalone auf frischem synthetischem WordPress mit Twenty Twenty-Five und ohne weitere Fach-/Loginplugins auf PHP 8.2/8.4 bestanden: Aktivierung, Einrichtung und Wiederholung ohne Seitenduplikate, fünf veröffentlichte Rollen (Dashboard, Teams, Ergebnisse, Ticker, Karte), verarbeitete öffentliche Shortcodes, vollständiger Standardtheme-Gastportalaufruf, Unterverzeichnislinks, Deaktivierung/Reaktivierung und datenerhaltende Deinstallation/Wiederinstallation. Fremdversand/HTTP blockiert, keine Anwendungsdaten oder -konfiguration verwendet. Synthetische Tabellen-/Inhaltspräfixe nach Prüfung entfernt. Keine visuelle Gesamtabnahme, keine BuddyPress-/TML-/Alternativpluginfreigabe und kein realer Spenden-/Mailablauf hiermit belegt. PHP 8.3/8.5 für diesen erneuten Paketlauf nicht ausgeführt. Bekannte UI-Aufgaben und fachliche Releaseblocker bleiben offen; kein fertiges 2.0-Release behauptet und keine produktive Installation durchgeführt.

Versions- und Veröffentlichungsplan (Benutzervorgabe 2026-12-04): Der geplante Umbau einschließlich des einmaligen geführten Bestandsumstiegs UI-66 gehört vollständig zum Ziel cor-mgmt 2.0. Bereits 2.0 muss als vollständiges WordPress-Plugin per ZIP neu installierbar und ohne Altbestand nutzbar sein; Installierbarkeit wird nicht auf 3.0 verschoben. 2.0 dient zunächst dem eigenen Betrieb und dem einmaligen Übergang des vorhandenen 1.x-Bestands. Öffentliche Veröffentlichung ist optional und frühestens als 3.0 vorgesehen. Für externe Nutzer einer möglichen öffentlichen 3.0 sind Neuinstallationen maßgeblich; ein allgemeiner Upgrade-/Migrationsweg fremder 1.x-Installationen auf 2.0 oder 3.0 wird nicht entwickelt oder zugesagt. Eigener übernommener Bestand, historische Daten und Wiederherstellungsinformationen bleiben erhalten. Daraus folgt keine Entscheidung über spätere reguläre Updates von 2.x auf 3.x. Einmalige Umstellungsoberfläche nach verifiziertem Abschluss aus dem Normalbetrieb nehmen; wiederkehrende Eventeinrichtung und Rennarchivierung bleiben reguläre Funktionen. Planung, keine bereits erreichte Releasefreigabe; Pluginheader und Speicher-/Migrationsversionen unverändert.

Status: verbindliche Zielanforderungen für Version 2.0.0. Voraussetzungenprüfung, Schemaerkennung, datenerhaltender Lebenszyklus und ZIP-Build sind in [Block 2](block-2-foundation.md) umgesetzt. Erstinstallation und kontrollierte Zwischenmigration sind in [Block 3](block-3-migration.md) umgesetzt; die aktive Fachmigration und vollständige Abnahme bleiben offen.

## Eigenständigkeit

cor-mgmt ist ein eigenständig installierbares WordPress-Plugin. WordPress und die dokumentierten PHP-/Datenbankvoraussetzungen bleiben erforderlich. Es ist keine Anwendung außerhalb von WordPress.

PHP-Vertrag: jeweils neueste stabile PHP-Version als Ziel; PHP 8.2 und alle stabilen Zwischenversionen bleiben mit vollständigem Funktionsumfang unterstützt. Installation, Upgrade und Migration sowie sämtliche verpflichtenden Laufzeitabhängigkeiten müssen diesen Bereich abdecken. Release-Abnahme mindestens unter PHP 8.2 und der neuesten stabilen Version; Zielmatrix gemäß [Masterplan](masterplan.md). Noch keine erreichte Kompatibilitätsfreigabe.

Für seine fachlichen Funktionen benötigt das fertige Plugin weder cor-theme/Enfold noch cor-ticker, Members, Theme My Login, ein Avatar- oder Sprachplugin. Bestehende benötigte Integrationen bleiben optional kompatibel; das separate cor-ticker wird gemäß D-50 durch den integrierten Ticker abgelöst. Funktionen, die bisher nur durch Theme oder Nachbarplugin bereitgestellt werden, werden nach Inventarisierung innerhalb des Plugins oder mit WordPress-Bordmitteln zugänglich gemacht. Fremde Erweiterungen werden dadurch nicht pauschal ersetzt oder kopiert.

- Eigene Templates, Styles und Formularverarbeitung funktionieren mit einem unveränderten WordPress-Standardtheme.
- Anmeldung und Registrierung verwenden WordPress; kein zwingendes Theme-Login-System.
- Berechtigungen werden vom Plugin eingerichtet und geprüft, nicht von einem optionalen Rollenplugin vorausgesetzt.
- Ticker-Verwaltung, Webeingabe und Datenhaltung sind ohne cor-ticker nutzbar. Benötigte Funktionen werden in cor-mgmt integriert; gemeinsamer Bestand bleibt beim kontrollierten Wechsel erhalten und das alte Plugin wird abgelöst. SMS-Gateway und alte direkte SMS-/MMS-Eingänge werden stillgelegt; keine konkurrierenden Writer. [Plan Block 9](block-9-ticker-plan.md).
- Sprach-/Avatar-Erweiterungen sind optional. Ohne sie existieren definierte Standardausgaben und WordPress-Fallbacks.
- Keine ausführbare PHP-Datei im Upload-Verzeichnis und keine manuellen Theme- oder Core-Änderungen erforderlich.
- Seiten, URLs, IDs und Tabellenpräfixe werden ermittelt oder konfiguriert statt aus einer vorhandenen Website vorausgesetzt.

Zahlungsanbieter und externe Gateways benötigen weiterhin ihre jeweilige Konfiguration/Zugangsdaten. Ohne Konfiguration bleibt die zugehörige Integration deaktiviert und wird verständlich als nicht eingerichtet angezeigt. Der restliche Funktionsumfang bleibt nutzbar. Welche Zahlungswege angeboten werden, entscheidet weiterhin die separate Fachprüfung.

## Installationspaket und Erstaktivierung

Liefergegenstand ist ein reproduzierbares ZIP für den WordPress-Plugin-Upload. Es enthält alle benötigten Runtime-Dateien, fertige Assets, Autoloader und Runtime-Abhängigkeiten. Auf dem Zielserver sind kein Composer, npm, Build oder Git-Checkout nötig.

1. Voraussetzungen wie unterstützte WordPress-/PHP-/DB-Version und erforderliche Extensions prüfen. Bei fehlenden Voraussetzungen keine Teilinstallation und keine Schemaänderung; verständliche Administrationsmeldung.
2. Neue Installation getrennt von einem erkannten Altbestand behandeln. Neue Installation erstellt nur eigene Tabellen, Standardoptionen und Capabilities; keine Beispielpersonen oder echten Anbieterzugänge.
3. Einrichtungsablauf im WordPress-Admin zeigt fehlende Konfiguration. Benötigte Frontend-Seiten können darin ausdrücklich angelegt oder vorhandene Seiten zugeordnet werden. Wiederholung erzeugt keine Duplikate und überschreibt keine bestehenden Seiteninhalte.
4. Ohne fertiggestellte Einrichtung klare Statusanzeige statt Laufzeitfehler oder ungefragter externer Aufrufe.

## Updates und bestehende Installationen

Neuinstallation und Upgrade besitzen getrennte, getestete Pfade. Updates erkennen das vorhandene Schema und bieten kontrollierte Migration mit Vorprüfung, Journal und Wiederaufnahme. Keine umfangreichen Migrationen bei normalen Seitenaufrufen. Wiederholte Aktivierung verändert keine fachlichen Bestandsdaten.

Normale WordPress-Updates per vollständigem Plugin-Paket müssen funktionieren. Eine zusätzliche automatische Updatequelle ist damit noch nicht beschlossen. PHP-/WordPress-Mindestversionen und Schemafortschritt werden getrennt vom Plugin-Header behandelt.

## Deaktivierung, Reaktivierung und Deinstallation

- Deaktivierung stoppt eigene geplante Aufgaben und anwendungsbezogene Hintergrundverarbeitung. Fachliche Daten, Medien und Einstellungen bleiben erhalten.
- Reaktivierung nimmt den Betrieb ohne doppelte Aufgaben, Rollen oder Standarddaten auf.
- Deinstallation erhält Daten standardmäßig. Eine vollständige Bereinigung ist ein gesonderter, autorisierter Vorgang mit klar benanntem Umfang.
- Kein Löschen von WordPress-Benutzern, fremden Tabellen oder gemeinsam genutzten Medien. Eigene Seiten oder zusätzliche Rollen nur mit dokumentierter Eigentümerschaft behandeln.
- Installation, Fehlerbehebung und Wiederherstellung werden allgemein und rechnerunabhängig dokumentiert.

## Verbindliche Abnahme

| ID | Szenario | Erwartung |
|---|---|---|
| I-01 | ZIP auf frischem WordPress mit Standardtheme, ohne weitere Plugins | Aktivierung, Einrichtung und alle Kernfunktionen verfügbar |
| I-02 | Keine Composer-/npm-/Git-Werkzeuge auf Zielsystem | Fertiges Paket läuft vollständig |
| I-03 | Fehlende Mindestvoraussetzung | Klare Meldung, keine Teilmigration |
| I-04 | Seiten neu anlegen oder vorhandene zuordnen, Einrichtung wiederholen | Keine Duplikate oder überschriebenen Inhalte |
| I-05 | Keine Zahlungs-/Gateway-Konfiguration | Integration aus, verständlicher Status, andere Funktionen verfügbar |
| I-06 | Mehrfach aktivieren, deaktivieren und reaktivieren | Keine Datenverluste oder doppelten Aufgaben |
| I-07 | Upgrade des Bestands und unterbrochene Migration | Wiederaufnahme und nachweisbarer Datenerhalt |
| I-08 | Plugin löschen und später erneut installieren | Daten bleiben standardmäßig erhalten und werden erkannt |
| I-09 | Explizite Bereinigung | Nur eindeutig eigene freigegebene Daten betroffen |
| I-10 | Optionales Theme-/Sprach-/Rollen-/Ticker-Plugin fehlt oder wird deaktiviert | Kernfunktionen bleiben nutzbar, keine Fatal Errors |
| I-11 | Unterverzeichnis, anderes Präfix, andere Domain | Keine fest eingebauten Website-Pfade |
| I-12 | Bestehende Shortcodes/Links und historische Inhalte nach Upgrade | Kompatibilität gemäß Funktionsreferenz |

Diese Prüfungen werden als Integrations-, Paket- und Browserprüfungen umgesetzt. Einzelne Lebenszyklus- und Paketgrenzen werden bereits automatisiert geprüft; I-01 bis I-12 sind insgesamt noch nicht abgenommen. Die unterstützten WordPress-/Datenbankversionen werden vor dem Release aus der tatsächlich bestandenen Matrix erklärt; Multisite-Unterstützung darf ohne entsprechende Prüfungen nicht behauptet werden.

## Teilnahme-Modul ab Block 5

Transaktionale Teilnahmeänderungen setzen InnoDB auch für die beteiligten WordPress-Benutzer- und Benutzermetadatentabellen voraus. Ein eingerichteter Einladungsspeicher allein genügt nicht. Ältere MyISAM-Kontotabellen kontrolliert mit aktueller Sicherung, gestoppten Writern, Wiederherstellungsprobe und Daten-/Strukturvergleich umstellen; keine automatische Engine-Änderung bei Aktivierung, Seitenaufruf oder Phasenwechsel. Dabei nur die Engine ändern, Konten, Passwort-Hashes, Zeichensätze, Spalten und Indizes erhalten. AB-R03-B01 dokumentiert die geprüfte Grenze und eine durchgeführte Umstellung; eine allgemeine automatische Bestandsmigration wird daraus nicht abgeleitet.

Aktivierung richtet zusätzlich das Teilnahme-Modul 1.0.0 ein. Bereits aktive Installationen bieten dafür eine geschützte Aktion im Systemstatus an. Der Aufbau ergänzt ausschließlich Token-/Historientabellen, prüft Eigentum und exakte Struktur und ist wiederaufnehmbar. Keine automatischen Änderungen vorhandener Tabellenengines. Bei fehlender Einrichtung bleiben neue Teamwriter gesperrt; gewöhnliche Seitenaufrufe erzeugen keine Tabellen. Der übergeordnete Release-/Archivvertrag gilt weiter. Details: [Block 5](block-5-teams.md).


## Ergebnis-Modul

Das additive Ergebnis-Modul 1.0.0 wird bei Aktivierung oder ausdrücklich über den Systemstatus eingerichtet. Normale Seitenaufrufe führen kein DDL aus. [SQL-Referenz](schema-results-1.0.0.sql); vorhandene Tabellen ohne passendes Manifest werden nicht übernommen. Anschließend kann ein berechtigter Organisator im Rennformular die Wertung 2.0 ausdrücklich aktivieren: nur Phase 0 und ohne bisherige Ergebniswerte. Schemaeinrichtung allein schaltet kein Rennen um. Einzelheiten und Historiengrenzen in [Block 6](block-6-results.md).

## Ergänzung Block 7 (2026-11-05)

[Betterplace und Spenden](block-7-donations.md) dokumentiert den bestätigten Ablauf, das additive Modul 1.0.0, den Schutz historischer Daten und die noch offene Automatisierungs-/Anbieter-/Browserabnahme. Neue Beträge werden in EUR-Cent geführt; keine geratene Bestandskonvertierung. Ausgeführte Prüfungen: [verification.md](verification.md).

## Kommunikations-Vorlagenmodul

Additives Modul 1.0.0 mit eigenem Manifest und zwei eigenen Tabellen; ausdrücklich unter Systemstatus oder bei Aktivierung einrichten. Keine alten Vorlagen automatisch zuordnen und keine bestehenden Pläne/Marker ändern. Einrichtung und Kopieren lösen keinen Versand aus. Die Eventkonfiguration ist bis zum Anschluss der Versandereignisse Vorbereitung ohne Laufzeitwirkung. [Umfang](block-8-templates.md).


Die Queue-Grundlage aus [Block 8](block-8-queue.md) besitzt ein separates additives Manifest `cor_mgmt_mail_queue_install` und die [Schema-Referenz](schema-mail-queue-1.0.0.sql). Einrichtung bei Aktivierung oder über das geschützte Datenbankwerkzeug; keine Änderung bestehender Installationspläne und kein Versandstart. Bestehende Mailauslöser sind noch nicht umgestellt.


Nachtrag: [Teamauslöser und Queueverwaltung](block-8-delivery.md) verwenden die bestehenden additiven Module ohne Änderung ihrer Manifeste. Eventvorlagen ersetzen den globalen automatischen Mailer. Fehlende Module vor Teilnahmeänderungen ausdrücklich einrichten. Eventvorlagen vor Verwendung prüfen/kopieren; fehlende Vorlagen führen zu blockierten Nachrichten. Die Eventfreigabe allein startet keinen Versand. Reale Einzelverarbeitung erfordert zusätzlich `COR_MGMT_ALLOW_MAIL_DELIVERY = true` und WordPress-Umgebung `production`; standardmäßig gesperrt. Keine automatische Cronaktivierung oder rückwirkende Mailerzeugung.


## Kommunikation: manuelle Kampagnen und Börsenjournal

Zusätzliche Module broadcasts 1.0.0 und exchange 1.0.0 entstehen bei Aktivierung oder über die ausdrücklichen Systemstatus-Aktionen „Set up manual mail storage“ / „Set up exchange audit storage“. Referenzen: [Kampagnen](schema-broadcasts-1.0.0.sql), [Börse](schema-exchange-1.0.0.sql). Keine Änderung bereits festgeschriebener Installationspläne; alte Tabellen/IDs bleiben erhalten. Börsenwriter benötigen InnoDB für Nachricht und Audit in einer Transaktion; fehlende Voraussetzungen verlangen kontrollierten Schemaabgleich. Keine automatische Umstellung beim Lesen.

E-Mails führt zur Kampagnenvorschau und geschützten Verarbeitung; Werkzeuge → HitchMate XChange zur Moderation. Lesender Speicherbericht im E-Mail-Bereich. Einrichtung erzeugt keinen Versand. Server- und Kampagnenfreigabe bleiben ausdrücklich nötig. [Betriebsvertrag und offene Freigaben](block-8-completion.md).


## Ergänzung Block 9 (2026-11-09)

[Integrierter Webticker](block-9-ticker.md): additives Ticker-Modul 1.0.0, eigener Writer/Renderer, kontrollierte schrittweise Übernahme mit Original-IDs und Rohdatenvergleich. SMS-/MMS-/Gateway-Eingänge sind stillgelegt. Das Nebenplugin und direkte Dateien sind gesonderte Ausrolländerungen; keine automatische Anwendungsmigration. Historische Tabellen und Medien bleiben erhalten. Fachliche und visuelle Gesamtabnahme in Block 10.

## Seiteneinrichtung und ZIP-Abnahme in Block 10

Neue Events erhalten bereits im Formular deutsche und englische Standard-Informationstexte. Beim Speichern werden die 50 Werte als normale Eventtexte hinterlegt. Sie lassen sich bearbeiten oder bewusst leeren; „Load information text from older race“ ersetzt sie durch die Texte des ausgewählten Events. Bestehende Events werden nicht nachträglich geändert. Individuelle Profilfragen und Antwortoptionen bleiben eigenständig konfigurierbar.

Die sechs Event-Seiten zeigen den Eventnamen und eine zweite Überschrift für ihre Funktion. Noch nicht offene Anmeldung, ausstehender Rennstart, leere Listen oder deaktivierte Funktionen erhalten verständliche Hinweise. Vorhandene eigene Texte haben Vorrang; bei leeren Texten greifen Anzeige-Fallbacks ohne Datenänderung. Archive verwenden ihren eingefrorenen Eventnamen.

Unter **Events / Races → Veranstaltung bearbeiten → Event pages** können Administratoren Teamdashboard, Teamübersicht, Rangliste, Ticker, Karte und Spendenseite als Entwürfe anlegen oder passende vorhandene Seiten zuordnen. Die Seiteneinrichtung bleibt in allen fünf Phasen einschließlich Archiv verfügbar; eingefrorene Renndaten werden dadurch nicht bearbeitbar. Bereits beim Anlegen und nach dem ersten Speichern wird auf die Seiteneinrichtung hingewiesen. Ein separater Tools-Eintrag entfällt; frühere Werkzeuglinks führen zu den Event-Einstellungen.

Die Seitenauswahl zeigt bearbeitbare WordPress-Seiten mit dem exakt angezeigten Eventshortcode und lässt sich nach Titel oder ID durchsuchen. Ohne JavaScript bleibt die Auswahlliste bedienbar. Für neue Seiten „Create or reuse draft“ verwenden; dafür ist keine bestehende Seite auszuwählen. Wiederholung verwendet die bestehende Zuordnung. Inhalte, selbst bearbeitete Titel und fremde Eigentumsmetadaten werden nie automatisch geändert. Entwürfe in WordPress prüfen und veröffentlichen; erst veröffentlichte passwortfreie Seiten werden öffentliche Ziele. Die Teamseite ersetzt dann den themeunabhängigen Portal-Link. Bestehende interne Teamübersichts-/Spendenlinks bleiben bis zur Veröffentlichung einer passenden Ersatzseite erhalten; ihre Daten werden nicht umgeschrieben. Die früheren separaten URL-Eingabefelder entfallen in der Oberfläche. Historische Zahlungsrückleitungen werden durch die Seiteneinrichtung nicht neu aktiviert.

Der zusätzliche Pakettest prüft das fertige ZIP mit frischem WordPress, Twenty Twenty-Five, Unterverzeichnis und getrennten echten WordPress-Anfragen. Die Kerninstallation besitzt keine Fachplugins oder Entwicklungsabhängigkeiten. Ein synthetischer Transportblocker verhindert echten Versand. Dieser Nachweis ist ein Teil von I-01/I-02/I-04/I-06/I-08/I-10/I-11, keine vollständige fachliche Freigabe aller Funktionen. [Umfang und offene Releaseblocker](block-10-acceptance.md).
