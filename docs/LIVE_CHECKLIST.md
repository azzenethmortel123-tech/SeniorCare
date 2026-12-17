# Live checklist (Hostinger)

What to check after every deploy, and once a week. About 10 minutes.

## 1. Before you deploy (on your computer)

- [ ] `php artisan test`: everything passes.
- [ ] Commit and `git push`.
- [ ] Note whether this update has a **new migration** (a new file in `database/migrations`).

## 2. Deploy (SSH)

```bash
cd ~/osca
git pull
php artisan migrate --force        # only when there is a new migration
php artisan optimize:clear
php artisan config:cache
php artisan view:cache
```

Skip `composer install` unless `composer.json` changed. The `package:discover` / `proc_open` error is harmless.

## 3. Automatic check (SSH)

```bash
php artisan osca:live-check
```

It prints one row per check: **OK**, **WARN** (take a look), **FAIL** (fix now), or **INFO**. Each WARN and FAIL row says what to do. It checks:

| Check | Fails when |
|---|---|
| Deployed commit | (info) shows the commit and branch on the server; compare with `git log -1` on your computer |
| APP_ENV / APP_DEBUG / APP_URL | not `production`, debug is on, or the URL is not `https://` |
| Config and view cache | `config:cache` or `view:cache` was not run |
| bootstrap/cache, storage, public/storage link | folders not writable, or `php artisan storage:link` missing |
| PHP extensions | one of pdo_mysql, mbstring, openssl, fileinfo, curl, zip, dom, xml, gd is off (hPanel → Advanced → PHP Configuration) |
| Database / Database updates | cannot connect, or a migration was not run |
| Email | SMTP is off or has no host |
| Scheduler (cron) | the cron did not run in the last 5 minutes |
| Email queue | an email waited more than 10 minutes, or an email failed in the last 24 hours |
| Last backup | (warning) older than 7 days |
| Errors / Security | (warning) errors logged, accounts locked, or unlock requests waiting in the last 24 hours |
| Maintenance | maintenance mode is on |

Run it again until there is no FAIL. The same checks are on the System Admin's **System Health** page.

> Right after the first deploy of this check, "Scheduler (cron)" shows FAIL until the cron has run once. Wait one minute and run the command again.

## 4. Manual checks (browser, 5 minutes)

Use a phone for at least one of these.

- [ ] Open the site with `https://`. The padlock shows and the page does not blink.
- [ ] **OSCA Head** signs in (PIN). The dashboard and one report open.
- [ ] **Encoder** signs in. Senior records and Service Applications open.
- [ ] **Barangay Admin** signs in. Only its own seniors are listed.
- [ ] **Senior** signs in. Home, Services and My Pension open.
- [ ] Open one uploaded file (an ID or a document). Checks storage and file access.
- [ ] Print or download one PDF (a report or an OSCA ID). Checks dompdf.
- [ ] **System Admin → System Settings → Email → Test Email**: the email arrives.
- [ ] If SMS is on: **System Settings → SMS → test**: the SMS arrives.
- [ ] What you changed in this update works on the live site.

## 5. Once a week

- [ ] **System Settings → Backup**: download the newest database backup (`osca-db-…sql`) and the newest files backup (`osca-files-…zip`). Keep them on another device.
- [ ] **System Health → Errors**: read new errors; fix or note them.
- [ ] `php artisan osca:live-check`: no FAIL.
- [ ] hPanel: disk space and the cron job (`* * * * * cd ~/osca && php artisan schedule:run >> /dev/null 2>&1`) are still there.

## 6. If the update broke something

1. Turn on maintenance mode if users are affected: **System Settings → General → Maintenance**.
2. On your computer, undo the bad commit with `git revert <commit>`, run the tests, and push.
3. On the server, run step 2 (Deploy) again, then step 3.
4. Never delete records to "fix" data. If data must be repaired, take a database backup first.
