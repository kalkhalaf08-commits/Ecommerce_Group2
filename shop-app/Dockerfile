# الشرح بالعربي:
# PHP-FPM يعمل على المنفذ 9000، ويستقبل الطلبات من خادم nginx في حاوية أخرى.
# امتدادات PostgreSQL (pdo_pgsql) مطلوبة لأن قاعدة البيانات الأساسية PostgreSQL.
FROM php:8.4-fpm

WORKDIR /var/www

RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libpq-dev \
    zip \
    unzip \
    g++ \
    make \
    zlib1g-dev \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-install pdo_mysql pdo_pgsql pgsql mbstring exif pcntl bcmath gd sockets

# امتداد gRPC للتواصل مع خدمة المخزون (Spring Boot)
RUN pecl channel-update pecl.php.net \
    && pecl install grpc \
    && docker-php-ext-enable grpc

# Composer ينسخ من صورته الرسمية (لا يحتاج تثبيتاً على الجهاز)
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# أولاً ملفات الحزم فقط، حتى تُخزَّن طبقة التثبيت في الكاش ولا تتكرر عند كل تعديل كود
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-scripts --optimize-autoloader

# ثم بقية الكود (يشمل .env)
COPY . /var/www

COPY www.conf /usr/local/etc/php-fpm.d/www.conf
COPY opcache.ini /usr/local/etc/php/conf.d/opcache.ini
RUN mkdir -p storage/app/public storage/app/private storage/logs storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache
EXPOSE 9000
CMD ["php-fpm"]
