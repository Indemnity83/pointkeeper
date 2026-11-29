# Standalone Laravel app, talking to Home Assistant only over MQTT

Pointkeeper runs as a standalone Laravel app (Livewire + Flux for the Parent Admin) on the household Docker host — two compose services from one image: web, and an MQTT listener that also drives Rollover — not as a Home Assistant add-on. Home Assistant sees it only through MQTT Discovery sensors, and the fridge Board — a custom Lovelace card — completes Tasks by calling HA's `mqtt.publish`, never by calling the app directly. We chose Laravel because the Parent Admin is the bulk of the product and we already have a Livewire + Flux design language (from Bad Moon Shooting) to replicate; and standalone because the household already exposes services via Traefik + Authentik but does not expose Home Assistant, which removes the add-on's main advantage (Ingress-based remote access).

## Considered Options

- **Node + TypeScript HA add-on** (spiked in `spikes/node-addon/`, since removed; it lives in git history, e.g. `git show 38a1938:spikes/node-addon`): one process, 47 MB image, 65 MiB idle, MQTT credentials from the Supervisor — but a hand-built admin estimated at 1.5–3 weeks, and parent phones would need the VPN to reach the Ingress panel.
- **Filament for the Parent Admin** (spiked in `spikes/laravel/`, likewise removed and in git history): the fastest admin (est. 3–5 days), rejected as clunky in favour of Livewire + Flux following the Bad Moon Shooting design language.
- **Laravel as an HA add-on**: multi-process inside one container plus an unverified Livewire-under-Ingress path-prefix risk.
- **Card calling the app's REST API directly**: needs CORS, an app URL reachable from the iPad, and an API token stored in card config readable by any HA user.

## Consequences

- The app cannot be serve-only: the listener process holds the MQTT subscription and the Rollover tick. Rollover is keyed by household date so the tick timing doesn't matter and catch-up after downtime is the same code path.
- Any HA user can publish to the command topics. Acceptable under the honor system.
- The card is stack-agnostic; it depends only on the MQTT contract.
