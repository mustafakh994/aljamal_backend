# استيراد منتجات مؤسسة الجمال للطباعة (algamal-print.com)

## الخطوات

### 1. إعداد القاعدة والتصنيفات والعلامات

```bash
php artisan migrate
php artisan db:seed --class=CategorySeeder
php artisan db:seed --class=BrandSeeder
```

(العلامة «الجمال» مضافة في `BrandSeeder` للاستيراد.)

### 2. جلب البيانات من الموقع (اختياري)

الأمر يقرأ قائمة المنتجات من `storage/app/algamal_products_source.json` ويحاول جلب الصور والنصوص من الموقع ثم يحفظ النتيجة في `storage/app/algamal_products.json`:

```bash
php artisan products:scrape-algamal
```

خيارات:
- `--output=اسم_الملف.json` لتحديد ملف الإخراج.
- إذا كان الموقع لا يُرجع محتوى (مثلاً يعتمد على JavaScript)، يمكن تخطي هذا الأمر واستيراد القائمة الأساسية فقط.

### 3. استيراد المنتجات إلى قاعدة البيانات

```bash
# استيراد من ملف الجلب (إن وُجد) مع تحميل الصور
php artisan products:import-algamal

# أو استيراد من القائمة المصدرية فقط (بدون صور)
php artisan products:import-algamal algamal_products_source.json --skip-images

# تجربة بدون حفظ (عرض ما سيُستورد فقط)
php artisan products:import-algamal --dry-run
```

خيارات:
- `file` — مسار الملف داخل `storage/app` (افتراضي: `algamal_products.json`).
- `--dry-run` — عرض ما سيُستورد دون الإدراج في قاعدة البيانات.
- `--skip-images` — عدم تحميل الصور (يُخزَّن المنتج بدون صور أو بالصور المضافة مسبقاً في JSON).

### 4. ربط التخزين العام (مرة واحدة)

لكي تظهر الصور المحملة في الواجهة:

```bash
php artisan storage:link
```

## تنسيق JSON

كل عنصر في المصفوفة يمكن أن يحتوي على:

- `name_ar` (مطلوب)
- `name_en`, `description`, `price`, `old_price`, `badge`, `rating`, `reviews`, `in_stock`
- `image_urls`: مصفوفة عناوين صور (يتم تحميلها وحفظها في `storage/app/public/products/algamal/`)
- `category_slug`: أحد التصنيفات الجذرية مثل `printers`, `ink-toner`, `paper`, `accessories`, `spare-parts`, `large-format`
- `brand_name`: افتراضي «الجمال»

يمكنك تعديل `storage/app/algamal_products_source.json` لإضافة أو تعديل منتجات ثم إعادة تشغيل الأمرين حسب الحاجة.
