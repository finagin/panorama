FROM php:8.4-cli-alpine
RUN apk add --no-cache imagemagick imagemagick-heic imagemagick-jpeg \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS imagemagick-dev \
    && pecl install imagick \
    && docker-php-ext-enable imagick \
    && apk del .build-deps \
    && php -r 'exit(Imagick::queryFormats("HEIC") ? 0 : 1);'
COPY panorama.php /usr/local/bin/panorama
RUN chmod +x /usr/local/bin/panorama
WORKDIR /data
ENTRYPOINT ["panorama"]
