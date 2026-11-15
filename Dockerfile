FROM php:8.4-apache
RUN apt-get update && apt-get install -y --no-install-recommends \
    libzip-dev unzip git libpng-dev libjpeg-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install gd mysqli pdo pdo_mysql zip \
    && a2enmod rewrite && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && echo '<Directory /var/www/html/public>\n AllowOverride All\n Require all granted\n</Directory>' > /etc/apache2/conf-available/public.conf \
    && a2enconf public
COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-interaction --prefer-dist || true
COPY . .
RUN chown -R www-data:www-data /var/www/html && chmod -R 755 /var/www/html
EXPOSE 80
