FROM php:8.2-fpm

RUN apt-get update && apt-get install -y --no-install-recommends nginx libonig-dev \
    && docker-php-ext-install mbstring pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

COPY docker/nginx/default.conf /etc/nginx/sites-available/default

EXPOSE 80

CMD ["/bin/sh", "-c", "nginx && php-fpm"]