# EventAccessManager - سیستم مدیریت دسترسی و احراز هویت همایش

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-11.x-red.svg" alt="Laravel Version">
  <img src="https://img.shields.io/badge/PHP-8.1+-blue.svg" alt="PHP Version">
  <img src="https://img.shields.io/badge/License-MIT-green.svg" alt="License">
  <img src="https://img.shields.io/badge/Status-Production%20Ready-brightgreen.svg" alt="Status">
</p>

## 📋 توضیحات پروژه

**EventAccessManager** یک سیستم جامع مدیریت دسترسی و احراز هویت برای همایش‌ها و رویدادها است که بر روی پلتفرم **بله** پیاده‌سازی شده است. این سیستم امکان مدیریت لیست سفید شرکت‌کنندگان، احراز هویت در روز مراسم و مدیریت گروه‌ها را فراهم می‌کند.

### 🎯 اهداف اصلی

- **مدیریت لیست سفید**: کنترل دسترسی شرکت‌کنندگان بر اساس فایل Excel
- **احراز هویت Real-time**: بررسی و تایید حضور در روز مراسم
- **مدیریت گروه**: کنترل عضویت و مسدودیت خودکار در گروه‌های بله
- **سیستم نقش‌ها**: مدیریت سطوح دسترسی مختلف (سوپر ادمین، ادمین، کاربر)

## 🚀 ویژگی‌های کلیدی

### 📊 مدیریت لیست سفید
- آپلود فایل Excel با اطلاعات شرکت‌کنندگان
- پردازش خودکار و اعتبارسنجی داده‌ها
- آپدیت دسترسی‌ها بر اساس لیست جدید
- ارسال پیام خوش‌آمدید به شرکت‌کنندگان جدید

### 🔐 احراز هویت
- ورودی شماره تماس یا کد ملی
- بررسی مجوز دسترسی
- جلوگیری از ورود تکراری
- ثبت زمان و شخص احرازکننده

### 👥 مدیریت گروه
- عضویت خودکار کاربران مجاز
- مسدودیت فوری کاربران غیرمجاز
- رفع مسدودیت در صورت کسب مجوز
- ردیابی وضعیت اعضا

### 🎛️ سیستم نقش‌ها
- **سوپر ادمین**: آپلود Excel، مدیریت ادمین‌ها، آمار کلی
- **ادمین**: احراز هویت شرکت‌کنندگان
- **کاربر**: استفاده عادی از ربات

## 🏗️ معماری سیستم

### 📁 ساختار پروژه

```
EventAccessManager/
├── app/
│   ├── Http/Controllers/
│   │   ├── BaleController.php      # مدیریت Webhook
│   │   └── AdminController.php     # API های مدیریتی
│   ├── Models/
│   │   ├── User.php               # مدل کاربران
│   │   ├── Group.php              # مدل گروه‌ها
│   │   └── UserGroupStatus.php    # وضعیت کاربران در گروه
│   └── Services/                  # سرویس‌های کسب‌وکار
│       ├── BaleApiService.php     # API بله
│       ├── UserService.php        # مدیریت کاربران
│       ├── GroupService.php       # مدیریت گروه‌ها
│       ├── ExcelService.php       # پردازش Excel
│       ├── KeyboardService.php    # مدیریت کیبوردها
│       └── MessageService.php     # مدیریت پیام‌ها
├── config/
│   ├── bale.php                   # تنظیمات بله
│   └── messages.php               # پیام‌های فارسی
├── database/migrations/           # Migration های دیتابیس
└── routes/web.php                 # مسیرهای API
```

### 🗄️ ساختار دیتابیس

#### جدول Users
```sql
- id (Primary Key)
- bale_chat_id (Unique, Nullable)
- username, first_name, last_name
- phone_number (Unique, Nullable)
- national_code, city
- role (super_admin, admin, user)
- event_access_granted (Boolean)
- attended_at (Timestamp)
- attend_verified_by (Foreign Key)
- created_at, updated_at
```

#### جدول Groups
```sql
- id (Primary Key)
- group_id (Unique)
- group_title, group_type
- invite_link
- is_active (Boolean)
- created_at, updated_at
```

#### جدول UserGroupStatus
```sql
- id (Primary Key)
- user_id (Foreign Key)
- group_id (Foreign Key)
- status (member, not_member, banned)
- joined_at, left_at, banned_at, unbanned_at
- ban_reason
- created_at, updated_at
```

## 🛠️ نصب و راه‌اندازی

### پیش‌نیازها
- PHP 8.1 یا بالاتر
- Composer
- MySQL 5.7+ یا SQLite
- Laravel 11.x

### مراحل نصب

1. **کلون کردن پروژه**
```bash
git clone <repository-url>
cd EventAccessManager
```

2. **نصب وابستگی‌ها**
```bash
composer install
```

3. **تنظیم محیط**
```bash
cp .env.example .env
php artisan key:generate
```

4. **تنظیم دیتابیس**
```bash
# در فایل .env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=eventaccessmanager
DB_USERNAME=root
DB_PASSWORD=

# یا برای SQLite
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
```

5. **اجرای Migration ها**
```bash
php artisan migrate
```

6. **تنظیم توکن بله**
```bash
# در فایل .env
BALE_BOT_TOKEN=your_bot_token_here
BALE_WEBHOOK_URL=https://yourdomain.com/webhook/bale
EVENT_TITLE=عنوان همایش
EVENT_LOCATION=مکان همایش
EVENT_DATE=2025-01-15
EVENT_TIME=18:00
EVENT_DESCRIPTION=توضیحات همایش
```

7. **اجرای سرور**
```bash
php artisan serve
```

8. **تنظیم Webhook**
```bash
# روش 1: استفاده از Artisan Command (پیشنهادی)
php artisan bale:set-webhook https://yourdomain.com/webhook/bale

# روش 2: استفاده از curl
curl -X POST "https://tapi.bale.ai/bot<TOKEN>/setWebhook" \
     -H "Content-Type: application/json" \
     -d '{"url": "https://yourdomain.com/webhook/bale"}'

# بررسی وضعیت webhook
php artisan bale:set-webhook --info
```

## 📱 نحوه استفاده

### برای کاربران عادی

1. **شروع**: ارسال `/start` به ربات
2. **اشتراک شماره**: کلیک روی دکمه اشتراک‌گذاری شماره تماس
3. **دریافت پیام**: دریافت پیام خوش‌آمدید یا عدم ثبت‌نام

### برای ادمین‌ها

#### سوپر ادمین
- **آپلود Excel**: آپدیت لیست شرکت‌کنندگان
- **مدیریت ادمین**: تغییر نقش کاربران
- **آمار کلی**: مشاهده وضعیت سیستم
- **احراز هویت**: تایید حضور شرکت‌کنندگان

#### ادمین
- **احراز هویت**: ورود شماره تماس یا کد ملی
- **تایید حضور**: ثبت ورود شرکت‌کنندگان

## 🔧 API Endpoints

### Webhook
```
POST /webhook/bale
```

### Admin API
```
POST /api/admin/upload-excel          # آپلود Excel
GET  /api/admin/user/{id}             # دریافت اطلاعات کاربر
POST /api/admin/change-role           # تغییر نقش
POST /api/admin/get-user-by-phone-or-national  # جستجوی کاربر
GET  /api/admin/stats                 # آمار سیستم
GET  /api/admin/admins                # لیست ادمین‌ها
POST /api/admin/verify-attendance     # احراز حضور
```

### Health Check
```
GET /health
```

## ⚙️ Artisan Commands

### مدیریت Webhook
```bash
# تنظیم webhook
php artisan bale:set-webhook https://yourdomain.com/webhook/bale

# حذف webhook
php artisan bale:set-webhook --delete

# دریافت اطلاعات webhook
php artisan bale:set-webhook --info

# استفاده از URL موجود در .env
php artisan bale:set-webhook
```

### سایر Commands
```bash
# پاک کردن cache
php artisan config:clear
php artisan cache:clear

# اجرای migration ها
php artisan migrate

# تولید کلید اپلیکیشن
php artisan key:generate
```

## 📊 فرمت فایل Excel

فایل Excel باید شامل ستون‌های زیر باشد:

| نام | شماره تماس | کد ملی | شهر |
|-----|-------------|--------|-----|
| علی احمدی | 09123456789 | 1234567890 | تهران |
| فاطمه محمدی | 09987654321 | 0987654321 | اصفهان |

## 🔒 امنیت

- **اعتبارسنجی ورودی**: بررسی فرمت شماره تماس و کد ملی
- **کنترل دسترسی**: بررسی نقش کاربران در تمام عملیات
- **لاگ‌گیری**: ثبت تمام فعالیت‌ها در فایل لاگ
- **اعتبارسنجی فایل**: بررسی فرمت و محتوای فایل Excel

## 🐛 عیب‌یابی

### مشکلات رایج

1. **خطای اتصال دیتابیس**
```bash
# بررسی تنظیمات .env
php artisan config:clear
php artisan cache:clear
```

2. **خطای Webhook**
```bash
# بررسی وضعیت webhook
php artisan bale:set-webhook --info

# بررسی لاگ‌ها
tail -f storage/logs/laravel.log

# تست webhook
php artisan bale:set-webhook https://yourdomain.com/webhook/bale
```

3. **مشکل در پردازش Excel**
```bash
# بررسی فرمت فایل
# اطمینان از وجود ستون‌های مورد نیاز
# بررسی مجوزهای فایل
```

4. **مشکل در تنظیمات بله**
```bash
# بررسی توکن
php artisan bale:set-webhook --info

# حذف و تنظیم مجدد webhook
php artisan bale:set-webhook --delete
php artisan bale:set-webhook https://yourdomain.com/webhook/bale
```

## 📈 مانیتورینگ

### لاگ‌های مهم
- `storage/logs/laravel.log`: لاگ اصلی سیستم
- Webhook requests: تمام درخواست‌های دریافتی
- Excel processing: نتایج پردازش فایل‌ها
- User activities: فعالیت‌های کاربران

### آمار قابل ردیابی
- تعداد کل کاربران
- تعداد ثبت‌نامی‌ها
- تعداد حاضرین
- تعداد ادمین‌ها

## 🤝 مشارکت

برای مشارکت در پروژه:

1. Fork کنید
2. Branch جدید ایجاد کنید (`git checkout -b feature/amazing-feature`)
3. تغییرات را commit کنید (`git commit -m 'Add amazing feature'`)
4. Push کنید (`git push origin feature/amazing-feature`)
5. Pull Request ایجاد کنید

## 📄 مجوز

این پروژه تحت مجوز MIT منتشر شده است. برای جزئیات بیشتر فایل [LICENSE](LICENSE) را مطالعه کنید.

## 📞 پشتیبانی

برای گزارش باگ یا درخواست ویژگی جدید، لطفاً از بخش [Issues](https://github.com/your-repo/issues) استفاده کنید.

## 🙏 تشکر

- [Laravel Framework](https://laravel.com) برای فریمورک قدرتمند
- [Bale Platform](https://bale.ai) برای API ربات
- [PhpSpreadsheet](https://phpspreadsheet.readthedocs.io/) برای پردازش Excel

---

<p align="center">
  ساخته شده با ❤️ برای جامعه ایرانی
</p>
