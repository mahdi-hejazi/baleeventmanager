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
- **فرایند احراز پیوسته**: امکان احراز چندین نفر بدون خروج از حالت احراز
- **مدیریت هوشمند سشن**: حفظ وضعیت احراز حتی پس از تایید/لغو
- **پیام‌های بهبود یافته**: راهنمایی واضح برای ادامه فرایند احراز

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
│   │   ├── UserGroupStatus.php    # وضعیت کاربران در گروه
│   │   └── UserSession.php        # مدل سشن‌های کاربران
│   └── Services/                  # سرویس‌های کسب‌وکار
│       ├── BaleApiService.php     # API بله
│       ├── UserService.php        # مدیریت کاربران
│       ├── GroupService.php       # مدیریت گروه‌ها
│       ├── ExcelService.php       # پردازش Excel
│       ├── KeyboardService.php    # مدیریت کیبوردها
│       ├── MessageService.php     # مدیریت پیام‌ها
│       └── SessionService.php     # مدیریت سشن‌ها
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

#### جدول UserSessions
```sql
- id (Primary Key)
- user_id (Foreign Key)
- state (idle, verification_mode, role_change_mode, excel_upload_mode, waiting_excel_confirmation)
- data (JSON - ذخیره اطلاعات موقت)
- expires_at (Timestamp - زمان انقضا)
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

6. **اجرای Seeder ها (اختیاری)**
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

7. **تنظیم توکن بله**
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
- **احراز پیوسته**: امکان احراز چندین نفر پشت سر هم بدون خروج از حالت احراز
- **مدیریت سشن هوشمند**: سیستم به‌طور خودکار وضعیت احراز را حفظ می‌کند

## 📝 تغییرات اخیر (v2.1.0)

### ✨ بهبودهای جدید:
- **فرایند احراز پیوسته**: امکان احراز چندین نفر بدون خروج از حالت احراز
- **مدیریت هوشمند سشن**: حفظ وضعیت احراز حتی پس از تایید/لغو
- **بررسی امنیتی سشن**: نمایش دکمه‌های مناسب بر اساس وضعیت فعلی
- **پیام‌های بهبود یافته**: راهنمایی واضح‌تر برای ادامه فرایند
- **مدل UserSession**: مدیریت پیشرفته سشن‌های کاربران
- **سرویس SessionService**: مدیریت مرکزی سشن‌ها

### 🔧 بهبودهای فنی:
- اضافه شدن جدول `user_sessions` برای مدیریت سشن‌ها
- بهبود منطق callback handlers برای احراز هویت
- اضافه شدن بررسی وضعیت سشن در تمام عملیات
- بهبود پیام‌های خطا و راهنمایی کاربران

## 🚀 ویژگی‌های جدید احراز هویت

### ✨ فرایند احراز پیوسته
سیستم جدید احراز هویت امکان احراز چندین نفر را بدون خروج از حالت احراز فراهم می‌کند:

#### 🔄 جریان کار بهبود یافته:
1. **ورود به حالت احراز**: ادمین دکمه "✅ احراز ورود" را می‌زند
2. **وارد کردن اطلاعات**: شماره تماس یا کد ملی وارد می‌شود
3. **تایید/لغو**: دکمه تایید یا لغو زده می‌شود
4. **ادامه فرایند**: سیستم در حالت احراز باقی می‌ماند
5. **احراز بعدی**: ادمین می‌تواند بلافاصله شماره بعدی را وارد کند

#### 🎯 مزایای کلیدی:
- **سرعت بالا**: نیازی به بازگشت به منو نیست
- **راحتی بیشتر**: فرایند احراز پیوسته و روان
- **مدیریت هوشمند سشن**: سیستم وضعیت احراز را حفظ می‌کند
- **پیام‌های واضح**: راهنمایی روشن برای ادامه فرایند

#### 🛡️ امنیت و قابلیت اطمینان:
- **بررسی وضعیت سشن**: دکمه‌های احراز فقط در حالت احراز نمایش داده می‌شود
- **مدیریت هوشمند**: اگر کاربر از حالت احراز خارج شود، دکمه‌های مناسب نمایش داده می‌شود
- **جلوگیری از خطا**: سیستم از نمایش دکمه‌های نامناسب جلوگیری می‌کند

#### 📱 تجربه کاربری بهبود یافته:
```
✅ احراز ورود با موفقیت انجام شد!

👤 نام: علی احمدی
🆔 آی‌دی: 123
📱 شماره: 09123456789
🆔 کد ملی: 1234567890
🏙️ شهر: تهران
🔑 نقش: کاربر عادی
✅ مجوز ورود: دارد

⏰ زمان احراز: 2025-01-15 18:30:45
👤 احرازکننده: محمد رضایی

برای احراز شماره بعدی، شماره تماس یا کد ملی را وارد کنید:
```

### 🔧 API Endpoints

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

### مدیریت Seeder ها
```bash
# اجرای تمام seeder ها
php artisan db:seed

# اجرای seeder خاص
php artisan db:seed --class=SuperAdminSeeder

# اجرای migration و seeder با هم
php artisan migrate --seed

# مشاهده لیست seeder های موجود
php artisan db:seed --help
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

## 📊 راهنمای کامل فایل Excel

### 🔴 ستون‌های اجباری:
- **شماره تماس** (یکی از این نام‌ها): `phone`، `شماره تماس`، `phone_number`، `mobile`، `موبایل`

### 🟡 ستون‌های اختیاری:
- **نام** (یکی از این نام‌ها): `name`، `نام`، `full_name`، `first_name`
- **کد ملی** (یکی از این نام‌ها): `national_code`، `کد ملی`، `کدملی`، `national_id`، `id_number`
- **شهر** (یکی از این نام‌ها): `city`، `شهر`، `location`، `address`

### 📝 مثال فایل Excel:
```
| شماره تماس | نام | کد ملی | شهر |
|------------|-----|--------|-----|
| 09123456789| علی | 1234567890 | تهران |
| 09987654321| مریم | 0987654321 | اصفهان |
```

### 📊 پردازش بعد از آپلود:

**1️⃣ اعتبارسنجی:**
- چک کردن وجود ستون شماره تماس
- بررسی صحت شماره‌های تماس
- نمایش خطاهای موجود

**2️⃣ پردازش داده‌ها:**
- **کاربران جدید**: اگر شماره تماس در سیستم نباشد، کاربر جدید ایجاد می‌شود
- **کاربران موجود**: اطلاعات آن‌ها بروزرسانی می‌شود
- **اعطای دسترسی**: همه کاربران در فایل Excel دسترسی رویداد دریافت می‌کنند

**3️⃣ حذف دسترسی:**
- کاربرانی که در فایل Excel نیستند، دسترسی آن‌ها لغو می‌شود

**4️⃣ ارسال پیام خوش‌آمدگویی:**
- به کاربران جدید یا کاربرانی که دسترسی جدید دریافت کرده‌اند

**5️⃣ گزارش نهایی:**
- تعداد کل رکوردها
- تعداد پردازش شده
- تعداد ایجاد شده
- تعداد بروزرسانی شده
- لیست خطاها (اگر وجود داشته باشد)

### ⚠️ نکات مهم:
- فایل باید فرمت `.xlsx` یا `.xls` باشد
- ردیف اول باید شامل نام ستون‌ها باشد
- شماره تماس نمی‌تواند خالی باشد
- عملیات برگشت‌ناپذیر است

### 🔄 جریان کامل آپلود:

1. **شروع**: کاربر دکمه "📊 آپلود Excel آپدیت" را می‌زند
2. **ارسال فایل**: فایل Excel (.xlsx یا .xls) ارسال می‌شود
3. **اعتبارسنجی**: سیستم فایل را بررسی می‌کند
4. **تأیید**: در صورت موفقیت، از کاربر تأیید می‌خواهد
5. **پردازش**: داده‌ها پردازش و بروزرسانی می‌شوند
6. **گزارش**: نتایج نهایی نمایش داده می‌شود

### ❌ پیام‌های خطای رایج:

```
❌ خطاهای موجود در فایل Excel:

• ستون‌های شماره تماس وجود ندارد.
• ستون‌های یافت شده: نام، شهر
• لطفاً مطمئن شوید که ستون‌های زیر در فایل Excel موجود است:
• شماره تماس (phone, شماره تماس, phone_number, mobile, موبایل)
• نام (اختیاری: name, نام, full_name, first_name)
• کد ملی (اختیاری: national_code, کد ملی, national_id, id_number)
• شهر (اختیاری: city, شهر, location, address)

لطفاً فایل را اصلاح کرده و دوباره ارسال کنید.
```

### ✅ پیام تأیید موفق:

```
✅ فایل Excel با موفقیت دریافت و اعتبارسنجی شد.

📁 نام فایل: users.xlsx
📊 فایل آماده پردازش است.

آیا می‌خواهید اطلاعات کاربران را بروزرسانی کنید؟

⚠️ توجه: این عملیات ممکن است کاربران جدید اضافه کند یا اجازه ورود کاربران موجود را تغییر دهد.
```

## 🔒 امنیت

- **اعتبارسنجی ورودی**: بررسی فرمت شماره تماس و کد ملی
- **کنترل دسترسی**: بررسی نقش کاربران در تمام عملیات
- **لاگ‌گیری**: ثبت تمام فعالیت‌ها در فایل لاگ
- **اعتبارسنجی فایل**: بررسی فرمت و محتوای فایل Excel
- **مدیریت امن سشن**: بررسی وضعیت سشن قبل از نمایش دکمه‌ها
- **جلوگیری از دسترسی غیرمجاز**: نمایش دکمه‌های مناسب بر اساس وضعیت فعلی
- **انقضای سشن**: سشن‌ها پس از 2 ساعت منقضی می‌شوند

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

5. **مشکل در فرایند احراز هویت**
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

6. **مشکل در مدیریت سشن**
```bash
# بررسی سشن‌های فعال
php artisan tinker
>>> App\Models\UserSession::where('expires_at', '>', now())->get();

# پاک کردن تمام سشن‌ها (در صورت نیاز)
php artisan tinker
>>> App\Models\UserSession::truncate();
```

## 📈 مانیتورینگ

### لاگ‌های مهم
- `storage/logs/laravel.log`: لاگ اصلی سیستم
- Webhook requests: تمام درخواست‌های دریافتی
- Excel processing: نتایج پردازش فایل‌ها
- User activities: فعالیت‌های کاربران
- **Verification sessions**: وضعیت سشن‌های احراز هویت
- **Session management**: مدیریت سشن‌ها و تغییرات وضعیت

### آمار قابل ردیابی
- تعداد کل کاربران
- تعداد ثبت‌نامی‌ها
- تعداد حاضرین
- تعداد ادمین‌ها
- **سشن‌های فعال احراز**: تعداد کاربران در حال احراز
- **نرخ موفقیت احراز**: درصد احرازهای موفق
- **زمان متوسط احراز**: مدت زمان متوسط برای هر احراز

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
- **تیم توسعه** برای بهبودهای مداوم و ویژگی‌های جدید

---

<p align="center">
  ساخته شده با ❤️ برای جامعه ایرانی
</p>
