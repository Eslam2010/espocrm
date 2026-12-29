#!/usr/bin/env bash
# شغّل كـ site user الخاص بموقع EspoCRM على CloudPanel.
# كل site user عنده ~/.dploy واحد، فلا تشغّله بحساب موقع آخر.
set -euo pipefail

DEPLOY_DIR="${1:-}"
DOMAIN="${2:-}"

if [[ -z "${DEPLOY_DIR}" || -z "${DOMAIN}" ]]; then
  echo "الاستخدام: bash setup-dploy-site-user.sh /home/USER/htdocs/DOMAIN.COM DOMAIN.COM"
  exit 1
fi

KEY_FILE="${HOME}/.ssh/dploy-espocrm"
GIT_REPO='git@github.com-espocrm:Eslam2010/espocrm.git'
CONFIG="${HOME}/.dploy/config.yml"
SHARED="${DEPLOY_DIR}/shared"

if [[ -f "${CONFIG}" ]] && ! grep -q 'Eslam2010/espocrm.git' "${CONFIG}"; then
  echo "${CONFIG} يخص مشروعًا آخر. استخدم site user مستقل لـ EspoCRM."
  exit 1
fi

if [[ -x /usr/bin/php8.4 ]]; then
  PHP_VERSION=8.4
elif [[ -x /usr/bin/php8.3 ]]; then
  PHP_VERSION=8.3
else
  echo "EspoCRM يحتاج PHP 8.3 أو 8.4."
  exit 1
fi
PHP_VERSION="${3:-${PHP_VERSION}}"
PHP_BIN="/usr/bin/php${PHP_VERSION}"
echo "==> PHP ${PHP_VERSION} (لازم يطابق إصدار الموقع في CloudPanel)"

mkdir -p ~/.ssh ~/.dploy/overlays
chmod 700 ~/.ssh
[[ -f "${KEY_FILE}" ]] || ssh-keygen -t ed25519 -f "${KEY_FILE}" -N ''

touch ~/.ssh/config
chmod 600 ~/.ssh/config
if ! grep -q 'Host github.com-espocrm' ~/.ssh/config; then
  cat >> ~/.ssh/config <<EOF

Host github.com-espocrm
  HostName github.com
  User git
  IdentityFile ${KEY_FILE}
  IdentitiesOnly yes
EOF
fi

echo "أضف المفتاح ده كـ Deploy key (بدون write access):"
echo "https://github.com/Eslam2010/espocrm/settings/keys"
cat "${KEY_FILE}.pub"
read -r -p "اضغط Enter بعد إضافة المفتاح على GitHub..."

echo "==> اختبار الاتصال بالريبو..."
git ls-remote --exit-code "${GIT_REPO}" refs/heads/master

cat > "${CONFIG}" <<EOF
project:
  git_repository: '${GIT_REPO}'
  deploy:
    directory: '${DEPLOY_DIR}'
    shared_directories:
      - 'data'
    before_commands:
      - 'test -f ${SHARED}/data/config-internal.php'
      - 'ln -sfn ../client {release_directory}/public/client'
      - 'find {release_directory} -type d -exec chmod 0770 {} \\; && find {release_directory} -type f -exec chmod 660 {} \\;'
      - 'cd {release_directory} && ${PHP_BIN} rebuild.php'
    after_commands:
      - 'sudo systemctl reload php${PHP_VERSION}-fpm'
    keep_releases: 5
EOF

mkdir -p "${SHARED}/data"
echo "==> تم إنشاء ${CONFIG}"
if [[ ! -f "${SHARED}/data/config-internal.php" ]]; then
  echo "ارفع محتويات فولدر data المحلي إلى ${SHARED}/data قبل أول deploy."
fi
echo "ثم: Root Directory = current/public، وأضف قواعد nginx من deploy/README.md"
echo "ثم انشر: dploy deploy master"
