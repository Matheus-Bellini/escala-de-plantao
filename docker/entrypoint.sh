#!/bin/sh
set -e
cd /var/www/html

# O volume do Dokploy nasce vazio: cria as pastas de dados e libera a gravação
mkdir -p storage/dados storage/sessoes storage/logs storage/anexos storage/fotos
chown -R www-data:www-data storage

case "${APP_DEBUG:-false}" in
  1|true|TRUE|True|sim|yes|on) echo "ATENÇÃO: APP_DEBUG ligado. Em produção use APP_DEBUG=false (erros mostrariam detalhes técnicos)." ;;
esac
case "${TRUST_PROXY:-false}" in
  1|true|TRUE|True|sim|yes|on) ;;
  *) echo "ATENÇÃO: TRUST_PROXY desligado. Atrás do Traefik use TRUST_PROXY=true (HTTPS e IP real)." ;;
esac

if [ ! -f storage/dados/usuarios.json ]; then
  echo "Escala de Plantão: sem dados ainda. Para trazer os dados do Laragon, veja o README (Docker/Dokploy)."
fi

exec "$@"
