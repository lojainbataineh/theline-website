# theline_dashboard

The Line Coffee House shop dashboard (Baianati): the team's Android app for live orders, waiter calls and pushes.
Built from Baianati's JO LION dashboard app; see `docs/MIGRATION-LOG.md` (Step 8) and `docs/API.md`.

## Build

The site address is set per build with `API_BASE`:

```bash
# Local test site, seen from the Android emulator (default)
flutter build apk --debug

# The real domain, when the site is live
flutter build apk --release --dart-define=API_BASE=https://<shop domain>
```

Plain http is allowed only in debug builds, so a release build needs the real `https://` domain.

## Release signing

Release builds are signed with The Line's own upload key, never the debug key. Nothing of it is in this repository:

| File | Where |
|---|---|
| Keystore (PKCS12, alias `theline-upload`) | `~/baianati-secrets/theline/theline-upload.jks` |
| Its path, alias and passwords | `~/baianati-secrets/theline/key.properties` (`storeFile`, `keyAlias`, `storePassword`, `keyPassword`) |

- `android/app/build.gradle.kts` reads `key.properties` from that folder. To use another place, for example a
  build server, set `THELINE_KEY_PROPERTIES` to the file's full path.
- Without the file a release build stops with "Release signing: … was not found". Debug builds do not need it.
- Certificate SHA-256: `A6:E7:B4:8C:88:EA:28:F1:32:6E:58:C9:C0:6F:1D:02:C0:D0:44:F3:43:5B:F8:BE:3B:27:2C:F9:05:F6:2B:A1`.
- **Back up both files** (for example in Baianati's password manager). Every update of the installed app must be
  signed with this same key; a lost key means uninstalling the app on every staff phone and installing it again.

## Push

Push needs `android/app/google-services.json` from the Firebase project `theline-dashboard` (never committed).
Without it the app builds and works by polling, and shows the "push off" banner.
