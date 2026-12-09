FROM php:8.3-apache

RUN sed -i 's/Listen 80/Listen 10000/' /etc/apache2/ports.conf \
    && sed -i 's/:80>/:10000>/' /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

COPY . /var/www/html

RUN mkdir -p /var/www/html/uploads \
    && mkdir -p /var/www/html/storage \
    && mkdir -p /var/www/html/includes/storage \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chown -R www-data:www-data /var/www/html/storage \
    && chown -R www-data:www-data /var/www/html/includes/storage \
    && chmod -R 775 /var/www/html/uploads \
    && chmod -R 775 /var/www/html/storage \
    && chmod -R 775 /var/www/html/includes/storage
    
RUN mkdir -p /var/www/html/backups /var/www/html/data \
    && chown -R www-data:www-data /var/www/html/backups /var/www/html/data \
    && chmod -R 775 /var/www/html/backups /var/www/html/data

EXPOSE 10000

CMD ["apache2-foreground"]