#!/usr/bin/env bash
# ==============================================================================
# One-Time AWS EC2 Setup for Kartiora Seller Custom Domains (Option 2)
# Usage: sudo bash /var/www/kartiora/deploy/custom-domains/install-on-aws.sh
# Safe for co-hosted EC2 instances (never modifies kartiora, medowa-connect, or smartb).
# ==============================================================================
set -euo pipefail

if [[ "${EUID}" -ne 0 ]]; then
    echo "Please run with sudo: sudo bash $0" >&2
    exit 1
fi

APP_DIR="/var/www/kartiora"
SRC_SCRIPT="${APP_DIR}/deploy/custom-domains/kartiora-provision-domain.sh"
DEST_SCRIPT="/usr/local/bin/kartiora-provision-domain.sh"
SUDOERS_FILE="/etc/sudoers.d/kartiora-domains"

echo "[1/5] Checking Certbot + Nginx plugin..."
if ! command -v certbot >/dev/null 2>&1; then
    apt-get update -y
    DEBIAN_FRONTEND=noninteractive apt-get install -y certbot python3-certbot-nginx
fi

echo "[2/5] Installing ${DEST_SCRIPT}..."
if [[ ! -f "${SRC_SCRIPT}" ]]; then
    echo "ERROR: Source script not found at ${SRC_SCRIPT}" >&2
    exit 1
fi

tr -d '\r' < "${SRC_SCRIPT}" > "${DEST_SCRIPT}"
chown root:root "${DEST_SCRIPT}"
chmod 0750 "${DEST_SCRIPT}"

echo "[3/5] Installing least-privilege sudoers rule (${SUDOERS_FILE})..."
TMP_SUDOERS="$(mktemp)"
cat > "${TMP_SUDOERS}" <<EOF
# Allow Kartiora PHP-FPM worker (www-data) to invoke ONLY the locked-down domain provisioner
Defaults:www-data !requiretty
www-data ALL=(root) NOPASSWD: ${DEST_SCRIPT}
EOF

chmod 0440 "${TMP_SUDOERS}"
if ! visudo -cf "${TMP_SUDOERS}" >/dev/null; then
    rm -f "${TMP_SUDOERS}"
    echo "ERROR: sudoers syntax check failed." >&2
    exit 1
fi
mv "${TMP_SUDOERS}" "${SUDOERS_FILE}"
chown root:root "${SUDOERS_FILE}"
chmod 0440 "${SUDOERS_FILE}"

echo "[4/5] Ensuring SERVER_PUBLIC_IP is configured in ${APP_DIR}/.env..."
if [[ -f "${APP_DIR}/.env" ]] && ! grep -q '^SERVER_PUBLIC_IP=' "${APP_DIR}/.env"; then
    PUB_IP="$(curl -fsS --max-time 3 https://checkip.amazonaws.com | tr -d '[:space:]' || echo '13.201.187.136')"
    if [[ -z "${PUB_IP}" ]]; then
        PUB_IP="13.201.187.136"
    fi
    echo "" >> "${APP_DIR}/.env"
    echo "SERVER_PUBLIC_IP=${PUB_IP}" >> "${APP_DIR}/.env"
    echo "Added SERVER_PUBLIC_IP=${PUB_IP} to .env"
fi

echo "[5/5] Verifying Certbot automatic renewal timer & Nginx config..."
if systemctl list-unit-files | grep -q '^certbot.timer'; then
    systemctl enable --now certbot.timer >/dev/null 2>&1 || true
fi
nginx -t

echo ""
echo "SUCCESS: Kartiora Custom Domain + Automatic Let's Encrypt SSL provisioning is ready!"
