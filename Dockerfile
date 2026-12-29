FROM php:8.4-apache

# System dependencies, PHP extensions, and Node.js 22 (required for Vite 8)
RUN apt-get update && apt-get install -y --no-install-recommends \
        ca-certificates \
        curl \
        git \
        unzip \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libpq-dev \
        libsqlite3-dev \
        libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        gd \
        intl \
        mbstring \
        opcache \
        pdo_mysql \
        pdo_pgsql \
        pdo_sqlite \
        zip \
    && curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Enable PHP OPcache & realpath cache for production speed
RUN { \
        echo "opcache.enable=1"; \
        echo "opcache.memory_consumption=128"; \
        echo "opcache.interned_strings_buffer=16"; \
        echo "opcache.max_accelerated_files=10000"; \
        echo "opcache.validate_timestamps=0"; \
        echo "realpath_cache_size=4096K"; \
        echo "realpath_cache_ttl=600"; \
    } > /usr/local/etc/php/conf.d/opcache.ini

# Enable Apache rewrite, gzip compression, browser cache headers & point DocumentRoot to Laravel public/
RUN a2enmod rewrite headers deflate expires \
    && sed -i 's|/var/www/html|/var/www/html/public|g' /etc/apache2/sites-available/000-default.conf \
    && printf '<Directory /var/www/html/public>\n    Options -Indexes +FollowSymLinks\n    AllowOverride All\n    Require all granted\n</Directory>\n<IfModule mod_deflate.c>\n    AddOutputFilterByType DEFLATE text/html text/plain text/xml text/css application/javascript application/json image/svg+xml\n</IfModule>\n<IfModule mod_expires.c>\n    ExpiresActive On\n    ExpiresByType image/jpeg "access plus 30 days"\n    ExpiresByType image/png "access plus 30 days"\n    ExpiresByType image/webp "access plus 30 days"\n    ExpiresByType text/css "access plus 30 days"\n    ExpiresByType application/javascript "access plus 30 days"\n    ExpiresByType font/woff2 "access plus 30 days"\n</IfModule>\n' > /etc/apache2/conf-available/laravel.conf \
    && a2enconf laravel

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Install PHP dependencies
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

# Copy application source
COPY . .

# Optimize studio product images for fast mobile delivery (max 720px, preserving PNG transparency)
RUN php -r '
    foreach (glob("public/images/*.{jpg,jpeg,png}", GLOB_BRACE) as $file) {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $src = ($ext === "png") ? @imagecreatefrompng($file) : @imagecreatefromjpeg($file);
        if (!$src) continue;
        $w = imagesx($src); $h = imagesy($src);
        $maxW = 720;
        $nw = ($w > $maxW) ? $maxW : $w;
        $nh = (int) round($h * ($nw / $w));
        $dst = imagecreatetruecolor($nw, $nh);
        if ($ext === "png") {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
            imagefilledrectangle($dst, 0, 0, $nw, $nh, $transparent);
        }
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        if ($ext === "png") {
            imagepng($dst, $file, 8);
        } else {
            imageinterlace($dst, true);
            imagejpeg($dst, $file, 80);
        }
        imagedestroy($src);
        imagedestroy($dst);
    }
'

# Finish Composer autoloader and build Vite production CSS/JS
RUN composer dump-autoload --optimize --no-dev --no-interaction \
    && npm ci --ignore-scripts \
    && npm run build \
    && rm -rf node_modules

COPY docker/start.sh /usr/local/bin/start.sh
RUN chmod +x /usr/local/bin/start.sh \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache database \
    && chown -R www-data:www-data storage bootstrap/cache database

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/start.sh"]
