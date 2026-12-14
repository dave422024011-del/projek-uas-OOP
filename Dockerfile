FROM php:8.2-apache

# Install ekstensi PHP untuk MySQL dan aktifkan mod_rewrite Apache
RUN docker-php-ext-install pdo pdo_mysql mysqli \
    && a2enmod rewrite

# Arahkan DocumentRoot Apache ke folder public/
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && sed -ri -e 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

WORKDIR /var/www/html

# Salin source code aplikasi
COPY . /var/www/html

# Pastikan folder uploads dapat ditulis oleh Apache
RUN mkdir -p /var/www/html/public/uploads/rooms \
    && chown -R www-data:www-data /var/www/html/public/uploads

EXPOSE 80
