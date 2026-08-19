# Image de développement : PHP 8.3 officiel, plus Composer et le Symfony CLI.
FROM php:8.3-cli

COPY --from=composer/composer:2-bin /composer /usr/local/bin/composer
COPY --from=ghcr.io/symfony-cli/symfony-cli:latest /usr/local/bin/symfony /usr/local/bin/symfony

# pdo_mysql (Doctrine) et zip (Composer) manquent dans l'image de base.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libzip-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql zip \
    && rm -rf /var/lib/apt/lists/*

# Le conteneur tourne avec l'UID de l'hôte : Composer et le Symfony CLI écrivent dans /tmp.
ENV HOME=/tmp \
    COMPOSER_HOME=/tmp/composer \
    XDG_CONFIG_HOME=/tmp/config \
    XDG_DATA_HOME=/tmp/data

WORKDIR /app
