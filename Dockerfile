FROM mirror.gcr.io/library/composer:2 AS composer

FROM mirror.gcr.io/library/ubuntu:24.04

RUN apt-get update \
    && DEBIAN_FRONTEND=noninteractive TZ=Europe/Moscow apt-get install -y --no-install-recommends \
       ca-certificates curl git nano php8.3-cli php8.3-curl php8.3-mbstring \
       php8.3-sqlite3 php8.3-xdebug php8.3-xml tzdata unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY docker/xdebug.ini /etc/php/8.3/cli/conf.d/99-local-xdebug.ini

WORKDIR /workspace/app
