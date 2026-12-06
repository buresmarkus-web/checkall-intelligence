# Deploy auf World4You (ohne Cron)

Eigene Zugangsdaten nur für dieses Projekt, nichts von der Transportbörse mitverwenden.

## GitHub-Secrets (Repo → Settings → Secrets and variables → Actions → Environment `production`)
| Name | Inhalt |
|---|---|
| `SSH_HOST` | Servername laut World4You |
| `SSH_PORT` | SSH-Port (meist 22) |
| `SSH_USER` | SSH-Benutzer |
| `SSH_PRIVATE_KEY` | Privater Schlüssel (nur für dieses Projekt) |
| `SSH_KNOWN_HOSTS` | Ausgabe von `ssh-keyscan -p <Port> <Host>` |
| `DEPLOY_PATH` | Zielordner auf dem Server (Projektwurzel; Webroot muss auf `public/` zeigen) |

## Auf dem Server einmalig
- `.env` im Projektordner anlegen (aus `.env.example`), mit `APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`, Datenbankdaten. Die `.env` wird nie vom Deploy überschrieben.
- Domain checkall.at: Dokumentenstamm auf `<DEPLOY_PATH>/public` stellen.
- PHP für die Domain auf 8.3 oder 8.4.

## Geplante Jobs
Kein Cron beim Hosting → GitHub-Actions-Workflow mit `schedule:` ruft per SSH `php artisan <befehl>` auf (folgt mit den ersten Collectors).
