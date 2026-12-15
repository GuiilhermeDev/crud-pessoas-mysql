FROM php:8.3-apache

# pdo_mysql: driver PDO do MySQL (a imagem oficial só traz o do SQLite).
# mod_rewrite permite que o .htaccess encaminhe todas as rotas para public/index.php.
RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite

COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/app.ini
COPY docker/entrypoint.sh /usr/local/bin/app-entrypoint.sh
RUN chmod +x /usr/local/bin/app-entrypoint.sh

WORKDIR /var/www/html
COPY . /var/www/html

# O entrypoint espera o MySQL, cria as tabelas e depois entrega o processo ao Apache.
ENTRYPOINT ["/usr/local/bin/app-entrypoint.sh"]
CMD ["apache2-foreground"]
