FROM dunglas/frankenphp:1-php8.4-alpine

WORKDIR /app

RUN apk add --no-cache ca-certificates nodejs npm \
    && update-ca-certificates \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf '\nupload_max_filesize=4M\npost_max_size=5M\n' >> "$PHP_INI_DIR/php.ini" \
    && install-php-extensions pdo_mysql mysqli curl mbstring fileinfo

COPY . /app
RUN npm install --prefix /app --omit=dev --no-audit --no-fund
COPY Caddyfile /etc/caddy/Caddyfile
RUN rm /app/Caddyfile

ENV PORT=80
ENV APP_STORAGE=vercel_blob

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
