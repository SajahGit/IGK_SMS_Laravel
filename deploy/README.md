# deploy/

Server-side files for the SOP §27 deployment. Nothing here is loaded by the Laravel app.

| File | Install to | Purpose |
|---|---|---|
| nginx-sms.conf | /etc/nginx/sites-available/sms | HTTPS vhost, 8M upload limit |
| sms-queue.service | /etc/systemd/system/ | queue worker (`--tries=3 --max-time=3600`) |
| sms-cron | `crontab -u www-data` | scheduler every minute + 02:00 backup |
| backup.sh | run by cron | DB dump + storage archive, 14-day retention |

Encrypt and copy backups off-server as described in docs/guides/backup-restore.md.

- **Large Media Chunked Uploads:** Learning Materials uploads slice files >5 MB into 5 MB chunks (`POST /learning-materials/chunks/upload`), staying safely under the 8 MB Nginx `client_max_body_size` limit in `nginx-sms.conf`.
