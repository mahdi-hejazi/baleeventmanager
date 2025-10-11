# EventAccessManager - سیستم مدیریت دسترسی و احراز هویت همایش

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-11.x-red.svg" alt="Laravel Version">
  <img src="https://img.shields.io/badge/PHP-8.2+-blue.svg" alt="PHP Version">
  <img src="https://img.shields.io/badge/License-MIT-green.svg" alt="License">
  <img src="https://img.shields.io/badge/Status-Production%20Ready-brightgreen.svg" alt="Status">
</p>

<p align="center">
  <strong>سیستم جامع مدیریت دسترسی و احراز هویت برای همایش‌ها و رویدادها</strong><br>
  <em>پیاده‌سازی شده بر روی پلتفرم بله با Laravel</em>
</p>

---

## 📋 فهرست مطالب

- [معرفی پروژه](#معرفی-پروژه)
- [ویژگی‌های کلیدی](#ویژگی‌های-کلیدی)
- [معماری سیستم](#معماری-سیستم)
- [نصب و راه‌اندازی](#نصب-و-راه‌اندازی)
- [نحوه استفاده](#نحوه-استفاده)
- [API Documentation](#api-documentation)
- [پیکربندی](#پیکربندی)
- [امنیت](#امنیت)
- [عیب‌یابی](#عیب‌یابی)
- [مشارکت](#مشارکت)

---

## 🎯 معرفی پروژه

**EventAccessManager** یک سیستم پیشرفته و جامع برای مدیریت دسترسی و احراز هویت در همایش‌ها و رویدادها است که بر روی پلتفرم **بله** پیاده‌سازی شده است. این سیستم با استفاده از Laravel 11 و PHP 8.2+ توسعه یافته و قابلیت‌های زیر را ارائه می‌دهد:

### اهداف اصلی:
- ✅ **مدیریت لیست سفید**: کنترل دسترسی شرکت‌کنندگان بر اساس فایل Excel
- ✅ **احراز هویت Real-time**: بررسی و تایید حضور در روز مراسم
- ✅ **مدیریت گروه**: کنترل عضویت و مسدودیت خودکار در گروه‌های بله
- ✅ **سیستم نقش‌ها**: مدیریت سطوح دسترسی مختلف (سوپر ادمین، ادمین، کاربر)
- ✅ **گزارش‌گیری**: خروجی Excel کامل با آمار و جزئیات

---

## 🚀 ویژگی‌های کلیدی

### 📊 مدیریت لیست سفید
- **آپلود فایل Excel** با اطلاعات شرکت‌کنندگان
- **پردازش خودکار** و اعتبارسنجی داده‌ها
- **آپدیت دسترسی‌ها** بر اساس لیست جدید
- **ارسال پیام خوش‌آمدید** به شرکت‌کنندگان جدید
- **گزارش خطاهای تفصیلی** در صورت وجود مشکل

### 🔐 احراز هویت پیشرفته
- **ورودی چندگانه**: شماره تماس یا کد ملی
- **بررسی مجوز دسترسی** و جلوگیری از ورود تکراری
- **ثبت زمان و شخص احرازکننده**
- **فرایند احراز پیوسته**: امکان احراز چندین نفر بدون خروج از حالت احراز
- **مدیریت هوشمند سشن**: حفظ وضعیت احراز حتی پس از تایید/لغو

### 👥 مدیریت گروه هوشمند
- **عضویت خودکار** کاربران مجاز
- **مسدودیت فوری** کاربران غیرمجاز
- **رفع مسدودیت** در صورت کسب مجوز
- **ردیابی وضعیت اعضا** و تاریخچه تغییرات

### 🎛️ سیستم نقش‌های پیشرفته
- **سوپر ادمین**: آپلود Excel، مدیریت ادمین‌ها، آمار کلی، خروجی Excel
- **ادمین**: احراز هویت شرکت‌کنندگان
- **کاربر**: استفاده عادی از ربات

### 📊 گزارش‌گیری و آمار
- **خروجی Excel جامع**: گزارش کامل کاربران با تمام اطلاعات
- **آمار کلی**: تعداد کل کاربران، ثبت‌نامی‌ها، حاضرین و ادمین‌ها
- **جزئیات احراز**: زمان حضور و نام احرازکننده
- **عضویت گروه‌ها**: لیست گروه‌هایی که کاربر عضو آن‌ها است

---

## 🏗️ معماری سیستم

### 📁 ساختار پروژه

```
EventAccessManager/
├── app/
│   ├── Http/Controllers/          # کنترلرهای API
│   │   ├── BaleController.php     # مدیریت Webhook
│   │   └── AdminController.php    # API های مدیریتی
│   ├── Models/                    # مدل‌های Eloquent
│   │   ├── User.php              # مدل کاربران
│   │   ├── Group.php             # مدل گروه‌ها
│   │   ├── UserGroupStatus.php   # وضعیت کاربران در گروه
│   │   └── UserSession.php       # مدل سشن‌های کاربران
│   └── Services/                  # سرویس‌های کسب‌وکار
│       ├── BaleApiService.php    # API بله
│       ├── UserService.php       # مدیریت کاربران
│       ├── GroupService.php      # مدیریت گروه‌ها
│       ├── ExcelService.php      # پردازش Excel
│       ├── KeyboardService.php   # مدیریت کیبوردها
│       ├── MessageService.php    # مدیریت پیام‌ها
│       └── SessionService.php    # مدیریت سشن‌ها
├── config/                       # فایل‌های پیکربندی
│   ├── bale.php                 # تنظیمات بله
│   └── messages.php             # پیام‌های فارسی
├── database/migrations/          # Migration های دیتابیس
└── routes/web.php               # مسیرهای API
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

#### جدول UserSessions
```sql
- id (Primary Key)
- user_id (Foreign Key)
- state (idle, verification_mode, role_change_mode, excel_upload_mode, waiting_excel_confirmation)
- data (JSON - ذخیره اطلاعات موقت)
- expires_at (Timestamp - زمان انقضا)
- created_at, updated_at
```

---

## 🛠️ نصب و راه‌اندازی

### پیش‌نیازها
- **PHP** 8.2 یا بالاتر
- **Composer** برای مدیریت وابستگی‌ها
- **MySQL** 5.7+ یا **SQLite**
- **Laravel** 11.x
- **Git** برای کلون کردن پروژه

### مراحل نصب

#### 1️⃣ کلون کردن پروژه
```bash
git clone <repository-url>
cd EventAccessManager
```

#### 2️⃣ نصب وابستگی‌ها
```bash
composer install
```

#### 3️⃣ تنظیم محیط
```bash
cp .env.example .env
php artisan key:generate
```

#### 4️⃣ تنظیم دیتابیس
```bash
# در فایل .env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=eventaccessmanager
DB_USERNAME=root
DB_PASSWORD=your_password

# یا برای SQLite
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
```

#### 5️⃣ اجرای Migration ها
```bash
php artisan migrate
```

#### 6️⃣ اجرای Seeder ها (اختیاری)
```bash
# اجرای تمام seeder ها
php artisan db:seed

# اجرای seeder خاص
php artisan db:seed --class=SuperAdminSeeder

# اجرای migration و seeder با هم
php artisan migrate --seed
```

**نکته**: Seeder `SuperAdminSeeder` سه کاربر سوپر ادمین با شماره‌های زیر ایجاد می‌کند:
- `09910691698` - برنامه نویس
- `09112166887` - هادی رستم پور  
- `09111157181` - مجتبی فروغی

#### 7️⃣ تنظیم توکن بله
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

#### 8️⃣ اجرای سرور
```bash
php artisan serve
```

#### 9️⃣ تنظیم Webhook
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

---

## 📱 نحوه استفاده

### برای کاربران عادی

#### شروع کار
1. **شروع**: ارسال `/start` به ربات
2. **اشتراک شماره**: کلیک روی دکمه اشتراک‌گذاری شماره تماس
3. **دریافت پیام**: دریافت پیام خوش‌آمدید یا عدم ثبت‌نام

### برای ادمین‌ها

#### سوپر ادمین
- **📊 آپلود Excel**: آپدیت لیست شرکت‌کنندگان
- **👥 مدیریت ادمین**: تغییر نقش کاربران
- **📈 وضعیت کل**: مشاهده وضعیت سیستم و دریافت گزارش Excel
- **📋 خروجی Excel**: دریافت فایل Excel کامل با تمام اطلاعات کاربران
- **✅ احراز هویت**: تایید حضور شرکت‌کنندگان

#### ادمین
- **✅ احراز هویت**: ورود شماره تماس یا کد ملی
- **تایید حضور**: ثبت ورود شرکت‌کنندگان
- **احراز پیوسته**: امکان احراز چندین نفر پشت سر هم بدون خروج از حالت احراز

---

## 📚 API Documentation

### Webhook Endpoints

#### دریافت Webhook از بله
```
POST /webhook/bale
```

### Admin API Endpoints

#### آپلود فایل Excel
```
POST /api/admin/upload-excel
```

#### دریافت اطلاعات کاربر
```
GET /api/admin/user/{id}
```

#### تغییر نقش کاربر
```
POST /api/admin/change-role
```

#### جستجوی کاربر
```
POST /api/admin/get-user-by-phone-or-national
```

#### دریافت آمار سیستم
```
GET /api/admin/stats
```

#### لیست ادمین‌ها
```
GET /api/admin/admins
```

#### احراز حضور
```
POST /api/admin/verify-attendance
```

### Health Check
```
GET /health
```

---

## ⚙️ پیکربندی

### تنظیمات بله (config/bale.php)
```php
return [
    'bot_token' => env('BALE_BOT_TOKEN'),
    'api_url' => 'https://tapi.bale.ai/bot',
    'bot_id' => env('BALE_BOT_ID'),
    'webhook_url' => env('BALE_WEBHOOK_URL'),
    
    'event' => [
        'title' => env('EVENT_TITLE', 'همایش'),
        'location' => env('EVENT_LOCATION', 'تهران'),
        'date' => env('EVENT_DATE', '2025-01-15'),
        'time' => env('EVENT_TIME', '18:00'),
        'description' => env('EVENT_DESCRIPTION', 'توضیحات همایش'),
    ],
    
    'group' => [
        'invite_link' => env('BALE_GROUP_INVITE_LINK'),
    ],
];
```

### تنظیمات پیام‌ها (config/messages.php)
```php
return [
    'welcome' => 'خوش آمدید! شما در لیست شرکت‌کنندگان همایش قرار دارید.',
    'not_registered' => 'شما در لیست شرکت‌کنندگان همایش قرار ندارید.',
    'event_info' => '📅 تاریخ: {date} - ⏰ ساعت: {time} - 📍 مکان: {location}',
];
```

---

## 🔒 امنیت

### ویژگی‌های امنیتی
- **اعتبارسنجی ورودی**: بررسی فرمت شماره تماس و کد ملی
- **کنترل دسترسی**: بررسی نقش کاربران در تمام عملیات
- **لاگ‌گیری**: ثبت تمام فعالیت‌ها در فایل لاگ
- **اعتبارسنجی فایل**: بررسی فرمت و محتوای فایل Excel
- **مدیریت امن سشن**: بررسی وضعیت سشن قبل از نمایش دکمه‌ها
- **جلوگیری از دسترسی غیرمجاز**: نمایش دکمه‌های مناسب بر اساس وضعیت فعلی
- **انقضای سشن**: سشن‌ها پس از 2 ساعت منقضی می‌شوند

### نکات امنیتی مهم
- توکن ربات را در فایل `.env` نگهداری کنید
- از HTTPS برای webhook استفاده کنید
- دسترسی به فایل‌های Excel را محدود کنید
- لاگ‌ها را به‌طور منظم بررسی کنید

---

## 🐛 عیب‌یابی

### مشکلات رایج

#### 1️⃣ خطای اتصال دیتابیس
```bash
# بررسی تنظیمات .env
php artisan config:clear
php artisan cache:clear
```

#### 2️⃣ خطای Webhook
```bash
# بررسی وضعیت webhook
php artisan bale:set-webhook --info

# بررسی لاگ‌ها
tail -f storage/logs/laravel.log

# تست webhook
php artisan bale:set-webhook https://yourdomain.com/webhook/bale
```

#### 3️⃣ مشکل در پردازش Excel
```bash
# بررسی فرمت فایل
# اطمینان از وجود ستون‌های مورد نیاز
# بررسی مجوزهای فایل
```

#### 4️⃣ مشکل در تنظیمات بله
```bash
# بررسی توکن
php artisan bale:set-webhook --info

# حذف و تنظیم مجدد webhook
php artisan bale:set-webhook --delete
php artisan bale:set-webhook https://yourdomain.com/webhook/bale
```

#### 5️⃣ مشکل در فرایند احراز هویت
```bash
# بررسی لاگ‌های احراز هویت
tail -f storage/logs/laravel.log | grep "verification"

# بررسی وضعیت سشن‌ها
php artisan tinker
>>> App\Models\UserSession::where('state', 'verification_mode')->get();

# پاک کردن سشن‌های منقضی
php artisan tinker
>>> App\Services\SessionService::cleanExpiredSessions();
```

---

## 📊 مانیتورینگ

### لاگ‌های مهم
- `storage/logs/laravel.log`: لاگ اصلی سیستم
- **Webhook requests**: تمام درخواست‌های دریافتی
- **Excel processing**: نتایج پردازش فایل‌ها
- **User activities**: فعالیت‌های کاربران
- **Verification sessions**: وضعیت سشن‌های احراز هویت
- **Session management**: مدیریت سشن‌ها و تغییرات وضعیت
- **Document uploads**: ارسال فایل‌های Excel و نتایج آن
- **Group message filtering**: فیلتر پیام‌های گروه

### آمار قابل ردیابی
- تعداد کل کاربران
- تعداد ثبت‌نامی‌ها
- تعداد حاضرین
- تعداد ادمین‌ها
- **سشن‌های فعال احراز**: تعداد کاربران در حال احراز
- **نرخ موفقیت احراز**: درصد احرازهای موفق
- **زمان متوسط احراز**: مدت زمان متوسط برای هر احراز
- **خروجی‌های Excel**: تعداد و حجم فایل‌های Excel ارسال شده
- **پیام‌های فیلتر شده**: تعداد پیام‌های گروه که نادیده گرفته شده‌اند
- **نرخ موفقیت ارسال فایل**: درصد موفقیت در ارسال فایل‌های Excel

---

## 🤝 مشارکت

برای مشارکت در پروژه:

1. **Fork** کنید
2. **Branch** جدید ایجاد کنید (`git checkout -b feature/amazing-feature`)
3. تغییرات را **commit** کنید (`git commit -m 'Add amazing feature'`)
4. **Push** کنید (`git push origin feature/amazing-feature`)
5. **Pull Request** ایجاد کنید

### راهنمای مشارکت
- کد را طبق استانداردهای Laravel بنویسید
- تست‌های مناسب اضافه کنید
- مستندات را به‌روزرسانی کنید
- تغییرات را در فایل CHANGELOG.md ثبت کنید

---

## 📄 مجوز

این پروژه تحت مجوز **MIT** منتشر شده است. برای جزئیات بیشتر فایل [LICENSE](LICENSE) را مطالعه کنید.

---

## 📞 پشتیبانی

برای گزارش باگ یا درخواست ویژگی جدید، لطفاً از بخش [Issues](https://github.com/your-repo/issues) استفاده کنید.

### اطلاعات تماس
- **ایمیل**: support@example.com
- **تلگرام**: @your_username
- **وب‌سایت**: https://your-website.com

---

## 🙏 تشکر

- [Laravel Framework](https://laravel.com) برای فریمورک قدرتمند
- [Bale Platform](https://bale.ai) برای API ربات
- [PhpSpreadsheet](https://phpspreadsheet.readthedocs.io/) برای پردازش Excel
- **تیم توسعه** برای بهبودهای مداوم و ویژگی‌های جدید

---

<p align="center">
  <strong>ساخته شده با ❤️ برای جامعه ایرانی</strong><br>
  <em>EventAccessManager - مدیریت هوشمند دسترسی و احراز هویت</em>
</p>