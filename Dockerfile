# SkyNet — container image for Render (or any Docker host).
# Pure PHP, no Composer/database/build step, so the official PHP CLI image is
# all we need.
FROM php:8.3-cli

WORKDIR /app
COPY . /app

# Render injects $PORT at runtime; default to 10000 for local `docker run`.
ENV PORT=10000
EXPOSE 10000

# PHP's built-in server serves existing files (e.g. /assets/*) directly and
# falls back to public/index.php for unknown paths — identical to local dev,
# so no nginx/apache rewrite rules are needed.
CMD ["sh", "-c", "php -S 0.0.0.0:${PORT} -t public"]
