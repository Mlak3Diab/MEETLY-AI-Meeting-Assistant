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

# Copy the application source code into the container (this is the key change)
COPY . .

# Install PHP extensions required by Laravel
RUN docker-php-ext-install pdo_mysql pdo_pgsql mbstring exif pcntl bcmath gd

# Run Composer install now that all files (including artisan) are present
RUN composer install --no-dev --optimize-autoloader
# Run database migrations and seeders (this is the new, crucial line)
RUN php artisan migrate --force && php artisan db:seed --force

# Configure directory permissions
RUN chown -R www-data:www-data /var/www/html

# Expose port 8000 for Laravel's built-in server
EXPOSE 8000

# The command to start the Laravel development server
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
