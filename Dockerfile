FROM php:8.3-cli-alpine

# Cài đặt các công cụ hệ thống và thư viện cần thiết
RUN apk add --no-cache \
    git \
    curl \
    libpng-dev \
    libxml2-dev \
    zip \
    unzip \
    nodejs \
    npm \
    linux-headers \
    mysql-client

# Cài đặt extension PHP cho Laravel & MySQL
RUN docker-php-ext-install pdo pdo_mysql bcmath gd

# Cài đặt Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Thiết lập thư mục làm việc
WORKDIR /var/www

# Copy toàn bộ mã nguồn
COPY . /var/www

# Cài đặt PHP dependencies & biên dịch frontend assets với Vite
RUN composer install --no-dev --optimize-autoloader --no-interaction
RUN npm install && npm run build

# Phân quyền thư mục storage và cache
RUN chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache && \
    chmod -R 775 /var/www/storage /var/www/bootstrap/cache

# Cổng mặc định
EXPOSE 8000

# Script khởi động tự động nhận diện $PORT của Render / Railway / Cloud
CMD sh -c "php artisan storage:link --force && php artisan config:clear && php artisan serve --host=0.0.0.0 --port=\${PORT:-8000}"
