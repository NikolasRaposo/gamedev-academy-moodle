# Imagem do Moodle para desenvolvimento local do GameDev Academy.
# Base: imagem oficial de desenvolvimento da Moodle HQ (PHP + Apache com todas as extensões exigidas).
FROM moodlehq/moodle-php-apache:8.3

ARG MOODLE_BRANCH=stable503
ARG MOODLE_VERSION=5.3.2
ARG MOODLE_LANG_VERSION=5.3

# Código do Moodle (pacote oficial de release) fora do docroot padrão.
RUN curl -fsSL "https://download.moodle.org/download.php/direct/${MOODLE_BRANCH}/moodle-${MOODLE_VERSION}.tgz" \
      | tar -xz -C /var/www \
    && curl -fsSL -o /tmp/pt_br.zip "https://download.moodle.org/download.php/direct/langpack/${MOODLE_LANG_VERSION}/pt_br.zip" \
    && mkdir -p /opt/langpacks && unzip -q /tmp/pt_br.zip -d /opt/langpacks && rm /tmp/pt_br.zip \
    && apt-get update && apt-get install -y --no-install-recommends postgresql-client && rm -rf /var/lib/apt/lists/*

# Dependências de desenvolvimento (PHPUnit e geradores de dados de teste, usados pelo seed e pelos testes).
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN cd /var/www/moodle && COMPOSER_ALLOW_SUPERUSER=1 composer install --no-interaction --no-progress --prefer-dist \
    && rm -rf /root/.composer/cache

# A partir do Moodle 5.1 o docroot é a pasta public/ e as rotas passam pelo r.php.
ENV APACHE_DOCUMENT_ROOT=/var/www/moodle/public
RUN printf '<Directory /var/www/moodle/public>\n  AllowOverride All\n  FallbackResource /r.php\n</Directory>\n' \
       > /etc/apache2/conf-available/moodle.conf \
    && a2enconf moodle

COPY docker/config.php /var/www/moodle/config.php
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-moodle.ini
COPY docker/entrypoint.sh /usr/local/bin/moodle-entrypoint
RUN chmod +x /usr/local/bin/moodle-entrypoint

WORKDIR /var/www/moodle
ENTRYPOINT ["moodle-entrypoint"]
CMD ["apache2-foreground"]
