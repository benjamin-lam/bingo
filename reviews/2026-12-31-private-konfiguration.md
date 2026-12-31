# Private PHP-Konfiguration

Das Backend unterstützt alternativ zu Umgebungsvariablen eine PHP-Datei
`private/config.php` neben dem Webroot, wenn die API unter
`httpdocs/bingo/api/index.php` installiert ist. Die Datei wird nur außerhalb
des erkannten Webroots geladen; Umgebungsvariablen haben Vorrang. Die ZIP-Datei
enthält eine Beispielkonfiguration ohne Geheimnisse.

Die PHP-Suite prüft private Konfiguration, CORS, Spielerstellung, fehlerhafte
Konfiguration und eine auf den Webroot zeigende symbolische Verknüpfung. Die
tatsächlichen netcup-Pfade, Berechtigungen und erreichbaren Web-Aliase sind
nicht geprüft. Der Hosting-Lasttest und die Browser-/Screenreader-Prüfung
bleiben offen; eine Produktivfreigabe ist damit nicht erteilt.

Maschinenlesbarer Bericht: [2026-12-31-private-konfiguration.json](2026-12-31-private-konfiguration.json).
