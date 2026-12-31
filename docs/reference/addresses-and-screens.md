# Data addresses, shortcodes, admin screens and content types

Made by `tools/build_reference.py` from the code. Do not edit by hand; run the script again.

## Data addresses (REST)

| Address | Plugin | Where |
|---|---|---|
| `/wp-json/tbz/v1/drafts/(?P<page_id>[1-9][0-9]*)/shows/(?P<show>[a-z0-9-]+)` | tbz-booking | `website/plugins/tbz-booking/includes/demo-inventory.php:35` |
| `/wp-json/tbz/v1/mobile/pilot-shows/(?P<id>[1-9][0-9]{0,17})/checkout` | tbz-booking | `website/plugins/tbz-booking/includes/mobile-pilot.php:18` |
| `/wp-json/tbz/v1/mobile/drafts/(?P<page_id>[1-9][0-9]*)/shows/(?P<show>[a-z0-9-]+)` | tbz-booking | `website/plugins/tbz-booking/includes/mobile-staging.php:25` |
| `/wp-json/tbz/v1/pilot-shows/(?P<id>[1-9][0-9]*)/rehearsal` | tbz-booking | `website/plugins/tbz-booking/includes/pilot-rehearsal.php:20` |
| `/wp-json/tbz/v1/pilot-shows/(?P<id>[1-9][0-9]*)/verify-ticket` | tbz-booking | `website/plugins/tbz-booking/includes/pilot-rehearsal.php:25` |
| `/wp-json/tbz/v2$path` | tbz-booking | `website/plugins/tbz-booking/includes/platform-api.php:1196` |
| `/wp-json/tbz/v2/holds/(?P<id>[A-Za-z0-9-]{1,64})` | tbz-booking | `website/plugins/tbz-booking/includes/platform-api.php:1202` |
| `/wp-json/tbz-ott/v1/session` | tbz-ott | `website/plugins/tbz-ott/tbz-ott.php:150` |
| `/wp-json/tbz-ott/v1/state` | tbz-ott | `website/plugins/tbz-ott/tbz-ott.php:153` |
| `/wp-json/tbz-ott/v1/language-alerts` | tbz-ott | `website/plugins/tbz-ott/tbz-ott.php:156` |
| `/wp-json/tbz-ott/v1/vault/movies` | tbz-ott | `website/plugins/tbz-ott/vault.php:340` |
| `/wp-json/tbz-ott/v1/vault/movies/' . $slug` | tbz-ott | `website/plugins/tbz-ott/vault.php:343` |
| `/wp-json/tbz-ott/v1/vault/vr-feed` | tbz-ott | `website/plugins/tbz-ott/vault.php:346` |
| `/wp-json/tbz-ott/v1/vault/records` | tbz-ott | `website/plugins/tbz-ott/vault.php:349` |
| `/wp-json/tbz-ott/v1/vault/records/' . $slug` | tbz-ott | `website/plugins/tbz-ott/vault.php:352` |
| `/wp-json/tbz-player/v1/media` | tbz-player | `website/plugins/tbz-player/tbz-player.php:672` |
| `/wp-json/tbz-player/v1/resume/(?P<id>\d+)` | tbz-player | `website/plugins/tbz-player/tbz-player.php:680` |
| `/wp-json/tbz-catalog/v1/screens` | tbz-theater-catalog | `website/plugins/tbz-theater-catalog/tbz-theater-catalog.php:97` |
| `/wp-json/tbzart/v1/merge` | tbz-tmdb-artwork | `website/plugins/tbz-tmdb-artwork/tbz-tmdb-artwork.php:651` |
| `/wp-json/tbzart/v1/match2` | tbz-tmdb-artwork | `website/plugins/tbz-tmdb-artwork/tbz-tmdb-artwork.php:656` |
| `/wp-json/tbzart/v1/match2rows` | tbz-tmdb-artwork | `website/plugins/tbz-tmdb-artwork/tbz-tmdb-artwork.php:661` |
| `/wp-json/tbzart/v1/ottweekly` | tbz-tmdb-artwork | `website/plugins/tbz-tmdb-artwork/tbz-tmdb-artwork.php:663` |
| `/wp-json/tbzart/v1/ott` | tbz-tmdb-artwork | `website/plugins/tbz-tmdb-artwork/tbz-tmdb-artwork.php:669` |
| `/wp-json/tbzart/v1/status` | tbz-tmdb-artwork | `website/plugins/tbz-tmdb-artwork/tbz-tmdb-artwork.php:671` |
| `/wp-json/tbzart/v1/start` | tbz-tmdb-artwork | `website/plugins/tbz-tmdb-artwork/tbz-tmdb-artwork.php:673` |
| `/wp-json/tbzart/v1/match` | tbz-tmdb-artwork | `website/plugins/tbz-tmdb-artwork/tbz-tmdb-artwork.php:675` |
| `/wp-json/tbzart/v1/matchrows` | tbz-tmdb-artwork | `website/plugins/tbz-tmdb-artwork/tbz-tmdb-artwork.php:677` |
| `/wp-json/tbzart/v1/layout` | tbz-tmdb-artwork | `website/plugins/tbz-tmdb-artwork/tbz-tmdb-artwork.php:679` |
| `/wp-json/tbzart/v1/polish` | tbz-tmdb-artwork | `website/plugins/tbz-tmdb-artwork/tbz-tmdb-artwork.php:691` |
| `/wp-json/tbzart/v1/run` | tbz-tmdb-artwork | `website/plugins/tbz-tmdb-artwork/tbz-tmdb-artwork.php:693` |
| `/wp-json/wp/v2/' . $base` | tfbz-central-catalog | `website/plugins/tfbz-central-catalog/catalog.php:173` |
| `/wp-json/wp/v2/' . $base . '/(?P<id>[\d]+)` | tfbz-central-catalog | `website/plugins/tfbz-central-catalog/catalog.php:213` |
| `/wp-json/tfbz-catalog/v1/discovery/(?P<view>ratings\|top-250\|genre)` | tfbz-central-catalog | `website/plugins/tfbz-central-catalog/discovery.php:261` |
| `/wp-json/tfbz-catalog/v1/title-links` | tfbz-central-catalog | `website/plugins/tfbz-central-catalog/discovery.php:285` |
| `/wp-json/tfbz-catalog/v1/ott-catalog` | tfbz-central-catalog | `website/plugins/tfbz-central-catalog/streaming.php:162` |
| `/wp-json/tfbz-catalog/v1/sync` | tfbz-central-catalog | `website/plugins/tfbz-central-catalog/sync.php:440` |
| `/wp-json/tfbz-newsroom/v1/intake` | tfbz-official-news | `website/plugins/tfbz-official-news/scheduler.php:161` |
| `/wp-json/tfbz/v1/status` | tfibz-critic-coverage | `website/plugins/tfibz-critic-coverage/tfibz-critic-coverage.php:155` |
| `/wp-json/tfbz/v1/reviews` | tfibz-critic-coverage | `website/plugins/tfibz-critic-coverage/tfibz-critic-coverage.php:177` |

## Shortcodes

| Shortcode | Plugin | Where |
|---|---|---|
| `[tbz_booking_app]` | tbz-booking | `website/plugins/tbz-booking/includes/platform-app.php:56` |
| `[tbz_booking]` | tbz-booking | `website/plugins/tbz-booking/tbz-booking.php:65` |
| `[tbz_play]` | tbz-player | `website/plugins/tbz-player/tbz-player.php:780` |
| `[tbz_scanner]` | tbz-tools | `website/plugins/tbz-tools/tbz-tools.php:21` |
| `[tfbz_movie_catalog]` | tfbz-catalog-foundation | `website/plugins/tfbz-catalog-foundation/tfbz-catalog-foundation.php:171` |
| `[tfbz_movie_years]` | tfbz-catalog-foundation | `website/plugins/tfbz-catalog-foundation/tfbz-catalog-foundation.php:182` |
| `[tfbz_cinema_arcade]` | tfbz-cinema-arcade | `website/plugins/tfbz-cinema-arcade/tfbz-cinema-arcade.php:83` |
| `[tfbzb_critic_meter]` | tfbz-critic-bridge | `website/plugins/tfbz-critic-bridge/tfbz-critic-bridge.php:47` |
| `[tfbz_film_reporting]` | tfbz-film-reporting | `website/plugins/tfbz-film-reporting/tfbz-film-reporting.php:35` |
| `[tfbz_reporting_health]` | tfbz-film-reporting | `website/plugins/tfbz-film-reporting/tfbz-film-reporting.php:70` |
| `[tfbz_reporting_tests]` | tfbz-film-reporting | `website/plugins/tfbz-film-reporting/tfbz-film-reporting.php:168` |
| `[tfbz_reporting_sources_health]` | tfbz-film-reporting | `website/plugins/tfbz-film-reporting/tfbz-film-reporting.php:210` |
| `[tfbz_movies]` | tfbz-film-universe | `website/plugins/tfbz-film-universe/tfbz-film-universe.php:257` |
| `[tfbz_people]` | tfbz-film-universe | `website/plugins/tfbz-film-universe/tfbz-film-universe.php:264` |
| `[tfbz_movie_profile]` | tfbz-film-universe | `website/plugins/tfbz-film-universe/tfbz-film-universe.php:297` |
| `[tfbz_person_profile]` | tfbz-film-universe | `website/plugins/tfbz-film-universe/tfbz-film-universe.php:303` |
| `[tfbz_movie_meters]` | tfbz-film-universe | `website/plugins/tfbz-film-universe/tfbz-film-universe.php:356` |
| `[tfbz_boxoffice_directory]` | tfbz-film-universe | `website/plugins/tfbz-film-universe/tfbz-film-universe.php:380` |
| `[tfbz_framebreak]` | tfbz-framebreak | `website/plugins/tfbz-framebreak/tfbz-framebreak.php:40` |
| `[tfbz_sync_film]` | tfbz-hourly-source-sync | `website/plugins/tfbz-hourly-source-sync/tfbz-hourly-source-sync.php:220` |
| `[tfbz_sync_directory]` | tfbz-hourly-source-sync | `website/plugins/tfbz-hourly-source-sync/tfbz-hourly-source-sync.php:234` |
| `[tfbz_free_boxoffice_board]` | tfbz-hourly-source-sync | `website/plugins/tfbz-hourly-source-sync/tfbz-hourly-source-sync.php:401` |
| `[tfbz_free_reviews]` | tfbz-hourly-source-sync | `website/plugins/tfbz-hourly-source-sync/tfbz-hourly-source-sync.php:422` |
| `[tfbz_auto_critic_reviews]` | tfbz-hourly-source-sync | `website/plugins/tfbz-hourly-source-sync/tfbz-hourly-source-sync.php:565` |
| `[tfbz_free_film_numbers]` | tfbz-hourly-source-sync | `website/plugins/tfbz-hourly-source-sync/tfbz-hourly-source-sync.php:720` |
| `[tfbz_live_audience]` | tfbz-live-records | `website/plugins/tfbz-live-records/tfbz-live-records.php:124` |
| `[tfbz_live_collections]` | tfbz-live-records | `website/plugins/tfbz-live-records/tfbz-live-records.php:125` |
| `[tfbz_live_critics]` | tfbz-live-records | `website/plugins/tfbz-live-records/tfbz-live-records.php:126` |
| `[tfbz_live_sync_status]` | tfbz-live-records | `website/plugins/tfbz-live-records/tfbz-live-records.php:143` |
| `[tfbz_boxoffice_records]` | tfbz-reporting-records | `website/plugins/tfbz-reporting-records/tfbz-reporting-records.php:208` |
| `[tfbz_reader_ratings]` | tfbz-reporting-records | `website/plugins/tfbz-reporting-records/tfbz-reporting-records.php:281` |
| `[tfbz_movie_reviews]` | tfbz-reporting-records | `website/plugins/tfbz-reporting-records/tfbz-reporting-records.php:286` |
| `[tfbz_breadcrumbs]` | tfibz-breadcrumb-navigation | `website/plugins/tfibz-breadcrumb-navigation/tfibz-breadcrumb-navigation.php:56` |
| `[tfbz_critic_average]` | tfibz-critic-coverage | `website/plugins/tfibz-critic-coverage/tfibz-critic-coverage.php:118` |
| `[tfbz_critic_count]` | tfibz-critic-coverage | `website/plugins/tfibz-critic-coverage/tfibz-critic-coverage.php:119` |
| `[tfbz_critic_coverage_status]` | tfibz-critic-coverage | `website/plugins/tfibz-critic-coverage/tfibz-critic-coverage.php:120` |
| `[tfbz_critic_percentage]` | tfibz-critic-coverage | `website/plugins/tfibz-critic-coverage/tfibz-critic-coverage.php:195` |
| `[tfbz_critic_sources]` | tfibz-critic-coverage | `website/plugins/tfibz-critic-coverage/tfibz-critic-coverage.php:198` |
| `[tfbz_critic_run_discovery_admin]` | tfibz-critic-coverage | `website/plugins/tfibz-critic-coverage/tfibz-critic-coverage.php:215` |

## Admin screens

`options` is under Settings, `management` is under Tools.

| Menu | Title | Plugin | Where |
|---|---|---|---|
| options | ABFlicks Home | abflicks-home | `website/plugins/abflicks-home/inc/settings.php:5` |
| menu | TBZ Box Office | tbz-booking | `website/plugins/tbz-booking/includes/box-office.php:36` |
| management | TBZ Seating Charts | tbz-booking | `website/plugins/tbz-booking/includes/layout-library.php:12` |
| management | TBZ Mobile Preview | tbz-booking | `website/plugins/tbz-booking/includes/mobile-staging.php:14` |
| menu | TBZ Test Checkout | tbz-booking | `website/plugins/tbz-booking/includes/pilot-checkout.php:37` |
| management | TBZ Booking App | tbz-booking | `website/plugins/tbz-booking/includes/platform-app.php:361` |
| menu | TBZ Theater Catalog | tbz-theater-catalog | `website/plugins/tbz-theater-catalog/tbz-theater-catalog.php:114` |
| management | OTT Series Backfill | tfbz-central-catalog | `website/plugins/tfbz-central-catalog/streaming-admin.php:58` |
| options | TFIBuzzZone Central Catalog | tfbz-central-catalog | `website/plugins/tfbz-central-catalog/tfbz-central-catalog.php:80` |
| management | TFIBuzzZone Cinema Studio | tfbz-cinema-studio | `website/plugins/tfbz-cinema-studio/tfbz-cinema-studio.php:63` |
| management | TFIBuzzZone Source Sync | tfbz-hourly-source-sync | `website/plugins/tfbz-hourly-source-sync/tfbz-hourly-source-sync.php:276` |
| management | Movie Reconciliation | tfbz-movie-reconciliation | `website/plugins/tfbz-movie-reconciliation/tfbz-movie-reconciliation.php:25` |
| options | TFIBuzzZone Newsroom | tfbz-official-news | `website/plugins/tfbz-official-news/tfbz-official-news.php:33` |
| management | TFIBuzzZone Data Health | tfbz-reporting-records | `website/plugins/tfbz-reporting-records/tfbz-reporting-records.php:298` |
| management | TFIBuzzZone Audit | tfibuzzzone-audit | `website/plugins/tfibuzzzone-audit/tfibuzzzone-audit.php:18` |
| management | TFIBuzzZone TMDB | tfibuzzzone-tmdb | `website/plugins/tfibuzzzone-tmdb/tfibuzzzone-tmdb.php:21` |
| management | TFIBuzzZone Critics | tfibz-critic-coverage | `website/plugins/tfibz-critic-coverage/tfibz-critic-coverage.php:125` |
| management | TMDB Historical Backfill | tmdb-backfill | `website/plugins/tmdb-backfill/tmdb-backfill.php:20` |

## Content types and groupings

| Kind | Name | Plugin | Where |
|---|---|---|---|
| post_type | wp_knowledge | 179a477a-813d-4255-8c88-1838549fff48-content | `website/plugins/179a477a-813d-4255-8c88-1838549fff48-content/seed-guidelines.php:25` |
| taxonomy | wp_knowledge_type | 179a477a-813d-4255-8c88-1838549fff48-content | `website/plugins/179a477a-813d-4255-8c88-1838549fff48-content/seed-guidelines.php:28` |
| post_type | tbz_theater_screen | tbz-theater-catalog | `website/plugins/tbz-theater-catalog/tbz-theater-catalog.php:17` |
| taxonomy | $slug | tfbz-catalog-foundation | `website/plugins/tfbz-catalog-foundation/tfbz-catalog-foundation.php:23` |
| post_type | tfbz_source_batch | tfbz-film-reporting | `website/plugins/tfbz-film-reporting/intake.php:4` |
| post_type | tfbz_movie | tfbz-film-universe | `website/plugins/tfbz-film-universe/tfbz-film-universe.php:12` |
| post_type | tfbz_person | tfbz-film-universe | `website/plugins/tfbz-film-universe/tfbz-film-universe.php:21` |
| taxonomy | tfbz_film_language | tfbz-film-universe | `website/plugins/tfbz-film-universe/tfbz-film-universe.php:29` |
| taxonomy | tfbz_film_genre | tfbz-film-universe | `website/plugins/tfbz-film-universe/tfbz-film-universe.php:34` |
| post_type | tfbz_critic_batch | tfbz-linked-critics | `website/plugins/tfbz-linked-critics/tfbz-linked-critics.php:53` |
| post_type | tfbz_bo_report | tfbz-reporting-records | `website/plugins/tfbz-reporting-records/tfbz-reporting-records.php:13` |
| post_type | tfbz_critic_review | tfbz-reporting-records | `website/plugins/tfbz-reporting-records/tfbz-reporting-records.php:19` |

