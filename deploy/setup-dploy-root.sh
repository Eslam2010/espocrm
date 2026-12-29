#!/usr/bin/env bash
# شغّل كـ root على سيرفر CloudPanel
set -euo pipefail

if [[ "${EUID:-$(id -u)}" -ne 0 ]]; then
  echo "شغّل السكربت ده كـ root: sudo bash setup-dploy-root.sh SITE_USER"
  exit 1
fi

SITE_USER="${1:-}"
if [[ -z "${SITE_USER}" ]]; then
  echo "الاستخدام: sudo bash setup-dploy-root.sh SITE_USER"
  echo "مثال:      sudo bash setup-dploy-root.sh golystar"
  exit 1
fi

if ! id "${SITE_USER}" >/dev/null 2>&1; then
  echo "المستخدم ${SITE_USER} غير موجود. أنشئ الموقع أولاً من CloudPanel."
  exit 1
fi

echo "==> تثبيت dploy..."
curl -sS https://dploy.cloudpanel.io/dploy -o /usr/local/bin/dploy
echo "8809e9eb63483487f16b0a2e4075a8b18350a02470405e2f786bf82fd7e5fb53 /usr/local/bin/dploy" | sha256sum -c
chmod +x /usr/local/bin/dploy

echo "==> السماح لـ ${SITE_USER} بإعادة تحميل PHP-FPM..."
echo "${SITE_USER} ALL = NOPASSWD: /usr/bin/systemctl reload php*-fpm" > "/etc/sudoers.d/dploy-${SITE_USER}"
chmod 440 "/etc/sudoers.d/dploy-${SITE_USER}"
visudo -cf "/etc/sudoers.d/dploy-${SITE_USER}"

echo "==> تم. ادخل SSH كـ ${SITE_USER} وشغّل setup-dploy-site-user.sh"
