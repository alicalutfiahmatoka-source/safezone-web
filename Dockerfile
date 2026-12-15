FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql \
 && a2enmod rewrite headers \
 && printf '<Directory /var/www/html>\n  AllowOverride All\n</Directory>\n' > /etc/apache2/conf-available/safezone.conf \
 && a2enconf safezone
COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html/uploads
COPY docker-start.sh /usr/local/bin/docker-start.sh
CMD ["sh","/usr/local/bin/docker-start.sh"]
