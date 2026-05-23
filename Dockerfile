FROM php:8.2-apache

# Enable mysqli extension
RUN docker-php-ext-install mysqli

# Copy all project files into Apache's web root
COPY . /var/www/html/

# Make sure uploads folders exist and are writable
RUN mkdir -p /var/www/html/uploads \
    && mkdir -p /var/www/html/assets/uploads \
    && chmod -R 755 /var/www/html/uploads \
    && chmod -R 755 /var/www/html/assets/uploads

# Expose port 80
EXPOSE 80

