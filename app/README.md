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

Plain http is allowed only in debug builds.

## Push

Push needs `android/app/google-services.json` from the Firebase project `theline-dashboard` (never committed).
Without it the app builds and works by polling, and shows the "push off" banner.
