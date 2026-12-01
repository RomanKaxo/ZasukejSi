# Fronta úloh a plánovač (provoz)

Doplněno po auditu 1. 12. 2026 (nález Z3). Bez těchto dvou služeb web běží,
ale **nevzniknou náhledy fotek** (generují se ve frontě) a **prošlá
předplatná zůstanou aktivní** (ukončuje je plánovač).

## Co musí na serveru běžet

| Služba | Proč | Soubor |
|---|---|---|
| Worker fronty (`php artisan queue:work`) | náhledy fotek, e-maily, scraper | `deploy/systemd/zasukejsi-queue.service` nebo `deploy/supervisor/zasukejsi-worker.conf` |
| Cron plánovače (`php artisan schedule:run` každou minutu) | `subscriptions:lifecycle` 03:10, `scrape:due` každou hodinu, `scrape:prune` týdně, `scrape:verify` 04:20, `notifications:archive` 04:50 | `deploy/cron/zasukejsi.cron` |

`.env`: `QUEUE_CONNECTION=database` (tabulka `jobs` je v migracích).

## Instalace (jednou, jako root)

```bash
cp deploy/systemd/zasukejsi-queue.service /etc/systemd/system/
# upravit WorkingDirectory / User
systemctl daemon-reload
systemctl enable --now zasukejsi-queue

crontab -u www-data -e   # vložit řádek z deploy/cron/zasukejsi.cron
```

Nebo místo systemd Supervisor: `deploy/supervisor/zasukejsi-worker.conf`.

## Kontrola

```bash
systemctl status zasukejsi-queue      # active (running)
crontab -u www-data -l | grep schedule:run
php artisan schedule:list             # 5 úloh a čas dalšího běhu
php artisan queue:failed              # nevyřízené chyby
```

`deploy.sh` po každém nasazení restartuje worker (`queue:restart`) a vypíše
varování, když worker nebo cron chybí. Sám je neinstaluje – vyžaduje to
práva roota. S `INSTALL_SERVICES=1` je nainstaluje (sudo, systemd).
