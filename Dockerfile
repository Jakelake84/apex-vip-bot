FROM php:8.2-apache

# Install required extensions
RUN docker-php-ext-install pdo pdo_mysql mysqli

# Enable Apache mod_rewrite
RUN a2enmod rewrite

# Copy application files
COPY . /var/www/html/

# Set permissions
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && chmod 777 /var/www/html/bot.log \
    && chmod 777 /var/www/html/error.log

# Configure Apache to use index.php
RUN echo "DirectoryIndex index.php" >> /etc/apache2/apache2.conf

# Install curl
RUN apt-get update && apt-get install -y curl

EXPOSE 80

# Start Apache
CMD ["apache2-foreground"]