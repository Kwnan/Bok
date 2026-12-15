FROM php:8.3-apache

RUN a2enmod rewrite && \
    printf '%s\n' \
    '<Directory /var/www/html>' \
    'RewriteEngine On' \
    'RewriteCond %{REQUEST_FILENAME} !-f' \
    'RewriteRule ^ mock.php [L,QSA]' \
    '</Directory>' > /etc/apache2/conf-enabled/rewrite.conf

COPY mock.php /var/www/html/
RUN chmod 644 /var/www/html/mock.php
