# Pointkeeper Card

The Lovelace card for Pointkeeper: the kids' Board on the fridge iPad. It reads the
Pointkeeper MQTT entities and sends Commands back through Home Assistant.

## Install with HACS

1. In HACS, open the menu (top right) and choose **Custom repositories**.
2. Add `https://github.com/Indemnity83/pointkeeper` with type **Dashboard**.
3. Find **Pointkeeper Card** in HACS and choose **Download**. HACS installs
   `pointkeeper-card.js` from the latest release and registers it as a dashboard resource
   (`/hacsfiles/pointkeeper/pointkeeper-card.js`, type JavaScript module). If your
   dashboards are in YAML mode, add that resource yourself.
4. Reload the browser on the fridge iPad.
5. Edit the fridge dashboard, add a card, and pick **Pointkeeper**, or add it in YAML:

   ```yaml
   type: custom:pointkeeper-card
   # title: Chores   # optional header
   ```

Updates show up in HACS when a new release is published.

## Develop

```sh
npm ci
npm test          # vitest
npm run typecheck
npm run build     # writes dist/pointkeeper-card.js
npm run dev       # watch + serve demo.html
```

## Release

HACS looks for the card file in the repository root, a root `dist/` directory, or the
latest GitHub release's assets. The card lives in `resources/ha/`, so it ships as a release asset.

1. Bump `version` in `resources/ha/package.json` and merge it.
2. Tag that commit `card-v<version>` (for example `card-v0.2.0`) and push the tag.
3. The **Release card** workflow checks that the tag matches the version, runs the tests,
   builds, and publishes a GitHub release with `pointkeeper-card.js` attached, marked
   latest.

HACS installs from whichever release GitHub marks **latest**. Any other release in this
repository must carry `pointkeeper-card.js` too, or be published as not-latest.
