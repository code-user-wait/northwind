FROM php:8.4-cli-alpine

RUN apk add --no-cache git unzip libzip-dev \
    && docker-php-ext-install pdo_mysql zip

WORKDIR /app

EXPOSE 8080

CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8080"]