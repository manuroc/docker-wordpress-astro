FROM alpine:3.23

# Build arguments for OCI annotations
ARG BUILD_DATE
ARG VERSION
ARG VCS_REF

# OCI annotations
LABEL org.opencontainers.image.created="${BUILD_DATE}"
LABEL org.opencontainers.image.authors="Tim de Pater <code@trafex.nl>"
LABEL org.opencontainers.image.url="https://github.com/TrafeX/docker-wordpress"
LABEL org.opencontainers.image.documentation="https://github.com/TrafeX/docker-wordpress"
LABEL org.opencontainers.image.source="https://github.com/TrafeX/docker-wordpress"
LABEL org.opencontainers.image.version="${VERSION}"
LABEL org.opencontainers.image.revision="${VCS_REF}"
LABEL org.opencontainers.image.vendor="TrafeX"
LABEL org.opencontainers.image.title="WordPress with Nginx 1.28 & PHP-FPM 8.4"
LABEL org.opencontainers.image.description="Lightweight WordPress container with Nginx 1.28 & PHP-FPM 8.4 based on Alpine Linux."

# Install packages
RUN apk --no-cache add \
  php85 \
  php85-fpm \
  php85-mysqli \
  php85-json \
  php85-openssl \
  php85-curl \
  php85-zlib \
  php85-xml \
  php85-phar \
  php85-intl \
  php85-dom \
  php85-xmlreader \
  php85-xmlwriter \
  php85-exif \
  php85-fileinfo \
  php85-sodium \
  php85-gd \
  php85-simplexml \
  php85-ctype \
  php85-mbstring \
  php85-zip \
  php85-iconv \
  php85-pecl-imagick \
  php85-session \
  php85-tokenizer \
  php85-sqlite3 \
  php85-pecl-apcu \
  php85-pdo_sqlite \
  php85-pecl-igbinary \
  nginx \
  supervisor \
  curl \
  bash \
  less \
  unzip

# Configure nginx
COPY config/nginx.conf /etc/nginx/nginx.conf

# Configure PHP-FPM
COPY config/fpm-pool.conf /etc/php85/php-fpm.d/zzz_custom.conf
COPY config/php.ini /etc/php85/conf.d/zzz_custom.ini

# Configure supervisord
COPY config/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# wp-content volume
VOLUME /var/www/wp-content
WORKDIR /var/www/wp-content
RUN chown -R nobody:nobody /var/www

# WordPress
ENV WORDPRESS_VERSION=7.0
ENV WORDPRESS_SHA1=e50bb75667ecaa0eac0694fb3c7b024afc96fde0

RUN mkdir -p /usr/src

# Upstream tarballs include ./wordpress/ so this gives us /usr/src/wordpress
RUN curl -o wordpress.tar.gz -SL https://wordpress.org/wordpress-${WORDPRESS_VERSION}.tar.gz \
  && echo "$WORDPRESS_SHA1 *wordpress.tar.gz" | sha1sum -c - \
  && tar -xzf wordpress.tar.gz -C /usr/src/ \
  && rm wordpress.tar.gz \
  && chown -R nobody:nobody /usr/src/wordpress

# Add SQLite DB plugin
RUN curl -o sqlite.zip -SL https://downloads.wordpress.org/plugin/sqlite-database-integration.2.2.23.zip \
  && unzip sqlite.zip -d /usr/src/wordpress/wp-content/plugins \
  && cp /usr/src/wordpress/wp-content/plugins/sqlite-database-integration/db.copy /usr/src/wordpress/wp-content/db.php \
  && rm sqlite.zip \
  && chown -R nobody:nobody /usr/src/wordpress/wp-content/plugins/sqlite-database-integration \
  && chown nobody:nobody /usr/src/wordpress/wp-content/db.php

# Add SQLite Permanent object cache plugin
RUN curl -o sqlite-cache.tar.gz -SL https://github.com/OllieJones/sqlite-object-cache/archive/refs/tags/1.6.3.tar.gz \
  && tar -xzf sqlite-cache.tar.gz -C /usr/src/wordpress/wp-content/plugins \
  && mv /usr/src/wordpress/wp-content/plugins/sqlite-object-cache-1.6.3 /usr/src/wordpress/wp-content/plugins/sqlite-object-cache \
  && cp /usr/src/wordpress/wp-content/plugins/sqlite-object-cache/assets/drop-in/object-cache.php /usr/src/wordpress/wp-content/object-cache.php \
  && rm -rf /usr/src/wordpress/wp-content/plugins/sqlite-object-cache/.github \
  && rm -rf /usr/src/wordpress/wp-content/plugins/sqlite-object-cache/.wordpress-org \
  && rm sqlite-cache.tar.gz \
  && chown -R nobody:nobody /usr/src/wordpress/wp-content/plugins/sqlite-object-cache \
  && chown nobody:nobody /usr/src/wordpress/wp-content/object-cache.php
  
# Add WPGraphQL plugin
RUN curl -o wpgraphql.zip -SL https://downloads.wordpress.org/plugin/wp-graphql.2.15.0.zip \
  && unzip wpgraphql.zip -d /usr/src/wordpress/wp-content/plugins \
  && rm wpgraphql.zip \
  && chown -R nobody:nobody /usr/src/wordpress/wp-content/plugins/wp-graphql

# Remove default bloat and unnecessary core files
RUN rm -rf /usr/src/wordpress/wp-content/themes/twentytwenty* \
  && rm -rf /usr/src/wordpress/wp-content/plugins/hello.php \
  && rm -rf /usr/src/wordpress/wp-content/plugins/akismet \
  && rm -f /usr/src/wordpress/readme.html \
  && rm -f /usr/src/wordpress/license.txt \
  && rm -f /usr/src/wordpress/wp-config-sample.php \
  && rm -f /usr/src/wordpress/xmlrpc.php
  
# Add Headless customizations
RUN mkdir -p /usr/src/wordpress/wp-content/mu-plugins
COPY --chown=nobody:nobody content/themes/headless /usr/src/wordpress/wp-content/themes/headless
COPY --chown=nobody:nobody content/mu-plugins/debloat.php /usr/src/wordpress/wp-content/mu-plugins/debloat.php
COPY --chown=nobody:nobody content/mu-plugins/force-wpgraphql.php /usr/src/wordpress/wp-content/mu-plugins/force-wpgraphql.php
  
# Add WP CLI
ENV WP_CLI_CONFIG_PATH=/usr/src/wordpress/wp-cli.yml
RUN curl -o /usr/local/bin/wp https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar \
  && chmod +x /usr/local/bin/wp
COPY --chown=nobody:nobody wp-cli.yml /usr/src/wordpress/

# WP config
COPY --chown=nobody:nobody wp-config.php /usr/src/wordpress
RUN chmod 640 /usr/src/wordpress/wp-config.php 

# Link wp-secrets to location on wp-content
RUN ln -s /var/www/wp-content/wp-secrets.php /usr/src/wordpress/wp-secrets.php

# Entrypoint to copy wp-content
COPY entrypoint.sh /entrypoint.sh
ENTRYPOINT [ "/entrypoint.sh" ]

EXPOSE 80

CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]

HEALTHCHECK --timeout=10s CMD curl --silent --fail http://127.0.0.1/wp-login.php
