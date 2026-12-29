# النشر بـ dploy على CloudPanel

النشر من فرع `master`. فولدر `data/` (الإعدادات والمرفقات) مش في Git، ومكانه على السيرفر `shared/data`.

## الإعداد (مرة واحدة)

استبدل `SITE_USER` و`DOMAIN` بقيم الموقع.

1. من جهازك، انسخ السكربتات و`data/`:

   ```bash
   scp deploy/setup-dploy-root.sh root@SERVER_IP:/root/
   scp deploy/setup-dploy-site-user.sh SITE_USER@SERVER_IP:~/
   ssh SITE_USER@SERVER_IP 'mkdir -p ~/htdocs/DOMAIN/shared/data'
   rsync -av --exclude cache --exclude logs --exclude tmp data/ SITE_USER@SERVER_IP:htdocs/DOMAIN/shared/data/
   ```

   بعد أول نشر ماتكررش أمر `rsync`، لأنه هيكتب فوق إعدادات السيرفر.

2. كـ root: `bash /root/setup-dploy-root.sh SITE_USER`
3. كـ site user: `bash ~/setup-dploy-site-user.sh /home/SITE_USER/htdocs/DOMAIN DOMAIN`
4. راجع `siteUrl` في `shared/data/config.php` وبيانات الداتا بيز في `shared/data/config-internal.php`.
5. في CloudPanel اجعل Root Directory = `current/public`.
6. في CloudPanel > Vhost، أضف القواعد دي جوه الـ `server` اللي فيه `location ~ \.php$` (بورت 8080):

   ```nginx
   location /api/v1/ {
     if (!-e $request_filename) { rewrite ^/api/v1/(.*)$ /api/v1/index.php last; }
   }
   location /portal/ {
     try_files $uri $uri/ /portal/index.php?$query_string;
   }
   location /api/v1/portal-access/ {
     if (!-e $request_filename) { rewrite ^/api/v1/(.*)$ /api/v1/portal-access/index.php last; }
   }
   location /oauth/ {
     try_files $uri $uri/ /oauth/index.php?$query_string;
   }
   location /.well-known/oauth {
     try_files $uri /.well-known/index.php?$query_string;
   }
   ```

7. Cron كل دقيقة: `cd /home/SITE_USER/htdocs/DOMAIN/current && /usr/bin/php8.4 cron.php > /dev/null 2>&1` (نفس إصدار PHP بتاع الموقع).

## كل تحديث

```bash
# على جهازك
git add -A && git commit -m "وصف التعديل" && git push origin master
# على السيرفر كـ site user
dploy deploy master
```

الـ deploy بيشغّل `rebuild.php`، وده بيحدّث جداول الداتا بيز. خد Backup قبل أي تحديث فيه حقول أو موديولات جديدة.

ماتعملش حقول أو Layouts من Entity Manager على السيرفر: بتتحفظ في `custom/` وهتختفي مع أول deploy. اعملها محليًا وارفعها بـ Git.
