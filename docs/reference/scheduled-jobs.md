# Scheduled jobs in the code

Made by `tools/build_reference.py` from the code. Do not edit by hand; run the script again.

Plain explanations are in `docs/09-AUTOMATION.md`. To see what is really queued on a server run `wp cron event list`.

| Job (hook) | When | Plugin | Where |
|---|---|---|---|
| abflicks_home_refresh | once, at `time() + 30` | abflicks-home | `website/plugins/abflicks-home/abflicks-home.php:41` |
| abflicks_home_refresh | once, at `time() - 1` | abflicks-home | `website/plugins/abflicks-home/abflicks-home.php:27` |
| tbz_sync_stream | once, at `time() + 5` | tbz-player | `website/plugins/tbz-player/tbz-player.php:323` |
| tbz_tmdb_backfill | once, at `time() + 10` | tbz-player | `website/plugins/tbz-player/tbz-player.php:605` |
| tbz_tmdb_backfill | once, at `time() + 60` | tbz-player | `website/plugins/tbz-player/tbz-player.php:627` |
| tbz_tmdb_trailer | once, at `time() + 5` | tbz-player | `website/plugins/tbz-player/tbz-player.php:586` |
| tbz_v2_daily | repeats: daily | tbz-booking | `website/plugins/tbz-booking/includes/platform-api.php:370` |
| tbz_v2_sweep | repeats: tbz_v2_five_minutes | tbz-booking | `website/plugins/tbz-booking/includes/platform-api.php:367` |
| tbzart_batch | repeats: tbzart_minute | tbz-tmdb-artwork | `website/plugins/tbz-tmdb-artwork/tbz-tmdb-artwork.php:22` |
| tbzott_daily | repeats: daily | tbz-tmdb-artwork | `website/plugins/tbz-tmdb-artwork/tbz-tmdb-artwork.php:437` |
| tbzott_tick | repeats: tbzott_minute | tbz-tmdb-artwork | `website/plugins/tbz-tmdb-artwork/tbz-tmdb-artwork.php:444` |
| tfbz_catalog_retry_rollup | once, at `time() + 60` | tfbz-central-catalog | `website/plugins/tfbz-central-catalog/reports.php:137` |
| tfbz_critic_hourly_discovery | repeats: hourly | tfibz-critic-coverage | `website/plugins/tfibz-critic-coverage/tfibz-critic-coverage.php:79` |
| tfbz_free_feeds_hourly | repeats: tfbz_five_minutes | tfbz-hourly-source-sync | `website/plugins/tfbz-hourly-source-sync/tfbz-hourly-source-sync.php:327` |
| tfbz_free_public_json_hourly | repeats: hourly | tfbz-hourly-source-sync | `website/plugins/tfbz-hourly-source-sync/tfbz-hourly-source-sync.php:605` |
| tfbz_home_resize_posters | once, at `time() + 5 + 4 * $index` | tfbz-homepage | `website/plugins/tfbz-homepage/posters.php:44` |
| tfbz_home_sample_images | once, at `time() + 10 + $offset * 15` | tfbz-homepage | `website/plugins/tfbz-homepage/media.php:266` |
| tfbz_linked_batch_retry | once, at `time()+30` | tfbz-linked-critics | `website/plugins/tfbz-linked-critics/tfbz-linked-critics.php:97` |
| tfbz_live_review_intake | repeats: hourly | tfbz-live-records | `website/plugins/tfbz-live-records/tfbz-live-records.php:13` |
| tfbz_newsroom_queued_intake | once, at `time() - 1` | tfbz-official-news | `website/plugins/tfbz-official-news/scheduler.php:174` |
| tfbz_official_news_hourly | repeats: hourly | tfbz-official-news | `website/plugins/tfbz-official-news/scheduler.php:18` |
| tfbz_process_source_inbox | once, at `time()+3` | tfbz-film-reporting | `website/plugins/tfbz-film-reporting/intake.php:12` |
| tfbz_refresh_critic_directory_links | repeats: hourly | tfbz-linked-critics | `website/plugins/tfbz-linked-critics/tfbz-linked-critics.php:119` |
| tfbz_source_sync_hourly | repeats: hourly | tfbz-hourly-source-sync | `website/plugins/tfbz-hourly-source-sync/tfbz-hourly-source-sync.php:19` |
| tfbz_tmdb_daily_upcoming_import | repeats: daily | tfibuzzzone-tmdb | `website/plugins/tfibuzzzone-tmdb/daily-import.php:36` |

## Custom repeat times

| Plugin | Every | Where |
|---|---|---|
| tbz-booking | `300` seconds | `website/plugins/tbz-booking/includes/platform-api.php:129` |
| tbz-tmdb-artwork | `60` seconds | `website/plugins/tbz-tmdb-artwork/tbz-tmdb-artwork.php:16` |
| tbz-tmdb-artwork | `60` seconds | `website/plugins/tbz-tmdb-artwork/tbz-tmdb-artwork.php:429` |
| tfbz-hourly-source-sync | `300` seconds | `website/plugins/tfbz-hourly-source-sync/tfbz-hourly-source-sync.php:331` |

