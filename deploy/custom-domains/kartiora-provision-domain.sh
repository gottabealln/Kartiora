#!/usr/bin/env bash
# ==============================================================================
# Kartiora Seller Custom Domain Nginx + Let's Encrypt SSL Provisioner
# Installed at: /usr/local/bin/kartiora-provision-domain.sh (root:root, 0750)
# Invoked via locked-down sudoers rule by www-data from CustomDomainService.php
# Strictly manages ONLY /etc/nginx/sites-*/kartiora-domain-<domain>.conf
# Never touches kartiora, medowa-connect, smartb, or any other existing vhost.
# ==============================================================================
set -euo pipefail

ACTION="provision"
DOMAIN=""
WITH_WWW="0"
CERTBOT_EMAIL="${KARTIORA_SSL_EMAIL:-connect@kartiora.com}"
APP_PUBLIC="/var/www/kartiora/public"

if [[ "${1:-}" == "--remove" ]]; then
    ACTION="remove"
    DOMAIN="${2:-}"
else
    DOMAIN="${1:-}"
    if [[ "${2:-}" == "--with-www" ]]; then
        WITH_WWW="1"
    fi
fi

DOMAIN="$(echo "${DOMAIN}" | tr '[:upper:]' '[:lower:]' | sed 's/^www\.//')"

# 1. Strict hostname regex validation (prevents command/path/config injection)
if [[ -z "${DOMAIN}" ]] || [[ ${#DOMAIN} -lt 4 ]] || [[ ${#DOMAIN} -gt 190 ]]; then
    echo "ERROR: Invalid domain length." >&2
    exit 1
fi

if ! [[ "${DOMAIN}" =~ ^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?(\.[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?)+$ ]]; then
    echo "ERROR: Domain failed format validation." >&2
    exit 1
fi

# 2. Block platform & co-hosted server domains
case "${DOMAIN}" in
    kartiora.com|*.kartiora.com|kartiora.in|*.kartiora.in|\
    medowaconnect.com|*.medowaconnect.com|medowa.com|*.medowa.com|\
    smartb.digital|*.smartb.digital|smartb.com|*.smartb.com|\
    localhost|*.localhost|*.local|*.test|*.internal)
        echo "ERROR: Reserved platform domain cannot be modified." >&2
        exit 1
        ;;
esac

CONF_NAME="kartiora-domain-${DOMAIN}.conf"
AVAIL_PATH="/etc/nginx/sites-available/${CONF_NAME}"
ENABLED_PATH="/etc/nginx/sites-enabled/${CONF_NAME}"

# 3. Handle Disconnect / Removal safely
if [[ "${ACTION}" == "remove" ]]; then
    CHANGED="0"
    if [[ -L "${ENABLED_PATH}" || -f "${ENABLED_PATH}" ]]; then
        rm -f "${ENABLED_PATH}"
        CHANGED="1"
    fi
    if [[ -f "${AVAIL_PATH}" ]]; then
        rm -f "${AVAIL_PATH}"
        CHANGED="1"
    fi
    if [[ "${CHANGED}" == "1" ]]; then
        nginx -t >/dev/null
        systemctl reload nginx
    fi
    echo "OK: Removed ${DOMAIN}"
    exit 0
fi

# 4. Auto-detect PHP-FPM socket from existing /etc/nginx/sites-enabled/kartiora or /run/php
PHP_SOCK=""
if [[ -f /etc/nginx/sites-enabled/kartiora ]]; then
    PHP_SOCK="$(grep -Eo 'unix:/[^;[:space:]]+fpm\.sock' /etc/nginx/sites-enabled/kartiora | head -n 1 || true)"
fi
if [[ -z "${PHP_SOCK}" ]]; then
    for candidate in /run/php/php8.4-fpm.sock /run/php/php8.3-fpm.sock /run/php/php8.2-fpm.sock /run/php/php8.1-fpm.sock /run/php/php-fpm.sock; do
        if [[ -S "${candidate}" ]]; then
            PHP_SOCK="unix:${candidate}"
            break
        fi
    done
fi
if [[ -z "${PHP_SOCK}" ]]; then
    echo "ERROR: Could not locate active PHP-FPM socket in /run/php." >&2
    exit 1
fi

SERVER_NAMES="${DOMAIN}"
if [[ "${WITH_WWW}" == "1" ]]; then
    SERVER_NAMES="${DOMAIN} www.${DOMAIN}"
fi

# 5. Write isolated Nginx server block (only if not already SSL-managed, or refresh HTTP base before Certbot)
mkdir -p /var/www/certbot

cat > "${AVAIL_PATH}" <<EOF
# Managed automatically by Kartiora CustomDomainService for ${DOMAIN}
server {
    listen 80;
    listen [::]:80;
    server_name ${SERVER_NAMES};

    root ${APP_PUBLIC};
    index index.php index.html;
    charset utf-8;
    client_max_body_size 32M;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    location ^~ /.well-known/acme-challenge/ {
        allow all;
    }

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php\$ {
        fastcgi_pass ${PHP_SOCK};
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_param HTTP_HOST \$host;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
EOF

ln -sfn "${AVAIL_PATH}" "${ENABLED_PATH}"

if ! nginx -t >/dev/null 2>&1; then
    rm -f "${ENABLED_PATH}" "${AVAIL_PATH}"
    echo "ERROR: Nginx configuration test failed; rolled back ${CONF_NAME}." >&2
    exit 1
fi

systemctl reload nginx

# 6. Request / renew free Let's Encrypt SSL certificate via Certbot
if ! command -v certbot >/dev/null 2>&1; then
    echo "ERROR: certbot is not installed on this server. Run install-on-aws.sh first." >&2
    exit 1
fi

CERT_OK="0"
if [[ "${WITH_WWW}" == "1" ]]; then
    if certbot --nginx --non-interactive --agree-tos --redirect --keep-until-expiring \
        -m "${CERTBOT_EMAIL}" -d "${DOMAIN}" -d "www.${DOMAIN}" >/dev/null 2>&1; then
        CERT_OK="1"
    fi
fi

# Fallback to apex/single domain if www DNS was not propagated yet
if [[ "${CERT_OK}" == "0" ]]; then
    if ! certbot --nginx --non-interactive --agree-tos --redirect --keep-until-expiring \
        -m "${CERTBOT_EMAIL}" -d "${DOMAIN}"; then
        echo "ERROR: Let's Encrypt could not verify ${DOMAIN} over HTTP. Confirm DNS A record points to this server and Cloudflare proxy is set to DNS Only." >&2
        exit 1
    fi
fi

nginx -t >/dev/null
systemctl reload nginx

echo "OK: HTTPS active for https://${DOMAIN}"
