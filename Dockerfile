FROM php:8.3-apache
COPY mock.php /var/www/html/
RUN chmod 644 /var/www/html/mock.php
