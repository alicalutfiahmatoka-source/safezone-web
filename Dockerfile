FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql && a2dismod -f mpm_event mpm_worker >/dev/null 2>&1 || true; a2enmod mpm_prefork rewrite headers \
 && printf '<Directory /var/www/html>\n  AllowOverride All\n</Directory>\n' > /etc/apache2/conf-available/safezone.conf \
 && a2enconf safezone
COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html/uploads
CMD ["sh","-c","sed -i \"s/Listen 80/Listen ${PORT:-8080}/\" /etc/apache2/ports.conf && sed -i \"s/:80>/:${PORT:-8080}>/\" /etc/apache2/sites-enabled/000-default.conf && exec apache2-foreground"]
