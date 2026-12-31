# 01 Blueprint

ABFlicks (abflicks.com, earlier TFIBuzzZone at tfibuzzzone.com) is a Telugu cinema website: films, release dates, where to stream, reviews, box office and news. There is also an iPhone app, an OTT (streaming) app and a cinema seat-booking demo.

## The system in one picture

```
 OUTSIDE SOURCES                    WORDPRESS SITE                         WHAT PEOPLE SEE
 TMDB (films, dates, posters, ─┐   ┌─ Own plugins (37) ──────────────┐
   streaming services)         │   │  abflicks-home      home + film │──► Home and film pages
 YouTube official channels ────┤   │  tfbz-central-catalog  records  │──► Catalogue, ratings, OTT lists
 Google News / review feeds ───┼──►│  tbz-tmdb-artwork   posters,OTT │──► Box office and review pages
 BoxOfficeWala ────────────────┤   │  tfbz-official-news news        │──► News stories
 Editor typing in wp-admin ────┘   │  tfbz-hourly-source-sync money  │──► /ott/ app, /tbz-app/ booking demo
                                   ├─ Theme (block theme)            │──► iPhone app (reads ?abflicks_app=)
 Timers (WP-Cron) ────────────────►├─ Database (MariaDB)             │
                                   └─ Uploads (pictures)  ───────────┘──► pictures through Jetpack's image service
```

## Where everything is in this repository

| Folder | Holds |
|---|---|
| `website/plugins/abflicks-home/` | Homepage and film pages, version 1.9.0. The live site runs 1.8.5, without the picture effects |
| `website/plugins/` | The other 36 own plugins, as live on 31 December 2026. The main file of `abflicks-smart-article` was rewritten; see its README |
| `website/theme/` | The theme |
| `website/design/` | Templates, header, footer, shared parts and styles saved from the database (22 December) |
| `website/content/` | Editable text of pages and stories (22 December) |
| `website/catalog/` | Films, people, critic reviews, box office records, streaming services, stories, groupings, picture addresses |
| `website/config/` | WordPress settings and the third-party plugin list |
| `ios/` | iPhone app and widgets |
| `apps/` | Source of the OTT app, the booking platform and the site audit |
| `automation/` | Prompts and times of the Claude tasks, and a saved GitHub timer |
| `rebuild/` | Builds a full copy on your computer with one command |
| `archive/` | Agent roles, team plans, earlier decisions and the first homepage draft |
| `design/`, `tests/` | Design rule book and tests for the homepage and film pages |
| `tools/` | Scripts that save the public records and make the reference lists |

## What is deliberately not here

| Missing | Why | Where it is |
|---|---|---|
| Passwords and keys (TMDB, AI, YouTube, GitHub, news token) | Anyone who can open the repository could use them | Typed into wp-admin; see document 07 |
| The database | It holds users, reader votes, drafts and saved keys | Your host's backup |
| The pictures (about 3,600) | Too large, and mostly film studio pictures | `wp-content/uploads` on the host. Addresses are in `website/catalog/pictures.json` |
| Third-party plugins | Their makers publish them | Names and versions in `website/config/plugins.json` |
| `big-buck-bunny.mp4`, 44.6 MB sample film | Too large for a normal upload | blender.org; put it in `apps/tbz_ott/media/` and `website/plugins/tbz-ott/media/` |

**So this repository rebuilds the site and its public content. An exact copy also needs the database and uploads backup.** Make one regularly (document 12).
