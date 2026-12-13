ARG NODE_VERSION=24

FROM node:${NODE_VERSION}-alpine AS deps

WORKDIR /app

ENV COREPACK_ENABLE_DOWNLOAD_PROMPT=0
RUN corepack enable

COPY package.json pnpm-lock.yaml pnpm-workspace.yaml ./
RUN pnpm install --frozen-lockfile

# Lokaal ontwikkelen (docker-compose.yml): Vite met de code als volume.
FROM deps AS dev

COPY . .

EXPOSE 5173

CMD ["pnpm", "dev", "--host", "0.0.0.0"]

# De Vue-app bouwen tot gewone bestanden in dist/.
FROM deps AS build

COPY . .
RUN pnpm build-only

# Online (compose.prod.yml): Caddy toont de gebouwde app en stuurt de rest door naar de backend,
# zoals Vite dat lokaal doet. Zie docker/Caddyfile. Geen HTTPS hier: dat doet Cloudflare.
FROM caddy:2.11-alpine AS production

ENV INTERNAL_PORT=8080 \
    BACKEND_UPSTREAM=backend:8080

RUN apk upgrade --no-cache \
    && addgroup -S -g 10001 web \
    && adduser -S -D -H -u 10001 -G web web \
    && chown -R web:web /data /config

COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY --from=build --chown=web:web /app/dist /srv

USER web

EXPOSE 8080

HEALTHCHECK --interval=15s --timeout=5s --start-period=10s --retries=3 \
    CMD wget --quiet --spider "http://127.0.0.1:${INTERNAL_PORT}/healthz" || exit 1
