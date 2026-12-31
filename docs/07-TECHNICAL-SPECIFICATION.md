# 07 Technical specification

## Software and versions

| Part | Version on the live site, December 2026 | Needed for |
|---|---|---|
| WordPress | 7.2 | Everything |
| PHP | 8.4 (`tfbz-homepage` needs 8.4; the others accept older) | Everything |
| MariaDB | 11.8 | Data |
| Web server | nginx on WordPress.com; Apache in `rebuild/` | Serving pages |
| Host | WordPress.com, site 258869191 | Today's home of the site |

**PHP extensions:** mysqli, curl, dom, libxml, simplexml, json, mbstring, gd (poster colours), zip (audit report), intl recommended.

### To work on it

| Software | Version | For |
|---|---|---|
| Docker Desktop | Any recent one | `rebuild/` |
| Python 3 | 3.9 or newer | `tools/`, `design/tools/` |
| Node.js | 22.13 for the OTT app; 22.18 for booking | `apps/`, browser tests |
| FFmpeg with libx264 and AAC | Any recent one | OTT video |
| Xcode and XcodeGen | iOS 17 or newer kit | iPhone app |
| WP-CLI | 2.x | Commands starting `wp` |
| Git | Any | Saving changes |

JavaScript packages and exact versions are in each app's `package.json` and `package-lock.json`.

### Third-party plugins

| Plugin | Why | Without it |
|---|---|---|
| Jetpack 16.6-a.3 | Picture resizing, statistics, forms, SEO fields | Pictures from your own domain are still requested from `i0.wp.com`, so the site must be public |
| Akismet 5.7.2 | Comment spam | More spam |
| Image Optimization, Page Optimize | Speed | Slower |
| AI 1.6.0, AI Provider for Google | Editor help | Nothing visible |
| Activity Log 2.19.0 | Who changed what | No history |
| Others | Importers, Gutenberg, Automator (no recipes) | Nothing visible found |

Full list: `website/config/plugins.json`. The site's own 37 plugins: [reference/plugins.md](reference/plugins.md).

### Outside services

| Service | Use | Key |
|---|---|---|
| TMDB | Films, dates, pictures, streaming | Free token |
| YouTube | Trailers, official channel uploads | None for the feeds; optional key |
| Google News, Bing | Finding stories and reviews | None |
| Bollywood Hungama, 123telugu | Review feeds | None |
| BoxOfficeWala | Daily charts | None |
| OpenAI, Gemini, Groq | Optional news writing | One key, or none in template mode |
| Google Fonts | Lettering | None |
| Jetpack image service | Resized pictures | Jetpack connection |
| GitHub | Audit runs, optional news timer | Token |

## Keys: where to type them

Never put a key in this repository.

| Key | Where | Saved as |
|---|---|---|
| TMDB token | Tools > TFIBuzzZone TMDB | `tfbz_tmdb_read_token` |
| TMDB, OpenAI, Gemini, Groq, YouTube, news token | Settings > TFIBuzzZone Newsroom | `TFBZ_TMDB_API_KEY`, `TFBZ_EDITORIAL_…_KEY`, `TFBZ_YOUTUBE_DATA_API_KEY`; only a fingerprint of `TFBZ_NEWS_CRON_TOKEN` |
| Box office feed key | `wp-config.php` | `TFBZ_SYNC_API_KEY` |
| Audit GitHub token | Tools > TFIBuzzZone Audit | `tfbz_audit_github_token` |
| Poster tool text | `website/plugins/tbz-tmdb-artwork/tbz-tmdb-artwork.php` line 8, on the server only | `TBZ_ART_TOKEN` |

## Data

### Record types

| Record | Name in code | Plugin |
|---|---|---|
| Film or series | `tfbz_movie` | `tfbz-film-universe` |
| Person | `tfbz_person` | `tfbz-film-universe` |
| Box office record | `tfbz_bo_report` | `tfbz-reporting-records` |
| Critic review | `tfbz_critic_review` | `tfbz-reporting-records` |
| Source batch, private | `tfbz_source_batch` | `tfbz-film-reporting` |
| Critic batch, private | `tfbz_critic_batch` | `tfbz-linked-critics` |
| Cinema screen, private | `tbz_theater_screen` | `tbz-theater-catalog` |

Groupings: `tfbz_film_language`, `tfbz_film_genre`, `tfbz_film_year`, `tfbz_film_actor`, `tfbz_film_director`.

### Main film fields

| Field | Holds |
|---|---|
| `tfbz_release_date` | `2027-01-14` |
| `tfbz_original_language` | `Telugu` or `te` |
| `tfbz_runtime` | Minutes |
| `tfbz_trailer_url` | YouTube address |
| `tfbz_poster_url`, `_thumbnail_id` | Poster address, poster picture number |
| `backdrop_attachment_id` | Wide picture number |
| `tfbz_credits` | JSON list: person number, role, character |
| `_tfbz_tmdb_movie_id`, `_tfbz_tmdb_tv_id` | TMDB number |
| `_tfbz_ott_in` | Streaming services from TMDB |
| `ott_platforms`, `ott_release_date` | The editor's streaming facts; these win |
| `tfbz_source_url` | Where the facts came from |

Review: `tfbz_review_movie_id`, `_critic`, `_publisher`, `_source_url`, `_original_rating`, `_score_5`, `_status` (`verified`).
Box office: `tfbz_record_movie_id`, `_date`, `_kind`, `_market`, `_currency`, `_publisher`, `_source_url`, `_india_net`, `_india_gross`, `_overseas_gross`, `_worldwide_gross`, in crore.

All names: [reference/settings-and-fields.md](reference/settings-and-fields.md).

### Extra database tables

| Table (after the prefix) | Holds |
|---|---|
| `tfbz_reader_votes` | One vote for each reader and film |
| `tbz_vault_movies` | OTT vault films |
| Tables made by `tbz-booking` | Theatres, screens, shows, seats, holds, bookings (demo) |

## How a homepage visit works

1. WordPress loads and `abflicks-home` sees a plain visit to `/`.
2. Saved rows are read from `abflicks_home_rows` and `abflicks_next_rows`. No outside service is called.
3. The page is built in full, then sent. If building fails, the first design is used; if that fails, the theme's page.
4. Rows over 5 minutes old are renewed in the background (15 minutes for news, top rated, trailers, genres and stars).

Film pages are the same: saved for a week, renewed after 30 minutes or as soon as the film is edited.

## App feed

| Address | Gives |
|---|---|
| `/?abflicks_app=home` | Slides, cinemas, soon, streaming, top, news, essential |
| `/movies/NAME/?abflicks_app=film` | One film |
| `/?abflicks_app=search&q=rrr` | Telugu films by name |

Saved by browsers for 5 minutes. All other addresses: [reference/addresses-and-screens.md](reference/addresses-and-screens.md).

## Security

- Admin screens check the user's rights and a one-time form code.
- The preview link stores only a fingerprint and expires.
- The news trigger compares token fingerprints.
- **Weak point:** the `tbzart` addresses use a secret in the link (`?k=`), and links are often kept in logs. Change the text after each use, or switch the plugin off when posters are complete.
