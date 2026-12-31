# Stand der Bereitstellung

- **Datum:** 2026-12-31
- **Anwendung:** PR #3 wurde in den Entwicklungsbranch und PR #1 nach `main` gemergt.
- **Tests:** Der zuvor in GitHub Actions geprüfte Anwendungsstand und der Merge-Commit des Entwicklungsbranches haben denselben Dateibaum. Lokal bestanden 527 PHP-Assertions, Frontend- und Dokumentationstests sowie die ZIP-Integritätsprüfung.
- **CI:** Die nach dem Merge gestarteten GitHub-Actions-Läufe meldeten `failure` beziehungsweise `action_required`. Die untersuchten Läufe führten keine Jobs aus; die Ursache ist nicht bestätigt.
- **Pages:** Das automatische Einrichten von `main` und `/docs` wurde mit HTTP 403 (`Resource not accessible by integration`) abgelehnt. Eine erfolgreiche Veröffentlichung ist nicht nachgewiesen.
- **Backend:** Kein Server-Upload oder Test auf dem vorgesehenen Hosting nachgewiesen. Ein Sicherheitsrisiko kann nicht pauschal ausgeschlossen werden; private Dateien und Datenbank gehören außerhalb des Webroots.
- **Offen:** Pages einrichten und Veröffentlichung prüfen; Hosting, API/CORS/CSP, Last mit 30 Mitspielenden und Spielleitung sowie Tastatur- und Screenreader-Bedienung prüfen. Bis dahin keine Produktivfreigabe.

Die maschinenlesbare Fassung liegt in [2026-12-31-bereitstellung.json](2026-12-31-bereitstellung.json).
