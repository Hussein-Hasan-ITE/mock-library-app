# ---------------------------------------------------------------------
# The image for the Laravel app (used by the "app" and "scheduler"
# services). docs/DOCKER.md explains every line.
# ---------------------------------------------------------------------

# Start from the official PHP 8.4 image (command-line version).
FROM php:8.4-cli

# System libraries + the PHP extensions Laravel and MySQL need.
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip curl libzip-dev libicu-dev \
    && docker-php-ext-install pdo_mysql zip intl bcmath pcntl \
    && rm -rf /var/lib/apt/lists/*

# Copy the Composer program from the official Composer image.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# All following commands (and `docker compose exec`) run in this folder.
WORKDIR /var/www/html

# The start-up script. sed removes Windows line endings (CRLF) in case
# Git converted the file, which would otherwise break the script.
COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint && chmod +x /usr/local/bin/entrypoint

# The port `php artisan serve` listens on inside the container.
EXPOSE 8000

ENTRYPOINT ["entrypoint"]
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
