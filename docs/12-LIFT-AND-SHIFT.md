# 12 Lift and shift: move the live site

This gives an exact copy. The commands that touch the live host were written from its settings and **have not been run**. Practise on a private copy first.

Plan for a quiet hour. Keep the old site until the new one has worked for two weeks.

## 1. Before the day

- [ ] New host: PHP 8.4, MariaDB 11.8 or MySQL 8, SSH, WP-CLI, HTTPS
- [ ] Domain login works; lower the DNS time (TTL) to 300 seconds a day earlier
- [ ] You have the TMDB token and any AI, YouTube and GitHub keys
- [ ] Write down who can sign in

## 2. Stop changes

Pause the Claude news tasks and any outside timer. Ask editors to stop. Otherwise stories written during the move are lost.

## 3. Back up the old site

WordPress.com > your site > Settings > Hosting > SFTP/SSH gives the name and password. Connect, then in the WordPress folder:

```bash
wp db export ~/abflicks-db.sql
```

```bash
tar -chzf ~/abflicks-files.tgz wp-content/plugins wp-content/themes wp-content/uploads
```

```bash
wp cron event list > ~/abflicks-jobs.txt
```

Download the three files by SFTP, then delete them from the host.

> **Never put the database in GitHub.** It holds people's details and saved keys.

## 4. Put it on the new host

```bash
wp core download --version=7.2
wp config create --dbname=NAME --dbuser=USER --prompt=dbpass --dbprefix=OLD_PREFIX
wp db import abflicks-db.sql
tar -xzf abflicks-files.tgz
```

`OLD_PREFIX` is at the start of the table names in the database file, for example `wp_`.

## 5. Try it before switching

Give it a test address and block search engines:

```bash
wp search-replace 'https://abflicks.com' 'https://TEST-ADDRESS' --dry-run
```

If the count looks right, run it again without `--dry-run`. Then:

```bash
wp option update blog_public 0
wp rewrite flush --hard
```

WordPress.com adds some of its own plugins. If one stops the new site, switch it off: `wp plugin deactivate NAME --skip-plugins`.

## 6. Check

```bash
bash rebuild/check.sh https://TEST-ADDRESS
```

Look at home, one film, one story, `/ott/`, `/tbz-app/` and search, on a phone and a computer. Compare numbers with the old site. On 31 December 2026: 2,380 films, 1,542 people, 168 critic reviews, 16 box office records, 261 stories, 42 pages.

## 7. Switch

1. Change the address back: `wp search-replace 'https://TEST-ADDRESS' 'https://abflicks.com'`
2. `wp option update blog_public 1`
3. Point the domain's DNS to the new host.
4. Turn on HTTPS.
5. Keep **tfibuzzzone.com** redirecting to abflicks.com. Old links depend on it.

## 8. Connect again

- [ ] Jetpack (pictures, statistics, forms)
- [ ] TMDB token, news keys, audit token
- [ ] Email sending; test the contact form
- [ ] Daily backups and an uptime alarm

## 9. Real timer

Without this, automatic tasks run only when someone visits. In `wp-config.php`:

```php
define( 'DISABLE_WP_CRON', true );
```

Then `crontab -e` on the server:

```
*/5 * * * * cd /PATH/TO/SITE && wp cron event run --due-now >/dev/null 2>&1
```

Poster and OTT runs work once a minute; use `* * * * *` while they are catching up.

## 10. Start the automation once

Turn on **one** news method only, or two copies publish the same story. Compare `wp cron event list` with `abflicks-jobs.txt`.

## Going back

Point DNS at the old host again. With a 300-second TTL most visitors return within minutes, though some networks take longer. Copy over any new stories first.

## Monthly backup

| Keep | How | Where |
|---|---|---|
| Database | `wp db export` | Private storage, encrypted |
| Uploads | `tar` as above | Private storage |
| Code | Commit to this repository | GitHub |
| Public records | `python3 tools/save_catalog.py` | `website/catalog/` |

Twice a year restore a backup on a test copy. A backup nobody has restored is only a hope.
