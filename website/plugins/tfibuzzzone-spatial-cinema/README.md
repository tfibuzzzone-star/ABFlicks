# TFIBuzzZone Spatial Cinema

This WordPress plugin modifies the public desktop homepage at 1024 CSS pixels and above. It uses the existing `#tfbzdh` shelf adapter, movie record type, critic meter sources, Play and My List actions, and header and footer. It reads the published catalog without migrations or writes to film data.

## Installation and activation

Upload the plugin ZIP from **Plugins → Add New Plugin → Upload Plugin** and activate it on the target WordPress installation. Deactivate the plugin to roll back.

The plugin includes its own desktop container rules. Existing responsive homepage assets and the WordPress/TMDB cinema and reviews plugins must remain active. The four-card rows keep additional original items available by horizontal scroll. The plugin retains the original header and footer contents and styling.

## Verification

Chromium used a saved, complete TFIBuzzZone response and inserted the assets at their intended WordPress positions. The fixture used valid placeholder images and eligible test releases to check layout independently of production asset availability.

- At 1440, 1920, and 5120 CSS pixels, the homepage remained in a centered 1440 px shell with no document-level horizontal overflow. Play and Save were identical in position and dimensions with scripts disabled and after hydration. The fixture supplied duplicate headings to verify each affected shelf displayed one title.
- With eligible data, eight full 2:3 posters and an edge preview were visible in each standard row. Four 3:4 cinema cards, four 16:9 collections, eight circular stars, and four 16:9 editorial cards filled their rows. The 390 px mobile hero matched the original and the plugin added no catalog cards there.
- Pointer checks verified scaled 3D tilt, moving specular sheen, and zero page overflow. Local 90-frame samples averaged 55–60 fps, with a 16.8 ms 95th-percentile frame interval. The animation respects reduced motion. Verify frame pacing with real artwork and site scripts on the target desktop before release.
- Upcoming shows only matched published Telugu records with source-backed future release dates and eligible portrait art. If the catalog contains fewer qualifying records than the target, the shelf displays the available items. For example, trailer thumbnails fail the added-card check. The fixture verified the rejection of non-poster art. The legacy shelves retain their existing artwork filters, and the plugin hides a card when its adapted image fails.
- The homepage fixture had three original Upcoming cards. The full WordPress query, eight real Upcoming posters, and crops with production artwork still require verification in WordPress.

## Version 0.2.0 desktop refinement

The hero bleeds to the viewport edges with its copy aligned to the 1440 px shell and 48 px gutters. Standard rails fit eight 2:3 cards with an 18 px gap and a ninth-card preview in the right gutter. In Cinemas fits five 3:4 cards. Collections and Latest Stories fit four 16:9 frames, with the story headlines below uncropped art.

Local Chromium compared the upgrade to the preceding plugin version. Desktop passed at 1440 × 900 and 1920 × 1080 with hero heights of 666 and 760 px, respectively. The 390 × 844, 768 × 1024, and 1023 px results matched the preceding layout. The full-row assertions used fixture inventory where the homepage did not supply enough titles.
