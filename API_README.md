# مؤسسة الجمال - Laravel Backend API

باك اند Laravel لمشروع syrian-ink-glow، جاهز للدمج مع [CopilotKit](https://github.com/CopilotKit/CopilotKit) للشات بوت في الصفحة الرئيسية.

## الجداول (Database)

| الجدول | الوصف |
|--------|-------|
| `contacts` | رسائل اتصل بنا (اسم، بريد، هاتف، موضوع، رسالة) |
| `branches` | فروع المؤسسة (اسم، موقع، هواتف، ساعات العمل) |
| `categories` | تصنيفات المنتجات (أصلية وفرعية، مثل طابعات / آلات UV) |
| `brands` | العلامات التجارية |
| `products` | المنتجات (ربط مع التصنيف والعلامة، سعر، صورة، ميزات، نوع الآلة) |
| `chat_conversations` | محادثات الشات بوت (معرف الجلسة للزائر) |
| `chat_messages` | رسائل المحادثات (user/assistant/system) |
| `push_subscriptions` | اشتراكات أجهزة المتصفح لإشعارات Push |
| `push_notifications` | الإشعارات التي ينشئها الأدمن وحالة إرسالها |

## مسارات الـ API

| Method | المسار | الوصف |
|--------|--------|-------|
| POST | `/api/v1/contacts` | إرسال رسالة تواصل |
| GET | `/api/v1/branches` | قائمة الفروع |
| GET | `/api/v1/categories` | التصنيفات (شجرة: جذور + أطفال) |
| GET | `/api/v1/categories/flat` | التصنيفات بشكل مسطح |
| GET | `/api/v1/brands` | قائمة أسماء العلامات التجارية |
| GET | `/api/v1/products` | قائمة المنتجات (استعلام: category, machineType, machineSubType, brand, search, sort) |
| GET | `/api/v1/products/featured` | المنتجات المميزة (لها شارة) |
| GET | `/api/v1/products/{id}` | تفاصيل منتج |
| POST | `/api/v1/chat/conversations` | إنشاء محادثة جديدة |
| POST | `/api/v1/chat/conversations/{id}/messages` | حفظ رسالة |
| GET | `/api/v1/chat/conversations/{id}/messages` | جلب رسائل المحادثة |
| POST | `/api/v1/push/subscribe` | حفظ اشتراك Push من المتصفح |
| POST | `/api/v1/push/unsubscribe` | تعطيل اشتراك Push |

## التثبيت والتشغيل

```bash
cd backend
cp .env.example .env
php artisan key:generate
# تعديل .env لإعداد قاعدة البيانات
php artisan migrate
php artisan db:seed
php artisan serve
```

سيتم تشغيل الخادم على `http://localhost:8000`

## لوحة الإدارة (Filament)

تم إعداد لوحة إدارة بـ [Filament](https://filamentphp.com) لإدارة التصنيفات والعلامات والمنتجات والفروع ورسائل اتصل بنا.
كما تمت إضافة إدارة **إشعارات Push** و **مشتركي Push** من نفس اللوحة.

1. **تثبيت Filament (إذا لم يكن مثبتاً):**
   ```bash
   composer require filament/filament:"^3.2" -W
   php artisan filament:install --panels
   ```

2. **إنشاء مستخدم أدمن:**
   ```bash
   php artisan make:filament-user
   ```

3. **الدخول للوحة الإدارة:** افتح `http://localhost:8000/admin` وسجّل الدخول.

4. **في الإنتاج:** عدّل `App\Models\User` لتنفيذ واجهة `FilamentUser` وطريقة `canAccessPanel()` للتحكم في من يصل للوحة الإدارة.

## التكامل مع CopilotKit

1. **في الـ Frontend (syrian-ink-glow):**
   ```bash
   npx copilotkit@latest init
   ```

2. **استخدام الـ API كأدوات للشات بوت:**
   - استدعاء `GET /api/v1/branches` لجلب الفروع وإخبار الزائر
   - استدعاء `POST /api/v1/contacts` عند رغبة الزائر بإرسال استفسار

3. **حفظ المحادثات (اختياري):**
   - إنشاء محادثة عبر `POST /api/v1/chat/conversations`
   - حفظ الرسائل عبر `POST /api/v1/chat/conversations/{id}/messages`

## CORS

تم تكوين CORS للسماح لـ `localhost:5173` (Vite). لإضافة دومين الإنتاج، عدّل `config/cors.php`.
