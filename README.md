# 💊 سیستم مدیریت داروخانه دهماد

## 🚀 نصب و اجرای سریع

### پیش‌نیازها:
- XAMPP (با PHP 8+ و MySQL)

### مراحل:

1. **دانلود پروژه:**
   - کل پوشه رو از گیت‌هاب دانلود کن
   - یا: `git clone https://github.com/USERNAME/pharmacy-system.git`

2. **کپی در XAMPP:**
   - کل محتویات رو در `C:\xampp\htdocs\pharmacy-system` کپی کن

3. **تنظیم دیتابیس:**
   - Apache و MySQL رو در XAMPP استارت بزن
   - به phpMyAdmin برو (http://localhost/phpmyadmin)
   - یک دیتابیس به نام `pharmacy_db` بساز
   - فایل `database.sql` رو import کن

4. **بررسی تنظیمات:**
   - فایل `api/config/database.php` رو چک کن
   - مقادیر پیش‌فرض برای XAMPP تنظیم شده

5. **اجرا:**
   - مرورگر رو باز کن
   - به آدرس `http://localhost/pharmacy-system` برو

## 🔐 اطلاعات ورود:
- **ادمین:** username: `admin` / password: `admin123`
- **تکنسین:** username: `tech1` / password: `tech123`

## 📝 توضیحات:
- این نسخه، نسخه production (بیلد شده) است
- برای مشاهده سورس کد کامل، با توسعه‌دهنده تماس بگیرید
