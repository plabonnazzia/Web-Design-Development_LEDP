# syntax=docker/dockerfile:1
#
# Bhromon BD in a container: PHP 8.3 + Apache, SQLite in a named volume.
#
#   docker compose up -d --build      → http://localhost:8080
#   docker compose --profile tools run --rm cli php tests/run.php
#
# See docs/docker.md for the whole story, including what has and has not been run.
#
# The repository is copied to /var/www/html and Apache is pointed at public/, so
# src/, database/ and tests/ sit outside the document root exactly as they do on
# a real host. AllowOverride is on because public/.htaccess carries the /tour/<slug>
# rewrite and the security headers that match src/Security.php.

FROM php:8.3-apache

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

# mod_rewrite for the friendly tour URL, mod_headers for the security headers,
# mod_expires for the static assets. Then move the document root and let
# .htaccess be read.
RUN a2enmod rewrite headers expires \
	&& sed -ri "s!/var/www/html!${APACHE_DOCUMENT_ROOT}!g" /etc/apache2/sites-available/*.conf \
	&& sed -ri "s/AllowOverride None/AllowOverride All/g" /etc/apache2/apache2.conf \
	&& sed -ri "s/^ServerTokens .*/ServerTokens Prod/; s/^ServerSignature .*/ServerSignature Off/" /etc/apache2/apache2.conf

# No version banner in the X-Powered-By header. The upload limit is a little above
# config.php's max_upload (1.5 MB) so the friendly "too big" message is the one a
# visitor sees, not a PHP-level failure.
RUN { \
		echo 'expose_php = Off'; \
		echo 'upload_max_filesize = 2M'; \
		echo 'post_max_size = 8M'; \
		echo 'memory_limit = 128M'; \
		echo 'log_errors = On'; \
	} > /usr/local/etc/php/conf.d/zz-bhromon.ini

WORKDIR /var/www/html

# Owned by www-data from the start: the writable paths then need no chown when the
# container runs as a non-root user.
COPY --chown=www-data:www-data . .

# Pristine copies of the two files the uploads folder must keep. A named volume
# mounted on public/uploads hides them, so docker/entrypoint.sh puts them back.
RUN mkdir -p /usr/share/bhromon/uploads-default \
	&& cp public/uploads/.htaccess /usr/share/bhromon/uploads-default/.htaccess \
	&& cp public/uploads/.gitkeep /usr/share/bhromon/uploads-default/.gitkeep \
	&& mkdir -p database public/uploads \
	&& chown -R www-data:www-data database public/uploads \
	&& chmod 755 docker/entrypoint.sh

EXPOSE 80

ENTRYPOINT ["/var/www/html/docker/entrypoint.sh"]
CMD ["apache2-foreground"]
