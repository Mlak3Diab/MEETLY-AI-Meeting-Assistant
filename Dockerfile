# Use the official PHP 8.2 FPM image as the base
FROM php:8.2-fpm

# Set the working directory inside the container
WORKDIR /var/www/html

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    libonig-dev \
    libpq-dev \
    libpng-dev \
    libjpeg-dev \
    libfreetype-dev \
    && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/local/bin/composer

# Copy the application source code into the container
COPY . .

# Install Composer dependencies
RUN composer install --no-dev --optimize-autoloader

# Configure directory permissions
RUN chown -R www-data:www-data /var/www/html

# Copy the startup script and make it executable
COPY startup.sh ./
RUN chmod +x startup.sh

# Expose port 8000
EXPOSE 8000

# The command to start the application (runs the script)
CMD ["./startup.sh"]
