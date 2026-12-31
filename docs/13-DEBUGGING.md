# 13 Debugging

## First five minutes

1. Is it one page, or the whole site? One device, or all?
2. Open the page in a private window.
3. What changed last? Look at wp-admin > Activity Log.
4. Run `bash rebuild/check.sh https://abflicks.com` from this repository.
5. Read the error log: WordPress.com > Site settings > Logs; elsewhere `wp-content/debug.log`.

Search the log for `ABFlicks`. The homepage and film pages write their own errors there.

**Turn logging on** (own server), in `wp-config.php`:

```php
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
```

## Whole site

| You see | Likely cause | Fix |
|---|---|---|
| "Critical error" | A plugin | The log names it. `wp plugin deactivate NAME --skip-plugins --skip-themes` |
| Cannot connect to database | Database down or wrong password | Check the host and `wp-config.php` |
| Every page but the first is "not found" | Address rules lost | Settings > Permalinks > Save |
| Too many redirects | Wrong site address or SSL | `wp option get siteurl`; both addresses must start `https://` |
| No styles | Theme off or wrong folder name | `wp theme list`; the folder must be `179a477a-813d-4255-8c88-1838549fff48` |

## Homepage

| You see | Cause | Fix |
|---|---|---|
| An older design | The box is unticked, the plugin is off, or the new page failed | Settings > ABFlicks Home; then the log |
| A row is missing | Too few films (document 08) | Add data; this is not a fault |
| Old rows | Background jobs not running | `wp cron event run abflicks_home_refresh` |
| Rows still wrong | Bad saved copy | `wp option delete abflicks_home_rows abflicks_next_rows`, open the homepage once |
| Film missing from cinemas | Date typed wrongly | The settings page names films with bad dates. Use `2026-12-25` |
| Styles did not change | Browser has the old file | Raise the plugin version |

## Film page

| You see | Cause | Fix |
|---|---|---|
| No poster | None on record | Film > Featured image; or run the artwork tool |
| No critic score | Fewer than 5 verified reviews | Add reviews |
| Reviews, money or streaming gone from **all** films | An older film plugin changed the text that `inc/film.php` reads | Restore that plugin |
| Old details | Saved copy | Press Update on the film |
| Wrong streaming service | TMDB is wrong | Type it in `ott_platforms`; yours wins |

## Automatic tasks

```
wp cron event list
wp cron event run tfbz_tmdb_daily_upcoming_import
wp option get tfbz_tmdb_daily_upcoming_result --format=json
wp option get tbzott_last --format=json
```

| You see | Cause | Fix |
|---|---|---|
| Many overdue | No visitors, or `DISABLE_WP_CRON` without a real timer | Document 12, step 9 |
| "rejected" or 401 from TMDB | Wrong or cancelled token | Tools > TFIBuzzZone TMDB |
| 429 | Too many requests | Wait an hour |
| New dates never appear | They wait as drafts for approval | Review the draft batch |
| Posters never start | Text in line 8 not set, or no TMDB token | Document 09, section 3 |

## News

Settings > TFIBuzzZone Newsroom shows the last result.

| Result | Meaning |
|---|---|
| `publishing_paused` | Switched off |
| `run_in_progress` | Another run is working; clears itself in 90 seconds |
| `slot_already_checked` | This half hour is done; normal |
| `missing_telugu_news_category` | Make a category with the address name `telugu` |
| `missing_newsroom_author` | A user named `tfibuzzzone` who can write posts is needed |
| `upload_older_than_48_hours`, `unsupported_news_claim`, `no_promo_or_known_title` | Refused by the rules; normal |
| `already_covered`, `duplicate_story_window` | Already published |
| `saved_as_draft_no_featured_image` | Add a picture and publish by hand |
| `editorial_provider_…` | The AI key or its limit; switch to template mode |

**The outside timer says success but nothing happens:** it calls the old address, which redirects. Use `https://abflicks.com/wp-json/tfbz-newsroom/v1/intake`.

## Test copy (`rebuild/`)

| You see | Fix |
|---|---|
| Docker is not running | Open Docker Desktop, wait, try again |
| Port already in use | `PORT=8096 bash rebuild/rebuild.sh --fresh` |
| Pictures missing | Normal without internet: they are loaded from abflicks.com. If you copied the uploads folder in, run `wp option delete upload_url_path` |
| Anything odd | `bash rebuild/rebuild.sh --fresh` starts again from nothing |
| Log | `docker compose -f rebuild/docker-compose.yml --env-file rebuild/.env exec web tail -50 wp-content/debug.log` |

## iPhone app

| You see | Fix |
|---|---|
| No project file | `brew install xcodegen`, then `cd ios && xcodegen` |
| "Requires a development team" | Xcode > target > Signing > choose your Apple account |
| App is empty | Open `https://abflicks.com/?abflicks_app=home`; it must show data |

An online build starts only when somebody runs it by hand under Actions > iPhone app. It may cost money.

## Ask for help with this

The address, the time, what you expected, what you saw, the last lines of the log, and what changed last. Remove keys and passwords first.
