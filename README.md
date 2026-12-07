# UniFi Network Connector 0.1

IP-Symcon-Modul für die lokale UniFi Network Integration API. Autor ist Matthias Vogel.

## Einrichtung

1. Das Repository in der IP-Symcon-Modulverwaltung hinzufügen. Bei einem privaten Repository kann ein Arbeitsstand mit GitHub-Zugriff lokal installiert werden.
2. In UniFi Network unter **Einstellungen → Integrationen** einen API-Schlüssel für die lokale Integration erzeugen.
3. Eine Instanz **Network API Verbindung** erstellen. Die HTTPS-Adresse der UniFi-Konsole und den Schlüssel eintragen und die Änderungen übernehmen. Symcon muss der Zertifikatskette vertrauen und der Name in der URL muss zum Zertifikat passen.
4. Über **Sites anzeigen** die Site-ID ermitteln, eintragen und speichern. Bei genau einer Site wird sie automatisch verwendet.
5. Die benötigten Instanzen erstellen und dieselbe Network API Verbindung auswählen.

Vorausgesetzt wird IP-Symcon 9.0 mit PHP-cURL sowie eine UniFi-Konsole, die die lokale Network Integration API für die verwendete Funktion anbietet. Die API-Verträge wurden gegen die [Network-Dokumentation 11.1.61](https://developer.ui.com/network/v11.1.61/gettingstarted) geprüft.

## Lokales oder selbst signiertes Zertifikat

Als HTTPS-Adresse einen Namen aus dem Zertifikat verwenden, beispielsweise `https://unifi.local`. Ist der Name vom Symcon-Server aus nicht auflösbar, die Adresse der Konsole zusätzlich unter **Lokale IPv4-Adresse** eintragen. Im Feld **TLS-Vertrauenszertifikat** das öffentliche, aus einer vertrauenswürdigen Quelle bezogene Zertifikat im PEM-Format hinterlegen. Bei einer eigenen Zertifizierungsstelle deren CA-Zertifikat verwenden. Zertifikatskette und HTTPS-Name werden weiterhin geprüft.

## Einstellbare Daten

Client, Clientliste und Anwesenheit können nach LAN oder WLAN filtern. Die Client-Instanzen können Netzwerk- und Verbindungsdaten getrennt ausgeben. Die Anwesenheitsinstanz kann die allgemeine boolesche Anwesenheitsvariable optional aktualisieren. Die Hardware-Instanz kann die Übersicht nach Gerätetyp filtern und die Statistik einzeln aktivieren. Der Uplink bietet Schalter für WAN-Liste, Gateway-Statistik und Network-Version.

## Instanzen

| Instanz | Funktion |
| --- | --- |
| Netzwerk Hardware | Adoptierte Geräte oder Details und letzte Statistik eines ausgewählten Geräts |
| Netzwerk Client | Verbindungsstatus und verfügbare Daten zu einer MAC-Adresse |
| Netzwerk Clientliste | Verbundene Clients oder Status einer konfigurierten MAC-Liste |
| Netzwerk Anwesenheit | Anwesenheit und Anzahl verbundener Geräte für konfigurierte MAC-Adressen |
| Netzwerk Uplink | WAN-Schnittstellen und optional die Uplink-Statistik eines Gateways |
| Netzwerk PoE Port | PoE-Stromversorgung eines konfigurierten Switch-Ports kurz unterbrechen |
| Netzwerk Clientsperre | Eine vorbereitete MAC-Sperrregel für einen einzelnen Client aktivieren und deaktivieren |

Die Daten stehen als JSON-Variable zur Verfügung. Client und Anwesenheit bieten zusätzlich direkt nutzbare Symcon-Variablen. Bei einem Abruffehler bleiben die letzten erfolgreichen Daten erhalten. API-Status und Zeitstempel zeigen, ob die Daten aktuell sind. Das Abrufintervall lässt sich pro Instanz wählen.

PoE benötigt die Geräte-UUID und den in der API angegebenen Portindex. Die Clientsperre benötigt die UUID einer bereits vorhandenen MAC-ACL mit Aktion **BLOCK** und genau einer vollständigen Quell-MAC. Die Reichweite ergibt sich aus der Regel und den durchsetzenden Switches. Zum Einrichten und Prüfen der Regel dient UniFi Network.

Die WAN-Liste liefert die konfigurierten Schnittstellen. Die optionale Gateway-Statistik liefert Uplink-Zähler der API. Der Connector stellt daraus keine automatische Aussage über die Internet-Erreichbarkeit, Latenz oder die öffentliche IP zusammen.

Die Instanzen haben eigene Symcon-Modul-IDs und werden separat eingerichtet.
