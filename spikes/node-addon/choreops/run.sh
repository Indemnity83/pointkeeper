#!/usr/bin/with-contenv bashio
# s6-overlay (/init) runs this as the container CMD. with-contenv exposes SUPERVISOR_TOKEN and TZ.
# Config (options.json, Supervisor MQTT service) is read by the app itself so it also runs outside HA.
bashio::log.info "Starting ChoreOps"
cd /app
exec node --disable-warning=ExperimentalWarning src/main.ts
