# 11 Rebuild from zero, without AI

Three ways. Start with A.

| Way | You get | Use it for |
|---|---|---|
| **A. One command** | A full test copy on your computer | Learning, testing, repairing |
| **B. By hand on a new server** | A public site with the saved public content | When the old site and its backup are lost |
| **C. From a backup** | An exact copy: users, votes, drafts, pictures | Moving hosts. See [document 12](12-LIFT-AND-SHIFT.md) |

A and B do **not** bring back users, reader votes, drafts, comments, keys, or story text longer than what was saved. Pictures are loaded from abflicks.com, so B needs a copy of the uploads folder if that site is gone.

## A. Test copy with one command

1. Install **Docker Desktop** from docker.com. Open it and wait until it says it is running.
2. Download this repository: green **Code** button > **Download ZIP**, then unpack it.
3. Open Terminal in that folder.
4. Run:

   ```bash
   bash rebuild/rebuild.sh
   ```

5. Open `http://localhost:8095`.
6. Admin is `/wp-admin`, name `owner`; the password is in `rebuild/.env`.
7. Check every kind of page:

   ```bash
   bash rebuild/check.sh
   ```

Start again from nothing: `bash rebuild/rebuild.sh --fresh`. Stop it: `docker compose -f rebuild/docker-compose.yml --env-file rebuild/.env stop`.

On Windows, run the same commands in a WSL terminal.

Tested on 31 December 2026 on a Mac: about one minute after Docker had downloaded its parts, and every address in `check.sh` opened.

### What the command does

| Step | Work | If it stops here |
|---|---|---|
| 1 | Starts MariaDB 11.8 and WordPress 7.2 with PHP 8.4 | Docker is not running, or port 8095 is in use |
| 2 | Installs WordPress | Database not ready: run again |
| 3 | Copies the theme and 37 plugins | Not enough disk space |
| 4 | Sets India time and addresses; switches on theme, then plugins. Film plugins go first, because the others use their records | The message names the plugin |
| 5 | Adds groupings, pictures, people, films, reviews, box office, stories, shared parts, pages, templates, styles, front page | The message names the file |
| 6 | Saves the address rules, clears saved pages | – |

## B. By hand on a new server

You need a server or WordPress host with PHP 8.4, MariaDB 11.8 (or MySQL 8), SSH and WP-CLI, plus a domain.

1. Create an empty database and a user for it.
2. Install WordPress 7.2:

   ```bash
   wp core download --version=7.2
   wp config create --dbname=NAME --dbuser=USER --prompt=dbpass
   wp core install --url=https://YOUR-ADDRESS --title=ABFlicks --admin_user=YOU --admin_email=YOUR-EMAIL
   ```

3. Copy the code. `REPO` is this repository's folder:

   ```bash
   cp -R REPO/website/plugins/. REPO/website/plugins/abflicks-home wp-content/plugins/
   cp -R REPO/website/theme/. wp-content/themes/
   ```

4. Settings:

   ```bash
   wp option update timezone_string Asia/Kolkata
   wp rewrite structure '/%year%/%monthnum%/%day%/%postname%/'
   wp theme activate 179a477a-813d-4255-8c88-1838549fff48
   ```

5. Switch on the four film plugins first:

   ```bash
   wp plugin activate tfbz-film-universe tfbz-catalog-foundation tfbz-reporting-records tfbz-central-catalog
   ```

6. Then the others. Leave `tfbz-critic-bridge` off; it is off on the live site.
7. Fill the site. **Only on a new, empty site: the first run clears posts and pages.**

   ```bash
   IMPORT_ANYWAY=yes wp eval-file REPO/rebuild/import-site.php REPO/website https://YOUR-ADDRESS
   wp rewrite flush
   ```

   Then open wp-admin > Settings > Permalinks and press Save, so the web server learns the addresses.

8. Make the two things the news plugin needs: a category with the address name `telugu` (the saved groupings add it) and an author named `tfibuzzzone`:

   ```bash
   wp user create tfibuzzzone news@YOUR-DOMAIN --role=author
   ```

9. Copy the uploads backup into `wp-content/uploads`, if you have it, then run `wp option delete upload_url_path`. Until then pictures are shown from abflicks.com.
10. Install Jetpack and connect it. Then the others you want from `website/config/plugins.json`.
11. Enter the keys (document 07, "Keys").
12. Settings > ABFlicks Home: enter the cinemas list, tick the box that shows the new pages.
13. Set the real timer (document 12, step 9).
14. Run `bash rebuild/check.sh https://YOUR-ADDRESS`.

## Building it again as a developer

If you want to write it yourself instead of copying, this order works, because each part needs the one before:

| Order | Build | Study |
|---|---|---|
| 1 | Record types: films, people | `tfbz-film-universe` |
| 2 | Groupings: year, genre, language, actor, director; the catalogue page | `tfbz-catalog-foundation` |
| 3 | Reviews, box office records, reader votes | `tfbz-reporting-records` |
| 4 | Data feeds, film status, ratings, streaming | `tfbz-central-catalog` |
| 5 | TMDB: details, daily dates, posters | `tfbz-central-catalog/sync.php`, `tfibuzzzone-tmdb`, `tbz-tmdb-artwork` |
| 6 | Cast and box office blocks on film pages | `tfbz-film-credits`, `tfbz-film-reporting` |
| 7 | Newsroom | `tfbz-official-news` |
| 8 | Box office and review feeds | `tfbz-hourly-source-sync` |
| 9 | Theme, templates, header, footer | `website/theme/`, `website/design/` |
| 10 | New homepage and film pages | `website/plugins/abflicks-home`, document 08 |
| 11 | OTT app, booking demo, games, scanner | `apps/`, `tbz-ott`, `tbz-booking`, `tfbz-cinema-arcade`, `tbz-tools` |
| 12 | iPhone app | `ios/` |

## Building the apps

**iPhone app** (Mac with Xcode):

```bash
brew install xcodegen
cd ios && xcodegen && open ABFlicks.xcodeproj
```

Choose an iPhone simulator, press Run. Details in `ios/README.md`. An online build starts only when somebody runs it by hand under Actions; it may cost money.

**OTT app** (Node 22.13+, FFmpeg):

```bash
cd apps/tbz_ott && npm ci && npm test && npm run build
bash scripts/package-wordpress.sh /tmp/tbz-ott.zip
```

This source is version 1.0.1. The live plugin is 1.1.0, which added the classics vault; its unbuilt source was not found. **To keep the vault, use the ready-built `website/plugins/tbz-ott`.** Put the sample film in place first (document 01).

**Booking demo** (Node 22.18+, Docker):

```bash
cd apps/tbz_booking/platform && npm ci && npm run test:unit
npm run build:wp-plugin -- --demo-hall --out /tmp
```

## Making a plugin zip to upload in wp-admin

```bash
cd website/plugins && zip -r /tmp/PLUGIN-NAME.zip PLUGIN-NAME
```

Then Plugins > Add New > Upload.
