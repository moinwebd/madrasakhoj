# VPS Deploy — MadrasaKhoj (madrasakhoj.com)

লাইভে তোলার গাইড। স্থানীয়ভাবে কিছুই ডেপ্লয় করা হয় না — নিচের
সব ধাপ VPS-এ, ডোমেইন/হোস্টিং কেনার পরে।

## যা লাগবে

- VPS (Ubuntu 24.04), PHP **8.3** + প্রযোজনীয় এক্সটেনশন
  (`php8.3-cli php8.3-fpm php8.3-mysql php8.3-gd php8.3-mbstring
  php8.3-xml php8.3-curl php8.3-zip php8.3-sqlite3`), Composer,
  Node 20+, MySQL 8.0, Nginx, Supervisor, Certbot (HTTPS)।
- GD এক্সটেনশন আবশ্যক — কভার ছবি WebP-তে কম্প্রেস করতে লাগে।
- Redis লাগে না — কিউ চলে ডাটাবেস ড্রাইভারে (`QUEUE_CONNECTION=database`)।

## ১. কোড + ডিপেন্ডেন্সি

```bash
cd /var/www
git clone <repo-url> madrasakhoj
cd madrasakhoj
composer install --no-dev --optimize-autoloader
npm install && npm run build
```

## ২. `.env` (লাইভ)

```bash
cp .env.example .env
php artisan key:generate
```

তারপর `.env`-এ এগুলো বসান (কোডে কিছুই হার্ডকোড করা নেই):

| Key | মান |
| --- | --- |
| `APP_URL` | `https://madrasakhoj.com` |
| `APP_DEBUG` | `false` (অবশ্যই — `true` হলে stack trace + `.env` মান ফাঁস হতে পারে) |
| `APP_ENV` | `production` |
| `DB_*` | লাইভ MySQL ডাটাবেস, ব্যবহারকারী, পাসওয়ার্ড |
| `ADMIN_PASSWORD` | সিডারের ডিফল্ট প্লেসহোল্ডার বদলে শক্ত পাসওয়ার্ড দিন, প্রথম লগইনের পর আবার বদলান |
| `MAIL_*` | নিচে দেখুন — Brevo/Resend |

```bash
php artisan migrate --seed
php artisan storage:link   # কভার ছবি public/storage-এ দেখাতে লাগবে
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

## ৩. মেইল — বাইরের প্রোভাইডার আবশ্যক

Kainode BDIX বাল্ক SMTP ব্লক করে, তাই VPS নিজে মেইল পাঠাতে
পারবে না। Brevo বা Resend-এর ফ্রি টিয়ার ব্যবহার করুন, আর
প্রোভাইডারের ড্যাশবোর্ড থেকে পাওয়া মান `.env`-এ বসান:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp-relay.brevo.com   # Brevo; Resend হলে smtp.resend.com
MAIL_PORT=587
MAIL_ENCRYPTION=tls
MAIL_USERNAME=<প্রোভাইডার থেকে>
MAIL_PASSWORD=<redacted>
MAIL_FROM_ADDRESS=noreply@madrasakhoj.com
MAIL_FROM_NAME="MadrasaKhoj"
```

সব মেইল কিউ করা (ShouldQueue Mailable) — ফর্ম সাবমিট কখনো
SMTP-এর জন্য অপেক্ষা করে না। স্থানীয়ভাবে `MAIL_MAILER=log`
থাকে, তাই ডেভ মেশিন থেকে আসল মেইল যায় না।

## ৪. ওয়েব সার্ভার

- Document root: `/var/www/madrasakhoj/public` (কখনো প্রজেক্ট রুট নয়)।
- Nginx-এ `try_files $uri $uri/ /index.php?$query_string;` সহ PHP-FPM।
- `storage/` ও `bootstrap/cache/` লেখার অনুমতি `www-data`-র থাকতে হবে।
- HTTPS: `certbot --nginx -d madrasakhoj.com -d www.madrasakhoj.com`
  (অথবা ডোমেইনে www থাকলে সেই অনুযায়ী)।

## ৫. কিউ ওয়ার্কার — Supervisor (আবশ্যক)

ওয়ার্কার ছাড়া কভার কম্প্রেশন, লিংক চেক, মেয়াদ-সতর্কতা আর
মেইল — কিছুই ব্যাকগ্রাউন্ডে চলবে না; `jobs` টেবিলে জমা হয়ে
থাকবে। সেটআপ:

```bash
sudo cp docs/supervisor-madrasakhoj-worker.conf /etc/supervisor/conf.d/madrasakhoj-worker.conf
# পাথ /var/www/madrasakhoj না হলে ফাইলে পাথ বদলে নিন
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start madrasakhoj-worker:*
sudo supervisorctl status madrasakhoj-worker
```

ওয়ার্কারটি চালায়:

```bash
php artisan queue:work --sleep=3 --tries=3 --max-time=3600
```

- `--tries=3`: ব্যর্থ জব ৩ বার চেষ্টা করে, তারপর `failed_jobs`-এ যায়।
- লগ: `storage/logs/worker.log` (+ `storage/logs/laravel.log`)।
- ডেপ্লয়ের পর ওয়ার্কার রিস্টার্ট করুন (নইলে পুরনো কোড চলতে থাকে):
  `sudo supervisorctl restart madrasakhoj-worker:*`

হাতে যাচাই (ডেপ্লয়ের সময় একবার):

```bash
php artisan queue:work --once        # একটি জব চালিয়ে থামে
php artisan queue:work --stop-when-empty   # জমা সব জব শেষ করে থামে
php artisan queue:failed             # ব্যর্থ জবের তালিকা
php artisan queue:retry all          # ব্যর্থ জব আবার চেষ্টা
```

## ৬. স্কেজুলার — Cron (প্রতি মিনিটে)

```cron
* * * * * cd /var/www/madrasakhoj && php artisan schedule:run >> /dev/null 2>&1
```

এটি চালায়:

| কমান্ড | কখন | কাজ |
| --- | --- | --- |
| `madrasakhoj:premium-expiring` | প্রতিদিন ০৮:০০ | মেয়াদোত্তীর্ণ প্রিমিয়াম `expired` চিহ্নিত করে; ৭ দিনের মধ্যে মেয়াদ শেষ হচ্ছে এমন প্রিমিয়ামের জন্য অ্যাডমিন + প্রতিনিধিকে বিজ্ঞপ্তি (ইন-অ্যাপ + মেইল) কিউ করে — প্রতিটি প্রিমিয়ামে একবারই (`expiry_warned_at`) |
| `madrasakhoj:check-links` | প্রতি রবিবার ০৩:০০ | মাদ্রাসার ওয়েবসাইটের লিংক চেক কিউ করে (ফলাফল `/admin/link`-এ) |

## ৭. ডেপ্লয় চেকলিস্ট (প্রতিবার)

```bash
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm install && npm run build
php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo supervisorctl restart madrasakhoj-worker:*
```

## ৮. বিজ্ঞপ্তি (Notifications) — কীভাবে কাজ করে

- ইন-অ্যাপ বিজ্ঞপ্তি: Laravel ডাটাবেস নোটিফিকেশন (`notifications`
  টেবিল)। ঘণ্টা আইকনে অপঠিত সংখ্যা, `/notifications`-এ তালিকা,
  ক্লিক করলে সংশ্লিষ্ট আইটেমে (জমা/দাবি/রিভিউ/আবেদন/প্রিমিয়াম
  অনুরোধ/হালনাগাদের অনুরোধ) যায়।
- কে কী দেখে: অ্যাডমিন সব অ্যাডমিন-ইভেন্ট দেখে; প্রতিনিধি শুধু
  নিজের মাদ্রাসার ইভেন্ট দেখে — অন্য প্রতিনিধির কিছু দেখে না।
- মেইল: একই ঘটনার জন্য কিউ করা Mailable (নতুন জমা, প্রিমিয়াম
  অনুরোধ, চাকরির আবেদন, হালনাগাদ/প্রিমিয়াম সিদ্ধান্ত, মেয়াদ-সতর্কতা)।
- পুশ নোটিফিকেশন (VAPID/Web Push) **করা হয়নি** — ভবিষ্যতের কাজ।

## ৯. ব্যাকআপ

- ডাটাবেস: `php artisan madrasakhoj:backup` (অথবা `mysqldump`) —
  নিয়মিত ব্যাকআপের ব্যবস্থা VPS-এ ক্রন দিয়ে করুন।
- `storage/app/public/covers/` (কভার ছবি) ফাইল-ব্যাকআপে রাখুন।

## এখনো বাকি (লাইভ সময়ের কাজ)

- Supervisor চালু করা (উপরে ৫ নম্বর) + `schedule:run` ক্রন (৬ নম্বর)।
- `MAIL_*` মান Brevo/Resend ড্যাশবোর্ড থেকে বসানো (৩ নম্বর)।
- `ADMIN_PASSWORD` বদলানো, Search Console-এ সাইটম্যাপ জমা দেওয়া।
- VAPID পুশ নোটিফিকেশন — এখনো করা হয়নি।
