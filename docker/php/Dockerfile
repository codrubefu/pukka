FROM php:8.4-fpm-bookworm

ARG UID=1000
ARG GID=1000

ENV ACCEPT_EULA=Y \
    COMPOSER_ALLOW_SUPERUSER=0 \
    COMPOSER_HOME=/tmp/composer

# System dependencies + Microsoft ODBC Driver 18 for SQL Server
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        ca-certificates curl gnupg git unzip libzip-dev libicu-dev unixodbc-dev \
    && curl -fsSL https://packages.microsoft.com/keys/microsoft.asc \
        | gpg --dearmor -o /usr/share/keyrings/microsoft-prod.gpg \
    && curl -fsSL https://packages.microsoft.com/config/debian/12/prod.list \
        > /etc/apt/sources.list.d/mssql-release.list \
    && apt-get update \
    && apt-get install -y --no-install-recommends msodbcsql18 mssql-tools18 \
    && rm -rf /var/lib/apt/lists/* \
    # Reuse SQL Server connections between requests (each new one costs several round trips)
    && sed -i '/^Driver=/a CPTimeout=120' /etc/odbcinst.ini \
    && printf '\n[ODBC]\nPooling=Yes\n' >> /etc/odbcinst.ini

ENV PATH="${PATH}:/opt/mssql-tools18/bin"

# PHP extensions
RUN pecl install sqlsrv pdo_sqlsrv \
    && docker-php-ext-enable sqlsrv pdo_sqlsrv \
    && docker-php-ext-install zip intl opcache bcmath pcntl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini

# Non-root user matching the host UID/GID so bind-mounted files stay owned by you
RUN groupadd -g ${GID} app && useradd -u ${UID} -g ${GID} -m -s /bin/bash app \
    && sed -i 's/^user = www-data/user = app/; s/^group = www-data/group = app/' /usr/local/etc/php-fpm.d/www.conf

WORKDIR /var/www/html
USER app

EXPOSE 9000
CMD ["php-fpm"]
