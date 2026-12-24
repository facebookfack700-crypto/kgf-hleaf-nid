# KGF Hleaf NID lookup API (PHP 8 + Apache)
FROM php:8.3-apache

# intl (ইউনিকোড নরমালাইজের জন্য)। curl, openssl, json, dom, fileinfo ইমেজেই আছে।
RUN apt-get update \
 && apt-get install -y --no-install-recommends libicu-dev tesseract-ocr tesseract-ocr-eng \
 && docker-php-ext-install intl \
 && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY ["KGF Hleaf Server COPY/KGF Hleaf Server COPY/index.php", "/var/www/html/index.php"]
COPY ["KGF Hleaf Server COPY/KGF Hleaf Server COPY/Helper.php", "/var/www/html/Helper.php"]
COPY ["ui", "/var/www/html/ui"]

RUN mkdir -p /var/www/html/cache \
 && chown -R www-data:www-data /var/www/html

# /api/* পাথগুলো index.php-তে রাউট করার জন্য
RUN { echo '<Directory /var/www/html>'; echo '    FallbackResource /index.php'; echo '</Directory>'; } >> /etc/apache2/apache2.conf

EXPOSE 80
