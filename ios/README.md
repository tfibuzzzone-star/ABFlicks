# ABFlicks for iPhone

A native app for iOS 17 and later: Home, Dates, My List, Search, release reminders and a countdown widget.

| Folder | What it is |
|---|---|
| `Core/` | The engine: reads the site's feed, counts days on India time, My List, reminders. Tested without an iPhone: `cd Core && swift test` |
| `App/` | The screens |
| `Widget/` | The home screen and lock screen widget |
| `Shared/` | File places the app and widget both use |
| `project.yml` | Makes the Xcode project |

## Build on a Mac

You need Xcode with an iOS simulator (checked with Xcode 26.3) and [Homebrew](https://brew.sh). Nothing else is tied to one computer.

1. `brew install xcodegen`, then `xcodegen` in this folder, then open `ABFlicks.xcodeproj`. The Xcode project is made fresh each time, so it is not in the repository.
2. Put your Apple team number in `project.yml` under `DEVELOPMENT_TEAM`, or choose the team in Xcode.
3. Run on a simulator or an iPhone. A simulator needs no team number.

To open every screen and save pictures of them in `/tmp/shots`, run the `Screens` scheme's tests in Xcode.
An online build never starts by itself here: GitHub > Actions > iPhone app > Run workflow. It may cost money. In the older repository `abflicks-homepage-draft`, changing `build-request.txt` starts one.

The app needs the feed in `website/plugins/abflicks-home/inc/app.php`. It is live on abflicks.com since plugin version 1.8.4 (better search order since 1.8.5).
`Core/Tests/CoreTests/Fixtures` holds real answers from the test site; `php tests/app.php` writes them again (then change the test address to `https://abflicks.com`).

## Before the App Store

- Permission to use the posters and photos, and a film data plan that covers an app.
- Trademark check of the name and icon.
- A privacy policy page that also covers the app. The app collects nothing and has no accounts.

## What has been checked

- The engine (`Core/`) compiles, and its 9 tests pass, on Linux with Swift 6.2.3.
- The feed passes the 16 checks in `tests/app.php` on the test site.
- On a Mac with Xcode 26.3 (24 December 2026): the app and widget build, the 9 engine tests pass, and the `Screens` test opens every main screen on an iPhone 17 simulator with the live feed.
- The medium home screen widget was seen working on a simulator. The small and lock screen widgets, a reminder arriving, and a real iPhone have not been checked.
