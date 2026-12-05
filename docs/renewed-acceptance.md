# Erneute Abnahme cor-mgmt 2.0

Arbeitsauftrag vom 2026-12-04: alle ohne weitere Mitwirkung umsetzbaren offenen Punkte bearbeiten, Änderungen und Prüfgrenzen dokumentieren und eine gezielte gemeinsame Wiederabnahme vorbereiten. Diese Liste ersetzt keine Releasefreigabe. Bereits früher bestätigte Fälle gelten nach Änderungen nicht automatisch als erneut bestanden.

## Vorgehen und Nachweise

Die IDs aus [Verbesserungen](improvements.md) bleiben maßgeblich. Umsetzung erfolgt in zusammenhängenden Paketen: Backendnavigation/Hilfe und Tabellen, Formularbedienung, Einladungen/Homework/Benachrichtigungen, gemeinsame aktive und archivierte Darstellung, Tickerablauf, Eventabschluss und interner Bestandsumstieg. Bestehende Daten und Originalmedien bleiben erhalten. Automatisierte Prüfungen ausschließlich mit synthetischen Daten; keine echten Mails, Zahlungen oder Umstellungen des Anwendungsbestands.

Externe Voraussetzungen getrennt behandeln: aktueller Betterplace-Clientvertrag/Webhookvertrag, tatsächlicher Anbieterversand, Entscheidungen zu Aufbewahrung und historischem Bestandsabgleich. Nicht belegte Zahlungswege nicht implementieren oder als verfügbar anbieten.

Betterplace bleibt bis zur Anbieterantwort beim bereits implementierten Kommentarcode-Ablauf. Diesen vorhandenen Weg in J06 prüfen; J07 betrifft ausschließlich eine mögliche spätere Alternative und blockiert die übrigen Abnahmegruppen nicht.

## Prüfprotokoll

Der Umsetzungsdurchlauf und die automatisierte Nachprüfung sind abgeschlossen. Diese Liste enthält 103 gezielte manuelle Fälle in zwölf Gruppen; jeder Fall bleibt bis zu seiner tatsächlichen gemeinsamen Prüfung offen. Implementierung und Grenzen siehe renewed-implementation.md, ausgeführte automatisierte Belege siehe verification.md.

## Vorbereitung der vollständigen Wiederabnahme

Eigene synthetische Events für alle fünf Phasen, Teamgrößen/Voraussetzungen, Einladungen, sechs Etappen, Tickerbilder/Kommentare/Standorte und einen zusätzlichen Archivierungsfall sind vorbereitet. Die private Abnahmeübersicht liefert direkte Einstiege und temporäre Rollenvorschauen, damit keine Kontowechsel oder wiederholte Dateneingabe erforderlich sind. Vorhandene Events und Originalarchive bleiben unverändert. Technische Browserprüfungen ersetzen keine gemeinsame Layoutfreigabe.

Der frühere Testdurchlauf bleibt historischer Nachweis; für diese Änderung beginnt jeder folgende manuelle Fall **offen**. Je Fall Datum, Browser/Gerät, Rolle, verwendetes Testevent und Ergebnis notieren. Bei Abweichung konkrete Schritte und erwartetes/tatsächliches Verhalten dokumentieren, keine vollständigen Einladungslinks, Zugangsdaten oder privaten Empfängerlisten ablegen.

Benötigt werden Administration, eingeschränkte Eventorganisation, Route-Konto, drei normale Teilnehmerkonten (eines zunächst ohne Vor-/Nachnamen) und Gastansicht. Ein neues Testevent mit DE-/EN-Standards, zwei Routen, mindestens zwei Etappen und Teams mit einer, zwei und drei Personen vorbereiten. Daneben ein unvollständiges und ein vollständiges Team ohne Route sowie ein gesondertes Archiv-Testevent vorsehen. Keine produktiven Personen als Wegwerftest verwenden. Reale Mailzustellung, Spenden und Bestandskonvertierung sind eigene, ausdrücklich kontrollierte Betriebsprüfungen.

Empfohlene Reihenfolge: A–D Grundlagen; E Einladungen; F Voraussetzungen; G Nachrichten; H Ergebnisse; I Ticker; J öffentliche Ansichten; K Archiv; L Bestandsassistent. Ein Phasenwechsel kann Anforderungen und Auswahlmöglichkeiten ändern: vorher Testzustand festhalten. Archivabschluss am Schluss eines eigenen Events prüfen, weil dessen Veröffentlichung Inhalte einfriert.

Alle geänderten Hauptabläufe zusätzlich bei 320/375/768 Pixeln, 200 Prozent Zoom und ausschließlich per Tastatur bedienen. Sichtbarer Fokus, ausreichend getrennte Touch-Ziele, keine abgeschnittenen Aktionen und kein seitlicher Seitenüberlauf; breite Tabellen scrollen im eigenen Bereich. Mit Standardtheme und dem eingesetzten Theme vergleichen. Automatisierte Ergebnisse stehen in verification.md und ersetzen die hier weiterhin offene manuelle Abnahme nicht.

### A – Navigation und Hilfe (UI-64/UI-65)

| Fall | Rolle / Handlung | Erwartung | Ergebnis |
|---|---|---|---|
| A01 | Administration: Emails und cor-mgmt Tools aufklappen | Zwei getrennte Hauptmenüs, Tools direkt darunter; Statistik unter Tools, Vorlagen/Kampagnen/Queue unter Emails | Offen |
| A02 | Jede Unterseite über Menü und altes Lesezeichen öffnen | Richtige Seite, aktives Menü, CSS und Funktionen; keine falschen wp-admin-Pfadlinks | Offen |
| A03 | Organisation mit nur eigenem Event; fremde Event-ID einsetzen | Nur erlaubte Objekte/Seiten, keine Daten oder Aktion durch neues Menü freigegeben | Offen |
| A04 | Jede Fachseite sowie Detail-/Bearbeitungsansicht: Einführung und Hilfe öffnen | Zweck, Bedienfolge und Grenzen passen; rechte WordPress-Hilfe sichtbar | Offen |
| A05 | Gast / ausgeloggter Direktaufruf auf Backendwerkzeuge | Login bzw. verweigerter Zugriff, keine vertraulichen Inhalte | Offen |

### B – Event, Route, Etappe und Seiten (UI-01–UI-15/UI-39/UI-43/UI-47)

| Fall | Rolle / Handlung | Erwartung | Ergebnis |
|---|---|---|---|
| B01 | Neues Event erstellen; Informations- und Nachrichtentexte öffnen | DE-/EN-Standards sofort als bearbeitbare gespeicherte Werte; Profilfragen nicht erfunden | Offen |
| B02 | Text ändern, einen bewusst leeren, speichern/neuladen; danach Texte aus anderem Event übernehmen | Änderung/Leeren bleibt; Übernahme nur ausdrücklich und am ausgewählten Event | Offen |
| B03 | Vorhandenes Event öffnen; danach neues Event öffnen | Bestehende Einstellungsbereiche geschlossen, bei Neuanlage geöffnet | Offen |
| B04 | Event-/Routenlogo und Team-/Owner-Bild wählen, ersetzen, entfernen | WordPress-Mediathek, Vorschau, korrektes Speichern; andere Links keine Bildauswahl | Offen |
| B05 | Ohne Uploadrecht Bildfeld bedienen; vorhandene historische URL unverändert speichern | Keine unerlaubte Mediathek-/Uploadaktion; bestehende Referenz bleibt erhalten | Offen |
| B06 | Farbwähler und HEX-Eingabe per Maus/Tastatur benutzen; ungültigen Wert senden | Vorschau/HEX konsistent, vorhandene Farbe erhalten, ungültige neue Farbe abgelehnt | Offen |
| B07 | Neue Etappe, Länder nach deutschem/englischem Namen und Code suchen | DE vorausgewählt, Suchauswahl mit Namen und Code, verständliche Beschreibung | Offen |
| B08 | Bestehende Etappe mit unbekanntem/leeren Ländercode öffnen; anderen Feldfehler provozieren | Bestehender bzw. eingereichter Wert bleibt, keine stille Ersetzung durch DE | Offen |
| B09 | Alle acht Seitenrollen als Entwurf erstellen und passende Seite suchen/zuordnen | CMS-Titel mit Eventname; keine Duplikate bei Wiederholung; vorhandene URL/Titel erhalten | Offen |
| B10 | Jede Seitenrolle als Gast und Mitglied ohne Daten öffnen | Eventname plus passende zweite Überschrift und hilfreicher Inhalt; kein leerer weißer Bereich | Offen |
| B11 | Phase aus Eventzeile ändern; zweite geöffnete Ansicht mit alter Revision speichern | Nur Phase geändert, veralteter Stand abgelehnt; kein Überschreiben anderer Eventeinstellungen | Offen |
| B12 | Spenden und Ticker-Eingabe/-Anzeige einzeln aus Eventzeile schalten | Richtige einzelne Funktion, Erfolg/Fehler sichtbar, Rechte/Phase eingehalten | Offen |
| B13 | Archiviertes Event öffnen und Inline-/manipulierten Phasenwechsel versuchen | Kein freies Entsperren oder Ändern eingefrorener Daten | Offen |

### C – Tabellen und Börse (UI-10/UI-11/UI-13/UI-17/UI-33/UI-63/UI-67)

| Fall | Rolle / Handlung | Erwartung | Ergebnis |
|---|---|---|---|
| C01 | Event-, Routen-, Etappen-, Team-, Teilnehmer-, Spenden- und unterstützte Legacylisten aufrufen | Lesbare Namen, klare Filterabstände, lange Texte ohne überlagerte Aktionen | Offen |
| C02 | Routen auswählen; obere und untere Sammelaktion getrennt ausführen | Auswahl direkt nach ID; beide Aktionen verwenden dieselben Zeilen und Rechte | Offen |
| C03 | Andere Tabellen mit vorhandener Sammelaktion oben/unten bedienen | Gleiche Aktionen, keine Verwechslung der beiden Auswahlfelder; kein zusätzliches Löschrecht | Offen |
| C04 | Teilnehmer nach Payment und Waiver jeweils auf-/absteigend sortieren | Getrennte Spalten mit passendem Wert und reproduzierbarer Sortierung | Offen |
| C05 | Breite Tabelle bei 320/375 Pixeln und Tastaturfokus bedienen | Tabelle selbst seitlich scrollbar; Aktionen erreichbar, übrige Seite läuft nicht über | Offen |
| C06 | Börse mit vollständigem Namen, Displayname und gelöschtem Konto | Verständliche Zuordnung wie vorne; Datum/Uhrzeit ohne Sekunden; kein bloßes User-ID-Label | Offen |
| C07 | Börsentext länger als 50 Zeichen, Umlaute und HTML | Einzeiliger sicherer Auszug mit höchstens 50 Textzeichen plus Kürzung, vollständiger Text im Detail | Offen |
| C08 | Börse bearbeiten/löschen, neu laden; gleichzeitige Bearbeitung testen | Erfolg sichtbar, Änderung dauerhaft, veraltete Revision geschützt | Offen |

### D – Dashboard und Darstellung (UI-05–UI-08/UI-16/UI-18–UI-23/UI-29/UI-59)

| Fall | Rolle / Handlung | Erwartung | Ergebnis |
|---|---|---|---|
| D01 | Dashboard als Gast; dann als Teammitglied öffnen | Immer Eventname und Team Dashboard; Gast ohne persönliche/teaminterne Daten | Offen |
| D02 | Desktop und Smartphone; eigenes Profil öffnen | Team links/Homework rechts, mobil untereinander; persönliches Profil darunter aufklappbar | Offen |
| D03 | Teamprofil mit Umlauten gültig/ungültig speichern und neu laden; Konto ist auch Mitglied eines alten Archivs | Klare Erfolg-/Fehlerrückmeldung; Umlaute bleiben erhalten; kein falscher Konflikt bei alter Kodierung; altes Archiv blockiert keine aktuelle Änderung und bleibt eingefroren | Offen |
| D04 | Erfolgshinweis und längere Verarbeitung ansehen | Kein unnötiger Absatzleerraum; Ladeanzeige über Inhaltsbreite, beendet sich nach Abschluss | Offen |
| D05 | Teamprofil aus Übersicht öffnen und zurückkehren | Kontextbezogene zweite Überschrift; nachvollziehbare Größenhierarchie statt Übersicht/Profil-Doppelüberschrift | Offen |
| D06 | Event ohne konfigurierte Teamfragen; danach vorhandene Altantwort ohne Frage öffnen | Keine nummerierten leeren Zusatzfelder; bestehende Antwort verständlich beschriftet und beim Speichern anderer Felder erhalten | Offen |

### E – Einladungen (UI-21/UI-22/UI-30/UI-31/UI-35)

| Fall | Rolle / Handlung | Erwartung | Ergebnis |
|---|---|---|---|
| E01 | Eine/mehrere gültige Adressen einladen; erneut dieselbe Adresse | Neue Einladung bzw. verständlicher Bereits-offen-Hinweis, keine Dublette | Offen |
| E02 | Resend und Revoke einer offenen Einladung | Nebeneinander erreichbare Aktionen; Resend nachvollziehbar vorbereitet, Revoke entfernt offene Einladung | Offen |
| E03 | Passender Empfänger öffnet Einladung ohne Vor-/Nachnamen | Gezielte Namensfelder; keine Annahme mit fehlendem Namen; nach Korrektur Mitgliedschaft möglich | Offen |
| E04 | Bereits vollständige Namen; Einladung annehmen | Kein unnötiges vollständiges Profilformular; erfolgreicher Teambeitritt genau einmal | Offen |
| E05 | Noch offene Einladung bei vollem Team öffnen | Sofort verständlicher Hinweis, keine erst nach Accept sichtbare Platzfehlermeldung | Offen |
| E06 | Noch offene Einladung bei geschlossener Anmeldung öffnen | Hervorgehobener Phasenhinweis ohne initialen technischen Fehler oder Annahmebutton | Offen |
| E07 | Falsches Konto / Gast / widerrufener oder verbrauchter Link | Passende Anmeldung bzw. sichere Ablehnung; keine fremden Teamdetails; kein erneuter Beitritt | Offen |
| E08 | Zwei Tabs beanspruchen letzten Platz; Phase zwischen Öffnen und Annahme wechseln | Letzte serverseitige Prüfung verhindert Überbelegung/Phasenumgehung; abgelehnte Einladung nicht verbraucht | Offen |
| E09 | Dashboard ohne Einladung bei Anmeldung geschlossen öffnen | Offene Adressen und Einladungsaktionen fehlen; ein verständlicher Hinweis genügt | Offen |

### F – Homework, Mitgliedschaft und Phasen (UI-32/UI-34/UI-38/UI-42/UI-46)

| Fall | Rolle / Handlung | Erwartung | Ergebnis |
|---|---|---|---|
| F01 | Team mit zwei und drei Personen, unterschiedliche Voraussetzungen | Jede Person eindeutig benannt, eigener Status pro Anforderung statt eines mehrdeutigen teammate-Sammelwerts | Offen |
| F02 | Profile vervollständigen; Fee und Waiver bestätigen | Betroffener Status aktualisiert, vollständiges Team darf verfügbare Route wählen | Offen |
| F03 | Bestätigung einzeln zurücknehmen und erneut setzen | Vollständigkeit/Route folgen den bestehenden Regeln; nur betroffene Person erhält passenden neuen Nachrichtentyp | Offen |
| F04 | Gleichlautende Bestätigung wiederholen | Keine zusätzliche Bestätigungs-/Rücknahmemail ohne Zustandsänderung | Offen |
| F05 | Spenden aus/ein, Owner-/Sponsormodus wechseln; Rennstart | Homework-Spendenhinweise nur zur tatsächlich aktivierten Funktion; nach Start für geeignete Teams weiter vorhanden | Offen |
| F06 | Phase 2: Teamname, Einladung, Beschreibung und Team verlassen ansehen | Gesperrte/erlaubte Aktionen entsprechend Phase; erlaubte Beschreibung nach Neuladen erhalten | Offen |
| F07 | Phase zurücksetzen und dadurch Route verlieren; Rangliste öffnen | Keine Ranglistenteilnahme ohne gültige Route; keine Leser-Nebenwirkung, die das Team wieder zuordnet | Offen |

### G – Vorlagen, Kampagnen und Phasenmails (UI-24–UI-29/UI-34/UI-36/UI-37/UI-63)

| Fall | Rolle / Handlung | Erwartung | Ergebnis |
|---|---|---|---|
| G01 | Eventvorlage/Aktion/Sprache wählen, langsam laden lassen | Intuitive direkte Anzeige, sichtbarer Ladezustand, keine alte Vorlage als vermeintlich neue speichern | Offen |
| G02 | Fehlende Defaults ergänzen; bestehende individuelle Vorlage vorher ändern | Fehlende DE-/EN-Vorlagen ergänzt, individuelle Vorlage nicht überschrieben; keine historischen Zahlungsaktionen reaktiviert | Offen |
| G03 | Vorlage aus anderem Event nach Vorschau übernehmen; Sprache wechseln | Nur gewünschte Konfiguration ersetzt, Platzhalter erklärt, keine Mail allein durch Speichern | Offen |
| G04 | Manuelle Empfänger: Event, optional Team, Suche, Sprache | Nur passende Auswahl; Wechsel des Events entfernt unpassende Teamselektion | Offen |
| G05 | Kampagne Preview, schrittweise Vorbereitung, Freigabe und Wiederholung | Verständliche Navigation/Status; Vorschau sendet nichts; keine zusätzlichen Nachrichten bei gleicher Vorbereitung | Offen |
| G06 | Anmeldeschluss mit unvollständigem Team ausreichender/zu geringer Mitgliederzahl | Zwei passende eingefrorene Gruppen; Restaufgaben beschreiben nur die eigene Person, nicht private Angaben anderer | Offen |
| G07 | Anmeldeschluss vorbereiten, wieder öffnen/schließen, nochmals vorbereiten | Erste erfasste Zielgruppe bleibt; stabile Schlüssel verhindern doppelte Phasenmails | Offen |
| G08 | Rennstart mit vollständigem Team mit/ohne Route sowie unvollständigem Team | Drei unterschiedliche passende Gruppen; keine falsche Startzusage ohne gültige Route | Offen |
| G09 | Phasenvorschau prüfen, bestätigen und Schritte fortsetzen | Nachrichten werden kontrolliert vorbereitet; fehlende Sprache/Vorlage als Problem statt stiller Standardersetzung | Offen |
| G10 | Versand deaktiviert; Queue/Kampagne freigeben versuchen | Keine echte Zustellung, Status behauptet keinen Versand; tatsächlichen Anbieter-End-to-End-Test gesondert planen | Offen |

### H – Wertung und Ergebniseingabe (UI-40/UI-45–UI-49)

| Fall | Rolle / Handlung | Erwartung | Ergebnis |
|---|---|---|---|
| H01 | Zulässige Eventwertung aktivieren | Eindeutiger grüner Erfolg und bleibender Zustand; bei Wiederholung keine unbemerkte neue Wertung | Offen |
| H02 | Ergebniseingabeseite aus Eventeinrichtung erzeugen/aufrufen | Korrektes Event, Route-/Etappenauswahl; Gast oder fremdes Route-Konto ohne Schreibrecht | Offen |
| H03 | Route mit einem, drei und mehr als zwölf geeigneten Teams | Auswahl bis zur Zahl geeigneter Teams; Platz 12 ergibt einen, ab Platz 13 null Platzierungspunkte; bestehende Boni bleiben erhalten; regulärer Platz 99 und Disqualifikation unterscheiden sich | Offen |
| H04 | Ergebnis speichern, Rangliste ansehen, ausdrücklich korrigieren | Abschlussansicht statt sofort erneutem offenen Formular; gespeicherte Platzierung/Punkte nachvollziehbar | Offen |
| H05 | Veraltete Revision, falsche Route/Etappe und manipulierte Platzierung senden | Ablehnung ohne Teiländerung oder fremdes Ergebnis | Offen |
| H06 | Alle Routen/eine Route, Gleichstände und mehrere Etappen | Passende Gesamt-/Routenplätze, Teamlinks; aktive unzugeordnete Teams fehlen | Offen |
| H07 | 320 Pixel, 200 Prozent Zoom, Tastatur im Ranglistenbereich | Alle Etappen per seitlichem Scrollen erreichbar, Kopf lesbar, keine abgeschnittenen Seitenaktionen | Offen |

### I – Ticker und Medien (UI-44/UI-50–UI-57)

| Fall | Rolle / Handlung | Erwartung | Ergebnis |
|---|---|---|---|
| I01 | Dashboard/Teamprofil als eigenes Mitglied, Gast und fremdes Mitglied | Passender Schreiblink nur bei Berechtigung und Freigabe; keine fremden Teambeiträge | Offen |
| I02 | Nachrichtentypen nacheinander öffnen, zurückwechseln | Passende Felder pro Zweck; klare Navigation, kein Typ mit widersprüchlich sichtbaren Eingaben | Offen |
| I03 | Text senden; Erfolg, Feed und Kommentar ansehen | Eigene Bestätigung, Beitrag genau einmal, Kommentar eindeutig unter Elternbeitrag | Offen |
| I04 | Großes zulässiges JPEG/PNG wählen | Vorbereitung und Uploadfortschritt sichtbar, Vorschau, Send erst nach Upload; kein doppelter Dateiupload | Offen |
| I05 | GIF/WebP, falsche Datei, über Limit, fehlgeschlagener Upload | Unterstützte Originaltypen erhalten; wirksame Grenze erklärt; Fehler konkret, erneut bedienbar | Offen |
| I06 | Bild senden; auf Bestätigung um 90/180/270 Grad drehen | Rotation nur in passendem Abschlussablauf; separate Kopie, Original unverändert | Offen |
| I07 | Standort erlauben, verweigern, Zeitüberschreitung und nicht unterstützten Browser simulieren | Aktiver Button, sichtbares Warten, passende Rückmeldung und manuelle Eingabe möglich | Offen |
| I08 | Standortbeitrag im Ticker und oberen Teamkartenbereich | Oben nur Karteninhalt/Marker; Beitrag nicht noch einmal vollständig kopiert | Offen |
| I09 | Karten-/Videoeinbettung vor und nach ausdrücklichem Laden | Vorher keine bewusste Einbettungsfreigabe umgangen; danach passende Karte/Video; externer Ersatzlink verfügbar | Offen |
| I10 | JavaScript deaktivieren bzw. Kartenbibliothek blockieren | Verfügbare native Formulare/Links nutzbar; kein still wirkungsloser funktionsfähiger Button | Offen |
| I11 | Feed mit Text, Bild, Standort, Video und mehreren Kommentaren gegen Originalvorlage vergleichen | Referenzaufbau, Routenlogo, Köpfe, Nachrichtengestaltung und Kommentarhierarchie wiedererkennbar; mobil lesbar | Offen |
| I12 | Ticker moderieren/verbergen, dann Gast-/Archivansicht prüfen | Berechtigter Writer und Revision; verborgene Inhalte nicht öffentlich, Original nicht gelöscht | Offen |

### J – Teams, Spenden und öffentliche Profile (UI-41/UI-58–UI-62/UI-69)

| Fall | Rolle / Handlung | Erwartung | Ergebnis |
|---|---|---|---|
| J01 | Teamraster mit wenigen/vielen Teams, langen Namen, fehlendem Bild | Responsives Mosaik, keine rohen CSS-Texte/defekten Bildsymbole, sinnvoller Ersatz | Offen |
| J02 | Route filtern, Teamnamen suchen, nach Name/Punkten/Route sortieren, kein Treffer | Passende Ergebnisse/Leerhinweis; fremde Events nicht eingemischt; Profilsprung eindeutig | Offen |
| J03 | Profil mit Fragen, Auswahlantwort, Ziel und öffentlichen Unterstützern | Antworttext statt Auswahlziffer; freigegebene Beträge/Bilder/Links, keine vertraulichen Daten | Offen |
| J04 | Spenden aktivieren ohne veröffentlichte passende Formularseite oder Betterplace-Eventadresse | Aktivierung abgelehnt; keine scheinbar funktionierenden Spendenbuttons | Offen |
| J05 | Vollständig eingerichtetes Event aktivieren, danach Seite entfernen/unveröffentlichen | Neue Aufrufe zeigen keinen kaputten Spendenlink; vorhandene Daten bleiben erhalten | Offen |
| J06 | Kommentar-Referenzweg ausschließlich mit synthetischen Nachweisen prüfen | Zuordnung, ungültige Referenz und doppelte Spendenkennung korrekt; keine echten Zahlungen ausgelöst | Offen |
| J07 | Client-API/Callback und Umschaltung auf Backup | Erst nach zugesagtem Vertrag/Zugang prüfbar; derzeit ausdrücklich blockiert und nicht als nutzbar angeboten | Extern offen |

### K – Eventarchivierung und eingefrorene Ansichten (UI-68–UI-70)

| Fall | Rolle / Handlung | Erwartung | Ergebnis |
|---|---|---|---|
| K01 | Phase 3: Archive event in Eventzeile öffnen | Direkt passender Eventbereich, keine manuelle Event-/Lauf-ID-Eingabe | Offen |
| K02 | Ohne Bestätigung, mit falscher Revision oder fremdem Event starten | Kein Lauf und keine Phasenänderung | Offen |
| K03 | Bestätigt archivieren, Fortschritt abwarten, Seite währenddessen schließen und erneut öffnen | Begrenzte Schritte, fortsetzbarer Zustand, sichtbarer Erfolg statt endlosem Spinner | Offen |
| K04 | Kopie/Verifikation absichtlich unterbrechen oder Fehler simulieren | Kein vorzeitiges Phase 4; Originale erhalten; kontrollierte Fortsetzung oder klarer Stopp | Offen |
| K05 | Nach Erfolg erneut abschließen; Live-Quellwerte im gesonderten Test ändern | Keine zweite abweichende Veröffentlichung; eingefrorene öffentliche Inhalte bleiben gleich | Offen |
| K06 | Teamraster/-profil, Rangliste mit Routenfilter und Ticker mit Kommentaren live/archiviert vergleichen | Gemeinsamer Aufbau, eingefrorene Daten/Medien; Archiv ohne Eingaben, Schreiblinks oder neue Spendenaktion | Offen |
| K07 | Bekanntes Standardbild sowie leere/defekte/auswärtige Bildreferenz archivieren | Standard-PNG gesichert; ungültige Referenz nicht geladen; nach Verifikation Bericht mit Referenzanzahl und betroffenen Bereichen; Veröffentlichung pausiert bis zur zusätzlichen ausdrücklichen Bestätigung von Ersatzbildern | Offen |
| K08 | Bereits versiegeltes Archiv mit unverfügbaren Medien öffnen | Kein stilles Nachladen/Reparieren aus Live-Bestand, keine Änderung des Snapshots | Offen |
| K09 | Archivierte Event-/Team-/Ticker-Schreibendpunkte direkt ansprechen | Autorisierung/Phasenschutz auch serverseitig, keine Änderung durch versteckte Formulare | Offen |

### L – Einmaliger eigener Bestandsumstieg (UI-66)

Nur an ausdrücklich gesichertem, getrenntem Abnahmebestand ausführen. Die Häkchen bestätigen tatsächlich erledigte Voraussetzungen; sie erstellen keine Sicherung und halten keine fremden Skripte an.

| Fall | Rolle / Handlung | Erwartung | Ergebnis |
|---|---|---|---|
| L01 | Frische Installation ohne Altbestand öffnen | Normale Installation, kein unnötiger 1.x-Umstellungsassistent | Offen |
| L02 | Bestehende Installation: Systemstatus und lesende Vorprüfung | Klare Ausgangslage/Blocker, keine Schreibkonvertierung durch Vorschau | Offen |
| L03 | Ohne aktuelle Sicherung, Wiederherstellungstest oder externe Schreibpause starten | Start nicht möglich, Voraussetzungen konkret genannt | Offen |
| L04 | Mit erfüllten Voraussetzungen starten; Seitenwechsel und Wiederaufnahme | Gespeicherter Fortschritt, begrenzte Schritte, kooperierende Writer gesperrt | Offen |
| L05 | Erforderliche Tabellen umstellen und vorher/nachher Inhalte vergleichen | Gleiche Datenbank, nur erforderliche Tabellenengine geändert; IDs/Inhalte/Indizes/Originale erhalten | Offen |
| L06 | Historische Archive, Tickerübernahme und Shadow-/Cutover-Prüfung | Wiederholbar geprüfte Komponenten; problematischer Bestand stoppt, keine automatische Löschung | Offen |
| L07 | Vorbereitung beendet, Aktivierung noch nicht bestätigt | Verständlicher Prüfbericht einschließlich nicht verfügbarer Bilder; eigene Aktivierungsbestätigung; keine automatische finale Aktivierung | Offen |
| L08 | Aktivierung gesondert bestätigen, fertigstellen, neu laden | Grüner Abschluss, Bericht; kein erneuter Start im Normalbetrieb | Offen |
| L09 | Fachliche Stichproben nach Aktivierung: Teams, Ergebnisse, Börse, Ticker und Archiv | IDs/Verknüpfungen/historische Summen bleiben erhalten, zulässige neue Änderungen funktionieren | Offen |
| L10 | Wiederherstellung nach simuliertem Abbruch an der gesonderten Sicherung üben | Dokumentierter betrieblicher Wiederherstellungsweg; nicht allein aus erfolgreicher Codeprüfung ableiten | Offen |

## Abschlusskriterien

- Alle für den Betrieb benötigten manuellen Fälle mit Ergebnis belegt; Abweichungen separat erfasst. Kein automatischer Grünstatus aus einer alten Benutzerbestätigung.
- Automatisierte Befunde mit Versionsmatrix und Grenzen in verification.md dokumentiert; fehlende Läufe ausdrücklich benannt.
- Referenzlayout im eingesetzten Theme und Standardtheme verglichen; mobile Hauptabläufe auf einem realen Gerät geprüft.
- Betterplace-Clientzugang und tatsächliche Zustellung bleiben eigene offene Voraussetzungen. Bis dahin wird der bestehende Kommentarcode-Weg genutzt. Die Wertung ab Platz 13 ist fachlich freigegeben und umgesetzt.
- Erst danach fachliche Release-/Betriebsfreigabe. Kein Commit, Deployment oder Bestandsumstieg durch diese Liste autorisiert.
