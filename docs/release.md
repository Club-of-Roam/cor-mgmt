# Veröffentlichung und Wiederherstellung

Versions- und Veröffentlichungsplan (Benutzervorgabe 2026-12-04): Der geplante Umbau einschließlich des einmaligen geführten Bestandsumstiegs UI-66 gehört vollständig zum Ziel cor-mgmt 2.0. Bereits 2.0 muss als vollständiges WordPress-Plugin per ZIP neu installierbar und ohne Altbestand nutzbar sein; Installierbarkeit wird nicht auf 3.0 verschoben. 2.0 dient zunächst dem eigenen Betrieb und dem einmaligen Übergang des vorhandenen 1.x-Bestands. Öffentliche Veröffentlichung ist optional und frühestens als 3.0 vorgesehen. Für externe Nutzer einer möglichen öffentlichen 3.0 sind Neuinstallationen maßgeblich; ein allgemeiner Upgrade-/Migrationsweg fremder 1.x-Installationen auf 2.0 oder 3.0 wird nicht entwickelt oder zugesagt. Eigener übernommener Bestand, historische Daten und Wiederherstellungsinformationen bleiben erhalten. Daraus folgt keine Entscheidung über spätere reguläre Updates von 2.x auf 3.x. Einmalige Umstellungsoberfläche nach verifiziertem Abschluss aus dem Normalbetrieb nehmen; wiederkehrende Eventeinrichtung und Rennarchivierung bleiben reguläre Funktionen. Planung, keine bereits erreichte Releasefreigabe; Pluginheader und Speicher-/Migrationsversionen unverändert.

Checkliste für Block 10; noch kein Release oder Deployment freigegeben.

Aktueller technischer Stand, ausgeführte Übernahme-/Wiederherstellungsprobe, gemeinsame Abnahmeliste und ausdrücklich offene Releaseblocker: [Block 10](block-10-acceptance.md). [Aktive Fachumschaltung und Archiv](block-10-archive.md) sind implementiert; ihre technische Prüfung ersetzt weder die frische Produktionskopie noch die vollständige fachliche und visuelle Freigabe.

## Vorbedingungen

Alle erforderlichen Blöcke und Zahlungsentscheidung abgeschlossen. Erst dann Versionsheader 2.0.0/Requires PHP >= 8.2 setzen. Unterstützte WordPress-Version anhand Tests deklarieren. Reproduzierbares Paket ohne Dumps, private Daten, Tests und Entwicklungsabhängigkeiten; benötigte Runtime-Abhängigkeiten/Autoloader einschließen.

Die jeweils neueste stabile PHP-Version ist das Releaseziel; PHP 8.2 bleibt mit allen Funktionen unterstützt. Freigabe nur mit erfolgreichen Prüfungen über die vollständige Zielmatrix aus masterplan.md und vollständiger Paketabnahme mindestens auf PHP 8.2 und der neuesten stabilen Version. Neue Laufzeitabhängigkeiten dürfen die Mindestversion nicht erhöhen. Zielversion vor jeder Veröffentlichung erneut prüfen; Beta-/RC-Versionen ersetzen keine stabile Abnahme.

CI, Bestandsmigration, Referenzfälle, Theme-/cor-ticker-Verträge und Medien prüfen. Die gesamte aktive Website auf PHP >= 8.2 prüfen; Plugin-Kompatibilität allein genügt nicht zum Umschalten.

Vor Release zusätzlich alle Fälle des [Installationsvertrags](installation.md) am fertigen ZIP bestehen: frisches WordPress mit Standardtheme ohne zusätzliche Fachplugins, keine Buildwerkzeuge am Ziel, Einrichtung und gesamter Plugin-Lebenszyklus.

## Probe und Wechsel

1. Frische Produktionskopie isolieren; Mail/Jobs/produktive Schnittstellen vor erstem Aufruf blockieren.
2. Vorprüfung/Probelauf, Abweichungen klassifizieren.
3. Migration und vollständige Daten-/Funktionsvergleiche, Abbruch/Wiederaufnahme prüfen.
4. Wiederherstellung von Code UND Daten nachweisen. DDL nicht als transaktional rückrollbar voraussetzen.
5. Wartungsfenster, Schreibzugriffe und externe Eingänge kontrolliert pausieren; finale Sicherung, Paket und Migration anwenden.
6. Startseite, Historie, Login, Admin, Teams, Ergebnisse, Medien und Ticker prüfen. Dienste erst nach erfüllten Kriterien aktivieren.

## Beobachtung und Rückweg

PHP-/Apache-Fehler, Migration, Zahlungen, Versandfehler und Gateway-Wiederholungen beobachten. Keine Tokens, Kontodaten oder vollständigen privaten Payloads loggen.

Vor neuen Schreibvorgängen definieren und testen: Rückweg nur während Wartung oder geprüfte Übernahme neuer Daten? Keine alte Sicherung über neue produktive Änderungen spielen. Verantwortliche, Trigger, Zeitgrenze und Sicherungsort vor tatsächlichem Wechsel konkret eintragen.

## Teilnahmejournal im Rückweg

Seit Block 5 gehören Tokenverbrauch/-widerruf und Mitgliedschaftshistorie zur Sicherung und zum Wiederherstellungsvergleich. Eine Rückkehr zu früheren Plugin-Writern darf diese Informationen nicht ignorieren und dadurch verbrauchte Einladungen erneut nutzbar machen. Neue Anmeldungen, Profiländerungen und Historieneinträge nach der Sicherung müssen im kontrollierten Rückweg berücksichtigt werden. Keine parallele Ausführung alter und neuer Writer. Der vollständige Rückweg bleibt Bestandteil der Releaseabnahme.
