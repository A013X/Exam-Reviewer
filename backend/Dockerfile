FROM php:8.4-cli-alpine

# PHP extensions: PostgreSQL driver and intl (used by Symfony).
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_pgsql intl zip

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Install dependencies first so Docker caches them while only the code changes.
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-scripts --no-interaction --prefer-dist

COPY . .
RUN composer dump-autoload && mkdir -p var && chmod -R a+rw var

EXPOSE 8000

# Run pending migrations, then serve the API. The PHP built-in server is fine
# for local development; production would use PHP-FPM behind a web server.
CMD ["sh", "-c", "php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration && php -d variables_order=EGPCS -S 0.0.0.0:8000 -t public"]
