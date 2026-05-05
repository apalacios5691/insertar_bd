FROM php:8.2-apache

# 1. Agregamos libpng-dev, libjpeg-dev y libfreetype6-dev (librerías del sistema para imágenes)
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    zip \
    libzip-dev \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev

# 2. Configuramos la extensión GD para que soporte JPEG y fuentes TrueType
RUN docker-php-ext-configure gd --with-freetype --with-jpeg

# 3. Añadimos 'gd' a la lista de extensiones de PHP a instalar
RUN docker-php-ext-install pdo pdo_mysql mysqli zip gd

# Copiamos Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Habilitamos mod_rewrite
RUN a2enmod rewrite