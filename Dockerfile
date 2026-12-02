FROM alpine:3.15

LABEL Maintainer="Didit Velliz <diditvelliz@gmail.com>" \
      Description="Anywhere-PHP Docker Build Files."

# Install packages anywhere (alpine 3.15 ships php7 = PHP 7.4.x)
RUN apk --no-cache add php7 php7-session php7-common php7-fpm php7-pdo php7-pdo_mysql php7-intl php7-bcmath \
    php7-gmp php7-iconv php7-json php7-openssl php7-curl php7-mbstring php7-gd php7-zlib \
    php7-xml php7-xmlreader php7-xmlwriter php7-simplexml php7-tokenizer php7-phar php7-dom php7-ctype \
    php7-zip php7-fileinfo \
    git nginx supervisor curl zlib-dev zlib musl zip

# fix work iconv library with alpine: musl iconv rejects //TRANSLIT (dompdf font
# registration). gnu-libiconv 1.16 (alpine >= 3.13) breaks the LD_PRELOAD fix, so
# pin 1.15-r3 from the stable v3.13 repository (not edge)
RUN apk --no-cache add --repository http://dl-cdn.alpinelinux.org/alpine/v3.13/community/ gnu-libiconv=1.15-r3
ENV LD_PRELOAD="/usr/lib/preloadable_libiconv.so"

# Configure nginx
COPY bootstrap/nginx.conf /etc/nginx/nginx.conf

# Configure PHP-FPM
COPY bootstrap/fpm-pool.conf /etc/php7/php-fpm.d/zzz_custom.conf
COPY bootstrap/php.ini /etc/php7/conf.d/zzz_custom.ini

# Configure supervisord
COPY bootstrap/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# Add application
RUN mkdir -p /var/www/html
WORKDIR /var/www/html
COPY . /var/www/html/

# Install Composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/bin --filename=composer
RUN composer install --ignore-platform-reqs --no-dev --no-interaction --optimize-autoloader

# Dir permissions: code is read-only for the php-fpm user (nobody);
# only runtime directories are writable and nginx never executes PHP there
RUN chown -R root:root /var/www/html \
    && find /var/www/html -type d -exec chmod 755 {} + \
    && find /var/www/html -type f -exec chmod 644 {} + \
    && mkdir -p /var/www/html/storage/tmp /var/www/html/storage/fonts /var/www/html/storage/tmpfonts \
    && chown -R nobody:nobody /var/www/html/storage/tmp /var/www/html/storage/fonts /var/www/html/storage/tmpfonts \
    && chmod -R 750 /var/www/html/storage/tmp /var/www/html/storage/fonts /var/www/html/storage/tmpfonts \
    && rm -f /var/www/html/storage/*.sql

EXPOSE 80 443

CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]
