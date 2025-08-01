#!/bin/bash

echo "Running migrations and seeding the database..."
php artisan migrate:fresh --force
php artisan db:seed --force

echo "Starting Laravel server..."
php artisan serve --host=0.0.0.0 --port=8000
