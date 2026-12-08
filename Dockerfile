# syntax=docker/dockerfile:1
#
# Escala de Plantão — imagem para o Dokploy (mesmo modelo do Unimed Reajuste):
# Nginx + PHP-FPM + Supervisor, porta 8080, atrás do Traefik.
#
# IMPORTANTE: os dados desta aplicação são ARQUIVOS (não há banco de dados).
# Crie no Dokploy um volume persistente em /var/www/html/storage.
# Sem ele, equipe, escala, lançamentos e fotos somem a cada deploy.

FROM php:8.3-fpm-alpine

RUN apk add --no-cache nginx supervisor tzdata \
 && docker-php-ext-install opcache \
 && cp /usr/share/zoneinfo/America/Sao_Paulo /etc/localtime \
 && echo "America/Sao_Paulo" > /etc/timezone \
 && mkdir -p /run/nginx

COPY docker/php.ini          /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php-fpm.conf     /usr/local/etc/php-fpm.d/zz-app.conf
COPY docker/nginx.conf       /etc/nginx/http.d/default.conf
COPY docker/supervisord.conf /etc/supervisord.conf
COPY docker/entrypoint.sh    /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

WORKDIR /var/www/html
COPY --chown=www-data:www-data . /var/www/html

# As fotos dos membros também ficam no volume (storage/fotos):
# public/fotos vira um atalho para lá.
RUN rm -rf public/fotos \
 && ln -s ../storage/fotos public/fotos \
 && mkdir -p storage/dados storage/sessoes storage/logs storage/anexos storage/fotos \
 && chown -R www-data:www-data storage

# erros da aplicação também na aba Logs do Dokploy
ENV LOG_STDERR=true

EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=5s --start-period=15s --retries=3 \
  CMD wget -qO- http://127.0.0.1:8080/health || exit 1

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisord.conf"]
