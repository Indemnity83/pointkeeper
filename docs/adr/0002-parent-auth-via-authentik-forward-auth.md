# Parent authentication is Authentik forward-auth, not an app login

The Parent Admin has no login of its own: Traefik authenticates every request against Authentik and the app trusts the `X-authentik-username` header to identify which parent is acting (recorded on Corrections and Cash-outs). There is no Fortify or app-side login, so the app must only listen on the internal Docker network — reaching it around Traefik would bypass authentication entirely. Kids never authenticate; they act only through the Board in Home Assistant.
