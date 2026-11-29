# Since Supervisor 2026.04 BUILD_FROM is no longer passed by default -> give it a default.
ARG BUILD_FROM=ghcr.io/home-assistant/base:3.24
FROM ${BUILD_FROM} AS build
RUN apk add --no-cache nodejs npm
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY src ./src
COPY card ./card
RUN npm run build:card && npm prune --omit=dev

FROM ${BUILD_FROM}
ARG BUILD_ARCH
ARG BUILD_VERSION=0.1.0
RUN apk add --no-cache nodejs
WORKDIR /app
COPY --from=build /app/node_modules ./node_modules
COPY --from=build /app/dist ./dist
COPY package.json ./
COPY src ./src
COPY run.sh /run.sh
RUN chmod a+x /run.sh
LABEL io.hass.version="${BUILD_VERSION}" io.hass.arch="${BUILD_ARCH}" io.hass.type="app"
CMD [ "/run.sh" ]
