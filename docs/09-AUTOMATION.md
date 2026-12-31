# 09 Automation: every automatic task

In plain words, with a timetable: [Start here, parts 6 and 7](00-START-HERE.md#6-how-each-automatic-task-works). This page has the exact rules. Checked 31 December 2026.

**How timers work.** WordPress runs due tasks when somebody visits ("WP-Cron"). With no visitors, nothing runs. On your own server add a real timer (document 12, step 9). Times are India time.

See what is waiting: `wp cron event list`. Run one now: `wp cron event run NAME`.
Exact lines of code: [reference/scheduled-jobs.md](reference/scheduled-jobs.md).

## Summary

| Data | Task | When | Goes live by itself? |
|---|---|---|---|
| New films, changed dates | `tfbz_tmdb_daily_upcoming_import` | Daily 06:00, if switched on | **No**, makes a draft |
| Full film details | Add from TMDB (`/tfbz-catalog/v1/sync`) | When an editor asks | Yes, if complete |
| Old films 2015 to 2026 | TMDB Historical Backfill | When an editor runs it | No, reviewed first |
| Posters, wide pictures | `tbzart_batch` | Every minute while a run is going | Yes, only where missing |
| Streaming services | `tbzott_daily`, `tbzott_tick` | Daily 03:15, then every minute until done | Yes |
| Trailers | `tbz_tmdb_trailer`, `tbz_tmdb_backfill` | After a film is saved | Yes |
| Cinemas row | Settings > ABFlicks Home, updated by a Claude task or an editor | 07:43 (see the warning below) | Yes |
| Box office, approved feed | `tfbz_source_sync_hourly` | Hourly, if a feed is approved | Yes |
| Box office, BoxOfficeWala | `tfbz_free_public_json_hourly` | Hourly | Shown separately with its name |
| Box office and review inbox | `tfbz_process_source_inbox` | 3 seconds after saving, and hourly | Yes, if every check passes |
| Review headlines | `tfbz_free_feeds_hourly` | Every 5 minutes, despite its name | Yes, as linked headlines |
| 123telugu reviews | `tfbz_live_review_intake` | Hourly | No, draft |
| Critic discovery | `tfbz_critic_hourly_discovery` | Hourly | Only marked-up scores |
| Critic directory links | `tfbz_refresh_critic_directory_links` | Hourly | Yes |
| News in WordPress | `tfbz_official_news_hourly` | Hourly, if switched on | Yes, if every check passes |
| News by Claude | Two scheduled tasks | 07:03 to 21:03 hourly; 09:37 | Yes |
| Home rows | `abflicks_home_refresh` | When over 5 minutes old and visited; 30 s after a story | Yes |
| Booking demo | `tbz_v2_sweep`, `tbz_v2_daily` | 5 minutes; daily | Frees held seats |
| Site audit | `wp tfbz-audit tick` | Every 6 hours, from the host's timer | Emails a report |

## 1. New films and release dates from TMDB

Code: `website/plugins/tfibuzzzone-tmdb/daily-import.php`. Screen: Tools > TFIBuzzZone TMDB.

1. Reads the TMDB token from the setting `tfbz_tmdb_read_token`.
2. Asks TMDB for films with region India, language Telugu, cinema release (types 2 and 3), in the next 90 days, in date order. Three pages at most.
3. For each film asks for its release dates and keeps the earliest Indian cinema date.
4. Compares with yesterday's list, in `tfbz_tmdb_daily_upcoming_snapshot`.
5. Anything new or changed becomes one private **draft** batch for an editor. Films are not changed.
6. Stops after 42 seconds. The result is in `tfbz_tmdb_daily_upcoming_result`.

| Result | Meaning and action |
|---|---|
| `draft_saved` | Changes found; an editor should look |
| `no_changes` | Nothing new |
| `missing_token`, `rejected` | Enter a working token |
| `rate_limited`, `time_limit`, `request_failed` | Usually fine the next day |
| `coverage_limit` | More than three pages of films; raise the limit |

**By hand:** open the film on themoviedb.org, compare its Indian date, edit the film's release date in wp-admin.

## 2. Film details: story, cast, crew, runtime, trailer

Code: `tfbz-central-catalog/sync.php`. A signed-in editor sends the TMDB number. The plugin asks in Telugu first, then English, for credits, streaming, videos and release dates in one call. The first 12 actors and up to 8 key crew become people records. It fills **only empty** fields, so an editor's correction is never overwritten.

## 3. Posters and wide pictures

Code: `tbz-tmdb-artwork`. 10 films a minute, 45 seconds at most.

| Picture | Choice order | Size |
|---|---|---|
| Poster | Telugu, English, TMDB's default | w780 |
| Wide picture | One with no words first | w1280 |

It never replaces a picture and never borrows another film's. A film without a TMDB number is matched by exact title and year. A second pass allows a close title (75% alike), one year either way, and checks language and people. Seven doubtful films are held: 1123, 1181, 1358, 1434, 1739, 1678, 1934.

To start it: put your own long random text in place of `REMOVED-SET-YOUR-OWN-TOKEN` in `website/plugins/tbz-tmdb-artwork/tbz-tmdb-artwork.php` line 8, then open `/wp-json/tbzart/v1/start?k=YOUR-TEXT`. Progress: `/status?k=…`. Do not share that link.

## 4. Streaming (OTT)

Each day every film is checked, 30 a minute. TMDB's "watch providers" for India is read: subscription, free and with-ads services. Rent and buy are ignored. That information comes to TMDB from JustWatch.

Known services: JioHotstar, Netflix, Prime Video, Aha, Zee5, Sun NXT, SonyLIV, ETV Win. The digital date is used only if TMDB has exactly one. **What an editor typed always wins** (`ott_platforms`, `ott_release_date`).

A film is "streaming" when it has a service and its date has passed or is unknown.

## 5. In cinemas

The homepage row reads the list in Settings > ABFlicks Home, one film on each line:

```
Title | first day | last day | ticket link | poster link
Dada | 2026-12-24 | 2027-01-21 | https://www.district.in/… |
```

An empty last day means 28 days. After it come films the catalogue calls "in cinemas": out within the last 29 days, or marked as now playing.

> **Warning.** The saved Claude task "In cinemas daily refresh" edits a script inside page 22267, the **older** homepage. The new homepage does not read that script. The task still had these instructions on 31 December, so an editor must keep the Settings list up to date.

**By hand, each Friday:** check a ticket site for Hyderabad, add new films, set the last day of films that left.

## 6. Box office

Nothing is guessed. Ways in:

1. **By hand:** wp-admin > Box Office Reports: film, date, amounts in crore, publisher, source link.
2. **Inbox:** a private batch record holding one row of JSON. Accepted only from Sacnilk, and the total must agree within 0.03 crore.
3. **Approved feed:** Tools > TFIBuzzZone Source Sync. Needs the address and the licence box ticked. India + overseas must equal worldwide within 0.06; net cannot be above gross; an older or lower figure is refused unless marked as a correction.
4. **BoxOfficeWala:** up to 24 films an hour, shown apart with its name.

When several sources report one film, the total shown is chosen in this order: producer, distributor, licensed provider; then the latest date. No approved feed is set in `central_sources.json`.

## 7. Reviews and ratings

| Score | Rule |
|---|---|
| Critics, film page | Average of verified reviews; needs 5 |
| Top rated row, homepage | 3 or more critics, average 2.5 of 5 or better, Telugu |
| Critic Meter | The average × 2, out of 10; needs 5 |
| Audience | TMDB score, shown from 10 votes |
| Readers | The site's own votes, from 10 |
| Top 250 | (score × votes + 100 × site average) ÷ (votes + 100), so a few votes cannot win |

Sources: Bollywood Hungama feed (only written x/5 scores), 123telugu feed (draft, within 45 days of release), Google News and Bing search (candidates; written for the film "Aakasamlo Oka Tara" only). Other reviews are added by an editor: wp-admin > Critic Reviews: film, critic, publisher, link, original score, status "verified".

## 8. News

**In WordPress** (`tfbz-official-news`; Settings > TFIBuzzZone Newsroom). It runs only when switched on:

1. Two triggers: an hourly WordPress timer, and an outside call to `/wp-json/tfbz-newsroom/v1/intake` every 30 minutes with a secret token. Each half hour is done once.
2. Collects uploads from approved official YouTube channels (Mythri Movie Makers and Geetha Arts by default), Google News topics, and films on TMDB.
3. Checks: right channel, under 48 hours old, real video, Telugu film, one clear match. Refuses rumours, leaks, gossip, reactions and fan-made videos.
4. Refuses a story already covered in the last 36 hours.
5. Writes it with a template, OpenAI, Gemini or Groq. Template mode needs no AI and no key.
6. Needs a picture, or it stays a draft. Three stories a run, about 25 seconds.

**By Claude:** two tasks; full instructions in `automation/scheduled-tasks/`. An editor can use them as a checklist: a first-hand statement from the film's team, or two of the listed national and international outlets; no regional Telugu websites; 300 to 500 own words, source links, matching picture, right category. The 09:37 task ("runs in this chat") reads its rules from the older daily task, which is switched off but must not be deleted.

> **Fault found.** The saved GitHub timer `automation/github-workflows/news-cron.yml` called the old address tfibuzzzone.com, which now redirects. `curl` was not told to follow, so it would report success and do nothing. The copy here uses abflicks.com. If you use the timer in another repository, change it there too.

## Switching it all to people

| How often | Job | Time |
|---|---|---|
| Daily | Approve date drafts; write or check stories | 1 to 2 hours |
| Friday | Cinemas list, new streaming films | 30 minutes |
| Weekly | Reviews and box office for new films | 1 hour |
| Monthly | Backup, updates, `check.sh`, broken links | 1 hour |

These times are estimates.
