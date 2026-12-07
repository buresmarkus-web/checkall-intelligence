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
| `DEPLOY_PATH` | `/home/.sites/919/site8354525/web/checkall-intelligence` (muss **in** `web/` liegen: open_basedir erlaubt PHP nur `web/` und `tmp/`) |

## Auf dem Server einmalig
- `.env` im Projektordner anlegen (aus `.env.example`), mit `APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`, Datenbankdaten. Die `.env` wird nie vom Deploy überschrieben.
- Der Deploy kopiert `deploy/root.htaccess` nach `web/.htaccess`; sie leitet alle Aufrufe intern an `checkall-intelligence/public` weiter.
- PHP für die Domain auf 8.3 oder 8.4.

## Geplante Jobs
Kein Cron beim Hosting → GitHub-Actions-Workflow mit `schedule:` ruft per SSH `php artisan <befehl>` auf (folgt mit den ersten Collectors).

## API-Zugänge Dritter
Werden im Admin unter **Datenquellen → Zugang eintragen** hinterlegt (verschlüsselt mit `APP_KEY`, nur schreibend). `APP_KEY` darf nach dem ersten Eintragen nicht mehr geändert werden, sonst müssen die Zugänge neu eingetragen werden.

## Zuverlässiger Datenabruf (zusätzlich zu GitHub Actions)
GitHub führt geplante Läufe bei Last verspätet oder gar nicht aus (beobachtet: 2 Läufe in 10 Stunden). Dann werden amtliche Wetterwarnungen und GDACS „veraltet“. Zwei Maßnahmen:
1. Der Workflow „FreshRadar Datenabruf“ läuft alle 15 Minuten und holt nur fällige Quellen.
2. Ein externer Zeitdienst (z. B. cron-job.org, kostenlos) ruft alle 10 Minuten `https://checkall.at/cron/run` mit dem Header `X-Cron-Token` auf. Der Token steht nur in der `.env` des Servers (`FRESHRADAR_CRON_TOKEN`); ohne Token gibt es die Adresse nicht (404). Der Aufruf arbeitet fällige Quellen innerhalb von 40 Sekunden ab (`freshradar.cron.budget_seconds`), der Rest folgt beim nächsten Aufruf, danach wird neu berechnet.
Frische-Kontrolle: `https://checkall.at/status` (200 = frisch, 503 = Verzug).
