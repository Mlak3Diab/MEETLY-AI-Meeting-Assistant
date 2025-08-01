# Use the official PHP 8.2 FPM image as the base
FROM php:8.2-fpm

# Set the working directory inside the container
WORKDIR /var/www/html

# Install system dependencies and PHP extensions required by Laravel
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    libonig-dev \
    libpq-dev \
    libpng-dev \
    libjpeg-dev \
    libfreetype-dev \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo pdo_pgsql pgsql mbstring exif pcntl bcmath gd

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

# Expose port 8000 for Laravel's built-in server
EXPOSE 8000

# The command to start the application (runs the script)
CMD ["./startup.sh"]
