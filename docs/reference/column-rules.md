# Every grid column rule in the styles

Made by `tools/build_reference.py` from the code. Do not edit by hand; run the script again.

How to read them is in `docs/08-LAYOUT-AND-POSTERS-PER-ROW.md`.

| Package | Applies to | Screen | Columns | Where |
|---|---|---|---|---|
| abflicks-home | .prov | all widths | `grid-template-columns: repeat(auto-fit,minmax(150px,1fr))` | `website/plugins/abflicks-home/assets/film.css:31` |
| abflicks-home | .facts div | all widths | `grid-template-columns: 128px 1fr` | `website/plugins/abflicks-home/assets/film.css:39` |
| abflicks-home | .list a | all widths | `grid-template-columns: 104px 1fr` | `website/plugins/abflicks-home/assets/home.css:58` |
| abflicks-home | .crit | all widths | `grid-template-columns: 112px 1fr` | `website/plugins/abflicks-home/assets/home.css:71` |
| abflicks-home | .pill | all widths | `grid-template-columns: repeat(3,1fr)` | `website/plugins/abflicks-home/assets/home.css:83` |
| abflicks-home | .hit | all widths | `grid-template-columns: 54px 1fr 50px` | `website/plugins/abflicks-home/assets/home.css:92` |
| abflicks-home | .news | (min-width:860px) | `grid-template-columns: 1.35fr 1fr` | `website/plugins/abflicks-home/assets/home.css:104` |
| abflicks-home | .list a | (min-width:860px) | `grid-template-columns: 136px 1fr` | `website/plugins/abflicks-home/assets/home.css:104` |
| abflicks-home | .crit | (min-width:860px) | `grid-template-columns: 132px 1fr` | `website/plugins/abflicks-home/assets/home.css:106` |
| abflicks-home | the page behind matches the footer at the end */ footer .fl | all widths | `grid-template-columns: repeat(2,minmax(0,1fr))` | `website/plugins/abflicks-home/assets/home.css:123` |
| abflicks-home | footer .fl | (min-width:600px) | `grid-template-columns: repeat(5,max-content)` | `website/plugins/abflicks-home/assets/home.css:125` |
| abflicks-home | .pill | all widths | `grid-template-columns: repeat(3,1fr)` | `website/plugins/abflicks-home/assets/next.css:97` |
| abflicks-home | .hit | all widths | `grid-template-columns: 54px 1fr 44px` | `website/plugins/abflicks-home/assets/next.css:107` |
| abflicks-home | .hw | all widths | `grid-template-columns: repeat(4,1fr)` | `website/plugins/abflicks-home/assets/next.css:139` |
| abflicks-home | .hw | (min-width:700px) | `grid-template-columns: repeat(8,1fr)` | `website/plugins/abflicks-home/assets/next.css:146` |
| abflicks-home | the page behind matches the footer at the end */ footer .fl | all widths | `grid-template-columns: repeat(2,minmax(0,1fr))` | `website/plugins/abflicks-home/assets/next.css:153` |
| abflicks-home | footer .fl | (min-width:600px) | `grid-template-columns: repeat(5,max-content)` | `website/plugins/abflicks-home/assets/next.css:155` |
| tbz-booking | .tbz-film-grid, .tbz-results | all widths | `grid-template-columns: repeat(3, minmax(0, 1fr))` | `website/plugins/tbz-booking/assets/booking.css:92` |
| tbz-booking | .tbz-filters | all widths | `grid-template-columns: minmax(0, 2fr) repeat(2, minmax(0, 1fr))` | `website/plugins/tbz-booking/assets/booking.css:102` |
| tbz-booking | .tbz-venue-card | all widths | `grid-template-columns: 34px minmax(0, 1fr) auto` | `website/plugins/tbz-booking/assets/booking.css:112` |
| tbz-booking | .tbz-shows [data-shows] | all widths | `grid-template-columns: repeat(2, minmax(0, 1fr))` | `website/plugins/tbz-booking/assets/booking.css:128` |
| tbz-booking | .tbz-booking-grid | all widths | `grid-template-columns: minmax(0, 1fr) minmax(245px, .46fr)` | `website/plugins/tbz-booking/assets/booking.css:135` |
| tbz-booking | .tbz-results | (max-width: 800px) | `grid-template-columns: repeat(2, minmax(0, 1fr))` | `website/plugins/tbz-booking/assets/booking.css:183` |
| tbz-booking | .tbz-booking-grid | (max-width: 650px) | `grid-template-columns: minmax(0, 1fr)` | `website/plugins/tbz-booking/assets/booking.css:194` |
| tbz-booking | .tbz-film-grid | (max-width: 650px) | `grid-template-columns: minmax(0, 1fr)` | `website/plugins/tbz-booking/assets/booking.css:195` |
| tbz-booking | .tbz-film | (max-width: 650px) | `grid-template-columns: minmax(110px, .8fr) 1fr` | `website/plugins/tbz-booking/assets/booking.css:196` |
| tbz-booking | .tbz-filters | (max-width: 650px) | `grid-template-columns: repeat(2, minmax(0, 1fr))` | `website/plugins/tbz-booking/assets/booking.css:198` |
| tbz-booking | .tbz-results | (max-width: 440px) | `grid-template-columns: minmax(0, 1fr)` | `website/plugins/tbz-booking/assets/booking.css:206` |
| tbz-booking | .tbz-film | (max-width: 320px) | `grid-template-columns: minmax(90px, .72fr) minmax(0, 1fr)` | `website/plugins/tbz-booking/assets/booking.css:219` |
| tbz-booking | .tbz-view-grid.tbz-comparing | all widths | `grid-template-columns: repeat(2, minmax(0, 1fr))` | `website/plugins/tbz-booking/assets/booking.css:238` |
| tbz-booking | .tbz-view-grid.tbz-comparing | (max-width: 440px) | `grid-template-columns: minmax(0, 1fr)` | `website/plugins/tbz-booking/assets/booking.css:243` |
| tbz-booking | .tbz-layout-admin .tbz-layout-summary | all widths | `grid-template-columns: max-content minmax(0, 1fr)` | `website/plugins/tbz-booking/assets/layout-review.css:5` |
| tbz-booking | .tbz-layout-admin .tbz-chart-row | all widths | `grid-template-columns: 5rem repeat(var(--tbz-column-count), 3.2rem)` | `website/plugins/tbz-booking/assets/layout-review.css:10` |
| tbz-ott | .vault-hero | all widths | `grid-template-columns: minmax(0,1fr) auto` | `website/plugins/tbz-ott/assets/app.css:1` |
| tbz-ott | .pill-group | all widths | `grid-template-columns: 4.6rem minmax(0,1fr)` | `website/plugins/tbz-ott/assets/app.css:1` |
| tbz-ott | .vault-grid | all widths | `grid-template-columns: repeat(auto-fill,minmax(min(43%,160px),1fr))` | `website/plugins/tbz-ott/assets/app.css:1` |
| tbz-ott | .vault-dialog-film | all widths | `grid-template-columns: clamp(110px,24%,190px) minmax(0,1fr)` | `website/plugins/tbz-ott/assets/app.css:1` |
| tbz-ott | .vault-dialog dl | all widths | `grid-template-columns: auto minmax(0,1fr)` | `website/plugins/tbz-ott/assets/app.css:1` |
| tbz-ott | .theme-options | all widths | `grid-template-columns: repeat(auto-fit,minmax(140px,1fr))` | `website/plugins/tbz-ott/assets/app.css:1` |
| tbz-ott | .vault-hero | (max-width:767px) | `grid-template-columns: minmax(0,1fr)` | `website/plugins/tbz-ott/assets/app.css:1` |
| tbz-ott | .pill-group | (max-width:767px) | `grid-template-columns: minmax(0,1fr)` | `website/plugins/tbz-ott/assets/app.css:1` |
| tbz-ott | .theme-options | (max-width:767px) | `grid-template-columns: repeat(2,minmax(0,1fr))` | `website/plugins/tbz-ott/assets/app.css:1` |
| tbz-player | #tbz-player-modal dl | all widths | `grid-template-columns: 1fr 1fr` | `website/plugins/tbz-player/assets/player.css:320` |
| tbz-tools | .tbzs-workspace | all widths | `grid-template-columns: 130px minmax(0,1fr) minmax(176px,220px)` | `website/plugins/tbz-tools/assets/scanner.css:16` |
| tbz-tools | .tbzs-controls [data-role=suggestions] li | all widths | `grid-template-columns: 1fr 1fr` | `website/plugins/tbz-tools/assets/scanner.css:33` |
| tbz-tools | .tbzs-workspace | (max-width:780px) | `grid-template-columns: minmax(0,1fr)` | `website/plugins/tbz-tools/assets/scanner.css:41` |
| tbz-tools | .tbzs-grid | (max-width:780px) | `grid-template-columns: repeat(2,minmax(0,1fr))` | `website/plugins/tbz-tools/assets/scanner.css:41` |
| tfbz-catalog-foundation | .tfbz-cat-form | all widths | `grid-template-columns: repeat(auto-fit,minmax(150px,1fr))` | `website/plugins/tfbz-catalog-foundation/catalog.css:2` |
| tfbz-catalog-foundation | .tfbz-cat-grid | all widths | `grid-template-columns: repeat(auto-fill,minmax(min(100%,210px),1fr))` | `website/plugins/tfbz-catalog-foundation/catalog.css:7` |
| tfbz-catalog-foundation | .tfbz-cat-years-grid | all widths | `grid-template-columns: repeat(auto-fill,minmax(115px,1fr))` | `website/plugins/tfbz-catalog-foundation/catalog.css:11` |
| tfbz-catalog-foundation | .tfbz-cat-form | (max-width:560px) | `grid-template-columns: 1fr 1fr` | `website/plugins/tfbz-catalog-foundation/catalog.css:14` |
| tfbz-catalog-foundation | .tfbz-cat-grid | (max-width:560px) | `grid-template-columns: repeat(2,minmax(0,1fr))` | `website/plugins/tfbz-catalog-foundation/catalog.css:14` |
| tfbz-central-catalog | .tbz-hub-grid | all widths | `grid-template-columns: repeat(2,minmax(0,1fr))` | `website/plugins/tfbz-central-catalog/discovery.css:27` |
| tfbz-central-catalog | .tbz-hub-grid | (min-width:600px) | `grid-template-columns: repeat(3,minmax(0,1fr))` | `website/plugins/tfbz-central-catalog/discovery.css:29` |
| tfbz-central-catalog | .tbz-hub-grid | (min-width:840px) | `grid-template-columns: repeat(4,minmax(0,1fr))` | `website/plugins/tfbz-central-catalog/discovery.css:30` |
| tfbz-central-catalog | .tbz-hub-grid | (min-width:1100px) | `grid-template-columns: repeat(6,minmax(0,1fr))` | `website/plugins/tfbz-central-catalog/discovery.css:31` |
| tfbz-cinema-arcade | .tfbza__hero | all widths | `grid-template-columns: minmax(0,1.2fr) minmax(260px,.8fr)` | `website/plugins/tfbz-cinema-arcade/assets/arcade.css:4` |
| tfbz-cinema-arcade | .tfbza__status-row | all widths | `grid-template-columns: repeat(3,minmax(0,1fr))` | `website/plugins/tfbz-cinema-arcade/assets/arcade.css:4` |
| tfbz-cinema-arcade | .tfbza__game-grid | all widths | `grid-template-columns: repeat(3,minmax(0,1fr))` | `website/plugins/tfbz-cinema-arcade/assets/arcade.css:6` |
| tfbz-cinema-arcade | .tfbza__daily | all widths | `grid-template-columns: 45px 1fr auto` | `website/plugins/tfbz-cinema-arcade/assets/arcade.css:6` |
| tfbz-cinema-arcade | .tfbza__hud | all widths | `grid-template-columns: repeat(4,minmax(0,1fr))` | `website/plugins/tfbz-cinema-arcade/assets/arcade.css:8` |
| tfbz-cinema-arcade | .tfbza__answers | all widths | `grid-template-columns: repeat(2,minmax(0,1fr))` | `website/plugins/tfbz-cinema-arcade/assets/arcade.css:8` |
| tfbz-cinema-arcade | .tfbza__result-stats | all widths | `grid-template-columns: repeat(3,1fr)` | `website/plugins/tfbz-cinema-arcade/assets/arcade.css:10` |
| tfbz-cinema-arcade | .tfbza__editorial | all widths | `grid-template-columns: 1fr auto` | `website/plugins/tfbz-cinema-arcade/assets/arcade.css:10` |
| tfbz-cinema-arcade | .tfbza__hero | (max-width:980px) | `grid-template-columns: 1fr .72fr` | `website/plugins/tfbz-cinema-arcade/assets/arcade.css:12` |
| tfbz-cinema-arcade | .tfbza__daily | (max-width:980px) | `grid-template-columns: 36px 1fr` | `website/plugins/tfbz-cinema-arcade/assets/arcade.css:12` |
| tfbz-cinema-arcade | .tfbza__hero | (max-width:720px) | `grid-template-columns: 1fr` | `website/plugins/tfbz-cinema-arcade/assets/arcade.css:13` |
| tfbz-cinema-arcade | .tfbza__game-grid | (max-width:720px) | `grid-template-columns: 1fr` | `website/plugins/tfbz-cinema-arcade/assets/arcade.css:13` |
| tfbz-cinema-arcade | .tfbza__daily | (max-width:720px) | `grid-template-columns: 35px 1fr` | `website/plugins/tfbz-cinema-arcade/assets/arcade.css:13` |
| tfbz-cinema-arcade | .tfbza__editorial | (max-width:720px) | `grid-template-columns: 1fr` | `website/plugins/tfbz-cinema-arcade/assets/arcade.css:13` |
| tfbz-cinema-arcade | .tfbza__answers | (max-width:720px) | `grid-template-columns: 1fr` | `website/plugins/tfbz-cinema-arcade/assets/arcade.css:13` |
| tfbz-cinema-arcade | .tfbza__hud | (max-width:420px) | `grid-template-columns: repeat(2,minmax(0,1fr))` | `website/plugins/tfbz-cinema-arcade/assets/arcade.css:14` |
| tfbz-film-credits | .tfbz-film-credits ul | all widths | `grid-template-columns: repeat(auto-fill,minmax(min(100%,5.5rem),1fr))` | `website/plugins/tfbz-film-credits/credits.css:1` |
| tfbz-film-credits | .tfbz-film-credits ul | (max-width: 600px) | `grid-template-columns: repeat(auto-fill,minmax(min(100%,4.45rem),1fr))` | `website/plugins/tfbz-film-credits/credits.css:26` |
| tfbz-film-credits | #dz-cast.tfbz-film-credits ul.tfbz-featured | all widths | `grid-template-columns: repeat(4,minmax(0,1fr))` | `website/plugins/tfbz-film-credits/credits.css:40` |
| tfbz-film-credits | #dz-cast ul.tfbz-remaining | all widths | `grid-template-columns: repeat(auto-fit,minmax(min(100%,9rem),1fr))` | `website/plugins/tfbz-film-credits/credits.css:43` |
| tfbz-film-credits | #dz-cast ul.tfbz-remaining li > * | all widths | `grid-template-columns: auto 1fr` | `website/plugins/tfbz-film-credits/credits.css:44` |
| tfbz-film-universe | .tfbzfu-hero-inner | all widths | `grid-template-columns: minmax(215px,.34fr) minmax(0,1fr)` | `website/plugins/tfbz-film-universe/film-universe.css:10` |
| tfbz-film-universe | .tfbzfu-ratinggrid | all widths | `grid-template-columns: repeat(2,minmax(0,1fr))` | `website/plugins/tfbz-film-universe/film-universe.css:35` |
| tfbz-film-universe | .tfbzfu-bo-grid | all widths | `grid-template-columns: 1.3fr 1fr 1fr` | `website/plugins/tfbz-film-universe/film-universe.css:48` |
| tfbz-film-universe | .tfbzfu-people-grid | all widths | `grid-template-columns: repeat(3,minmax(0,1fr))` | `website/plugins/tfbz-film-universe/film-universe.css:54` |
| tfbz-film-universe | .tfbzfu-media-grid | all widths | `grid-template-columns: minmax(150px,260px) 1fr` | `website/plugins/tfbz-film-universe/film-universe.css:62` |
| tfbz-film-universe | .tfbzfu-facts | all widths | `grid-template-columns: repeat(3,minmax(0,1fr))` | `website/plugins/tfbz-film-universe/film-universe.css:66` |
| tfbz-film-universe | .tfbzfu-person-hero | all widths | `grid-template-columns: minmax(190px,.4fr) 1fr` | `website/plugins/tfbz-film-universe/film-universe.css:70` |
| tfbz-film-universe | .tfbzfu-filmography | all widths | `grid-template-columns: repeat(2,minmax(0,1fr))` | `website/plugins/tfbz-film-universe/film-universe.css:74` |
| tfbz-film-universe | .tfbzfu-movies-grid | all widths | `grid-template-columns: repeat(4,minmax(0,1fr))` | `website/plugins/tfbz-film-universe/film-universe.css:90` |
| tfbz-film-universe | .tfbzfu-hero-inner | (max-width:850px) | `grid-template-columns: 200px 1fr` | `website/plugins/tfbz-film-universe/film-universe.css:104` |
| tfbz-film-universe | .tfbzfu-people-grid | (max-width:850px) | `grid-template-columns: repeat(2,minmax(0,1fr))` | `website/plugins/tfbz-film-universe/film-universe.css:104` |
| tfbz-film-universe | .tfbzfu-movies-grid | (max-width:850px) | `grid-template-columns: repeat(3,minmax(0,1fr))` | `website/plugins/tfbz-film-universe/film-universe.css:104` |
| tfbz-film-universe | .tfbzfu-bo-grid | (max-width:850px) | `grid-template-columns: 1fr 1fr` | `website/plugins/tfbz-film-universe/film-universe.css:104` |
| tfbz-film-universe | .tfbzfu-hero-inner | (max-width:650px) | `grid-template-columns: 125px 1fr` | `website/plugins/tfbz-film-universe/film-universe.css:105` |
| tfbz-film-universe | .tfbzfu-facts | (max-width:650px) | `grid-template-columns: 1fr` | `website/plugins/tfbz-film-universe/film-universe.css:105` |
| tfbz-film-universe | .tfbzfu-media-grid | (max-width:650px) | `grid-template-columns: 90px 1fr` | `website/plugins/tfbz-film-universe/film-universe.css:105` |
| tfbz-film-universe | .tfbzfu-person-hero | (max-width:650px) | `grid-template-columns: 100px 1fr` | `website/plugins/tfbz-film-universe/film-universe.css:105` |
| tfbz-film-universe | .tfbzfu-filmography | (max-width:650px) | `grid-template-columns: 1fr` | `website/plugins/tfbz-film-universe/film-universe.css:105` |
| tfbz-film-universe | .tfbzfu-movies-grid | (max-width:650px) | `grid-template-columns: repeat(2,minmax(0,1fr))` | `website/plugins/tfbz-film-universe/film-universe.css:105` |
| tfbz-film-universe | .tfbzfu-hero-inner | (max-width:400px) | `grid-template-columns: 1fr` | `website/plugins/tfbz-film-universe/film-universe.css:106` |
| tfbz-film-universe | .tfbzfu-media-grid | (max-width:400px) | `grid-template-columns: 1fr` | `website/plugins/tfbz-film-universe/film-universe.css:106` |
| tfbz-film-universe | .tfbzfu-person-hero | (max-width:400px) | `grid-template-columns: 1fr` | `website/plugins/tfbz-film-universe/film-universe.css:106` |
| tfbz-film-universe | .tfbzfu-meter-film | all widths | `grid-template-columns: minmax(130px,260px) minmax(0,1fr)` | `website/plugins/tfbz-film-universe/film-universe.css:111` |
| tfbz-film-universe | .tfbzfu-meter-pair | all widths | `grid-template-columns: repeat(2,minmax(0,1fr))` | `website/plugins/tfbz-film-universe/film-universe.css:117` |
| tfbz-film-universe | .tfbzfu-boxoffice-scores | all widths | `grid-template-columns: 1.25fr 1fr 1fr` | `website/plugins/tfbz-film-universe/film-universe.css:125` |
| tfbz-film-universe | .tfbzfu-meter-film | (max-width:720px) | `grid-template-columns: 120px minmax(0,1fr)` | `website/plugins/tfbz-film-universe/film-universe.css:133` |
| tfbz-film-universe | .tfbzfu-boxoffice-scores | (max-width:720px) | `grid-template-columns: repeat(2,minmax(0,1fr))` | `website/plugins/tfbz-film-universe/film-universe.css:133` |
| tfbz-film-universe | .tfbzfu-meter-film | (max-width:460px) | `grid-template-columns: 90px minmax(0,1fr)` | `website/plugins/tfbz-film-universe/film-universe.css:134` |
| tfbz-film-universe | .tfbzfu-meter-pair | (max-width:460px) | `grid-template-columns: 1fr` | `website/plugins/tfbz-film-universe/film-universe.css:134` |
| tfbz-homepage | .tfbz-cinematic-home .wp-site-blocks | all widths | `grid-template-columns: minmax(0, 1fr)` | `website/plugins/tfbz-homepage/home.css:40` |
| tfbz-homepage | body.tfbz-cinematic-home #tfbzdh.tfbz-home-upgrade #dh-mega details[open] .dh-mp | (min-width: 768px) and (max-width: 1199px) | `grid-template-columns: repeat(2, minmax(0, 1fr))` | `website/plugins/tfbz-homepage/home.css:239` |
| tfbz-homepage | body.tfbz-cinematic-home #tfbzdh.tfbz-home-upgrade :is(.dh-row, #dh-picks .dh-prow).tfbz-poster-shelf | all widths | `grid-auto-columns: calc((100% - var(--home-gaps) * var(--home-gap)) / var(--home-columns)) !important` | `website/plugins/tfbz-homepage/home.css:246` |
| tfbz-homepage | body.tfbz-cinematic-home :is(#tfbzdh, main) .tz3-latest-news #tfbz-home-story-grid | (min-width: 768px) and (max-width: 1199px) | `grid-template-columns: repeat(2, minmax(0, 1fr)) !important` | `website/plugins/tfbz-homepage/home.css:497` |
| tfbz-homepage | .tfbz-separate-shelves .tfbz-home-primary | all widths | `grid-template-columns: minmax(0, 1fr)` | `website/plugins/tfbz-homepage/home.css:585` |
| tfbz-homepage | data-tfbz-refined] :is(.dh-brands, .dh-yrow, #dh-stars .dh-strow, #tfbz-latest-stories #tfbz-home-story-grid) | all widths | `grid-template-columns: none !important` | `website/plugins/tfbz-homepage/refinement.css:569` |
| tfbz-navigation-search | r #tfbz-mobile-quick-links.tfbz-enhanced-links, html body .tfbz-site-header .tfbz-pills.tfbz-enhanced-links | (max-width: 900px) | `grid-template-columns: repeat(4, minmax(0, 1fr))` | `website/plugins/tfbz-navigation-search/interface.css:1` |
| tfbz-navigation-search | .tfbz-result-list | all widths | `grid-template-columns: repeat(2, minmax(0, 1fr))` | `website/plugins/tfbz-navigation-search/interface.css:109` |
| tfbz-navigation-search | .tfbz-result-card | all widths | `grid-template-columns: 56px minmax(0, 1fr)` | `website/plugins/tfbz-navigation-search/interface.css:118` |
| tfbz-navigation-search | .tfbz-result-list | (max-width: 600px) | `grid-template-columns: minmax(0, 1fr)` | `website/plugins/tfbz-navigation-search/interface.css:169` |
| tfbz-obsidian | .tfbz-obsidian #tfbzdh .tfbz-showtimes-grid | (min-width: 900px) | `grid-template-columns: repeat(3,minmax(0,1fr)) !important` | `website/plugins/tfbz-obsidian/assets/obsidian.css:299` |
| tfbz-obsidian | .tfbz-obsidian #tfbzdh .tfbz-showtimes-grid | (max-width: 599px) | `grid-template-columns: repeat(auto-fit,minmax(min(100%,200px),1fr)) !important` | `website/plugins/tfbz-obsidian/assets/obsidian.css:305` |
| tfbz-obsidian | .tfbz-obsidian .tfbz-meter-critic > ul | all widths | `grid-template-columns: repeat(auto-fit, minmax(min(100%, 210px), 1fr))` | `website/plugins/tfbz-obsidian/assets/obsidian.css:308` |
| tfbz-obsidian | .tfbz-obsidian #tfbzdh | (min-width:900px) | `grid-template-columns: minmax(0,1fr) !important` | `website/plugins/tfbz-obsidian/assets/obsidian.css:403` |
| tfbz-obsidian | .tfbz-obsidian #tfbzdh :is(.tfbz-poster-shelf, .dh-brands, .dh-strow, #tfbz-home-story-grid) | (prefers-reduced-motion: no-preference) | `grid-template-columns: none !important` | `website/plugins/tfbz-obsidian/assets/obsidian.css:838` |
| tfbz-obsidian | #tbz-player-modal dl | all widths | `grid-template-columns: 1fr 1fr` | `website/plugins/tfbz-obsidian/assets/player/player.css:310` |
| tfibuzzzone-spatial-cinema | & :is(.tfbz-poster-shelf, .dh-brands, .dh-strow, #tfbz-home-story-grid) | (min-width: 1024px) | `grid-template-columns: none !important` | `website/plugins/tfibuzzzone-spatial-cinema/assets/desktop.css:299` |
| tfibuzzzone-spatial-cinema | & :is(#dh-panel-0 .tfbz-poster-shelf, #dh-collection-title-cards.dh-brands, #tfbz-home-story-grid) | (min-width: 1024px) | `grid-template-columns: repeat(4, var(--tbz-cinema-w)) !important` | `website/plugins/tfibuzzzone-spatial-cinema/assets/desktop.css:327` |
| tfibuzzzone-spatial-cinema | & #dh-sst-cards.dh-strow | (min-width: 1024px) | `grid-auto-columns: var(--tbz-poster-w) !important` | `website/plugins/tfibuzzzone-spatial-cinema/assets/desktop.css:339` |
| tmdb-backfill | .tfbz-detail-intro.has-art | all widths | `grid-template-columns: minmax(120px, 224px) minmax(0, 1fr)` | `website/plugins/tmdb-backfill/movie-detail.css:36` |
| tmdb-backfill | .tfbz-detail-columns | all widths | `grid-template-columns: minmax(0, 3fr) minmax(0, 2fr)` | `website/plugins/tmdb-backfill/movie-detail.css:59` |
| tmdb-backfill | .tfbz-detail-intro.has-art, .tfbz-detail-columns | (max-width: 720px) | `grid-template-columns: minmax(0, 1fr)` | `website/plugins/tmdb-backfill/movie-detail.css:82` |
| 179a477a-813d-4255-8c88-1838549fff48 | ly of the title and action widths. */ .site-header-shell .header-archetype--bar-center-cta .header-bar-center | all widths | `grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr)` | `website/theme/179a477a-813d-4255-8c88-1838549fff48/assets/header/header.css:421` |
| 179a477a-813d-4255-8c88-1838549fff48 | .site-header-shell .header-archetype--bar-center-cta .header-bar-center | (max-width: 782px) | `grid-template-columns: minmax(0, 1fr) auto auto` | `website/theme/179a477a-813d-4255-8c88-1838549fff48/assets/header/header.css:455` |
| 179a477a-813d-4255-8c88-1838549fff48 | ion across the space after the site title. */ .site-header-shell .header-archetype--spread-nav .header-spread | all widths | `grid-template-columns: auto minmax(0, 1fr)` | `website/theme/179a477a-813d-4255-8c88-1838549fff48/assets/header/header.css:464` |
| 179a477a-813d-4255-8c88-1838549fff48 | .site-header-shell .header-archetype--spread-nav .header-spread | (max-width: 782px) | `grid-template-columns: minmax(0, 1fr) auto` | `website/theme/179a477a-813d-4255-8c88-1838549fff48/assets/header/header.css:506` |
| 179a477a-813d-4255-8c88-1838549fff48 | /* Stack cards below the header while scrolling. */ .sticky-stack.sticky-stack--ready | screen and (prefers-reduced-motion: no-preference) | `grid-template-columns: minmax(0, 1fr)` | `website/theme/179a477a-813d-4255-8c88-1838549fff48/assets/motion/motion.css:470` |

