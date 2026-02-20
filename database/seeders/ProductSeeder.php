<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $rows = $this->productsData();
        $categoryBySlug = Category::whereNull('parent_id')->pluck('id', 'slug')->all();
        $brandByName = Brand::pluck('id', 'name')->all();

        foreach ($rows as $i => $row) {
            $categoryId = $categoryBySlug[$row['category']] ?? null;
            $brandId = $brandByName[$row['brand']] ?? null;
            if (!$categoryId || !$brandId) {
                continue;
            }
            $attrs = [
                    'category_id' => $categoryId,
                    'brand_id' => $brandId,
                    'id' => $row['id'],
                    'name_ar' => $row['name_ar'],
                    'name_en' => $row['name_en'] ?? null,
                    'description' => $row['description'],
                    'price' => $row['price'],
                    'old_price' => $row['old_price'] ?? null,
                    'image' => $row['image'] ?? null,
                    'badge' => $row['badge'] ?? null,
                    'rating' => $row['rating'] ?? 0,
                    'reviews' => $row['reviews'] ?? 0,
                    'in_stock' => $row['in_stock'] ?? true,
                    'features' => $row['features'] ?? null,
                    'machine_type' => $row['machine_type'] ?? null,
                    'machine_sub_type' => $row['machine_sub_type'] ?? null,
                    'sort_order' => $i + 1,
                ];
            Product::updateOrCreate(
                ['id' => $row['id']],
                $attrs
            );
        }
    }

    private function productsData(): array
    {
        return [
            ['id' => 1, 'name_ar' => 'طابعة HP LaserJet Pro M404dn', 'name_en' => 'HP LaserJet Pro M404dn', 'description' => 'طابعة ليزر أحادية اللون عالية السرعة مثالية للمكاتب. طباعة مزدوجة تلقائية وشبكة مدمجة.', 'price' => 850, 'old_price' => 1050, 'image' => 'https://images.unsplash.com/photo-1612815154858-60aa4c59eaa6?w=500&h=500&fit=crop', 'category' => 'printers', 'brand' => 'HP', 'badge' => 'الأكثر مبيعاً', 'rating' => 4.8, 'reviews' => 124, 'in_stock' => true, 'features' => ['سرعة طباعة 40 صفحة/دقيقة', 'طباعة مزدوجة تلقائية', 'اتصال شبكي Ethernet', 'دقة 1200×1200 نقطة']],
            ['id' => 2, 'name_ar' => 'طابعة Canon imageCLASS MF269dw', 'name_en' => 'Canon imageCLASS MF269dw', 'description' => 'طابعة ليزر متعددة الوظائف - طباعة، نسخ، مسح ضوئي، فاكس. مثالية للأعمال الصغيرة.', 'price' => 1200, 'old_price' => 1450, 'image' => 'https://images.unsplash.com/photo-1585298723682-7115561c51b7?w=500&h=500&fit=crop', 'category' => 'printers', 'brand' => 'Canon', 'badge' => 'عرض خاص', 'rating' => 4.6, 'reviews' => 89, 'in_stock' => true, 'features' => ['طباعة، نسخ، مسح ضوئي، فاكس', 'واي فاي مدمج', 'شاشة لمس 3.5 بوصة', 'طباعة من الجوال']],
            ['id' => 3, 'name_ar' => 'طابعة Brother HL-L2350DW', 'name_en' => 'Brother HL-L2350DW', 'description' => 'طابعة ليزر أحادية اللون مدمجة وموفرة في استهلاك التونر. مثالية للاستخدام المنزلي والمكتبي.', 'price' => 520, 'image' => 'https://images.unsplash.com/photo-1563396983906-b3795482a59a?w=500&h=500&fit=crop', 'category' => 'printers', 'brand' => 'Brother', 'rating' => 4.5, 'reviews' => 67, 'in_stock' => true, 'features' => ['سرعة طباعة 32 صفحة/دقيقة', 'واي فاي مدمج', 'طباعة مزدوجة تلقائية', 'وفير في التونر']],
            ['id' => 4, 'name_ar' => 'طابعة Xerox VersaLink C400', 'name_en' => 'Xerox VersaLink C400', 'description' => 'طابعة ليزر ملونة للمكاتب بجودة ألوان استثنائية وأمان متقدم.', 'price' => 2100, 'old_price' => 2500, 'image' => 'https://images.unsplash.com/photo-1588681664899-f142ff2dc9b1?w=500&h=500&fit=crop', 'category' => 'printers', 'brand' => 'Xerox', 'badge' => 'جديد', 'rating' => 4.7, 'reviews' => 45, 'in_stock' => true, 'features' => ['طباعة ملونة عالية الجودة', 'أمان متقدم', 'شاشة لمس 5 بوصة', 'دعم الطباعة السحابية']],
            ['id' => 5, 'name_ar' => 'طابعة Epson EcoTank L3250', 'name_en' => 'Epson EcoTank L3250', 'description' => 'طابعة حبر متعددة الوظائف بنظام خزان حبر موفر. طباعة آلاف الصفحات بتكلفة منخفضة.', 'price' => 680, 'old_price' => 780, 'image' => 'https://images.unsplash.com/photo-1612815154858-60aa4c59eaa6?w=500&h=500&fit=crop', 'category' => 'printers', 'brand' => 'Epson', 'badge' => 'موفر', 'rating' => 4.9, 'reviews' => 201, 'in_stock' => true, 'features' => ['نظام خزان حبر EcoTank', 'واي فاي مباشر', 'طباعة، نسخ، مسح ضوئي', 'تكلفة طباعة منخفضة جداً']],
            ['id' => 6, 'name_ar' => 'طابعة HP OfficeJet Pro 9015e', 'name_en' => 'HP OfficeJet Pro 9015e', 'description' => 'طابعة حبر متعددة الوظائف احترافية مع HP+ للطباعة الذكية من أي مكان.', 'price' => 950, 'image' => 'https://images.unsplash.com/photo-1585298723682-7115561c51b7?w=500&h=500&fit=crop', 'category' => 'printers', 'brand' => 'HP', 'rating' => 4.4, 'reviews' => 78, 'in_stock' => true, 'features' => ['طباعة مزدوجة تلقائية', 'ماسح ضوئي مسطح + ADF', 'HP Smart App', 'طباعة من أي مكان']],
            ['id' => 7, 'name_ar' => 'طابعة Epson SureColor SC-T5400', 'name_en' => 'Epson SureColor SC-T5400', 'description' => 'طابعة عريضة 36 بوصة للمخططات الهندسية والبوسترات بجودة فائقة.', 'price' => 8500, 'old_price' => 9800, 'image' => 'https://images.unsplash.com/photo-1563396983906-b3795482a59a?w=500&h=500&fit=crop', 'category' => 'large-format', 'brand' => 'Epson', 'badge' => 'احترافي', 'rating' => 4.8, 'reviews' => 32, 'in_stock' => true, 'features' => ['عرض طباعة 36 بوصة', '4 ألوان UltraChrome XD2', 'شاشة لمس 4.3 بوصة', 'اتصال واي فاي وإيثرنت']],
            ['id' => 8, 'name_ar' => 'طابعة HP DesignJet T630', 'name_en' => 'HP DesignJet T630', 'description' => 'طابعة عريضة 24 بوصة مدمجة للمهندسين والمعماريين.', 'price' => 5200, 'image' => 'https://images.unsplash.com/photo-1588681664899-f142ff2dc9b1?w=500&h=500&fit=crop', 'category' => 'large-format', 'brand' => 'HP', 'rating' => 4.5, 'reviews' => 19, 'in_stock' => true, 'features' => ['عرض طباعة 24 بوصة', 'تصميم مدمج وعصري', 'واي فاي وبلوتوث', 'طباعة من الجوال']],
            ['id' => 9, 'name_ar' => 'حبر HP 305A أسود أصلي', 'name_en' => 'HP 305A Black Original Toner', 'description' => 'خرطوشة تونر أسود أصلية من HP لطابعات LaserJet Pro. جودة طباعة ممتازة وعمر طويل.', 'price' => 180, 'image' => 'https://images.unsplash.com/photo-1612815154858-60aa4c59eaa6?w=500&h=500&fit=crop', 'category' => 'ink-toner', 'brand' => 'HP', 'rating' => 4.7, 'reviews' => 256, 'in_stock' => true],
            ['id' => 10, 'name_ar' => 'حبر Canon 045H طقم ألوان', 'name_en' => 'Canon 045H Color Toner Set', 'description' => 'طقم تونر ألوان عالي السعة من Canon. يشمل أسود، سماوي، أرجواني، أصفر.', 'price' => 650, 'old_price' => 780, 'image' => 'https://images.unsplash.com/photo-1585298723682-7115561c51b7?w=500&h=500&fit=crop', 'category' => 'ink-toner', 'brand' => 'Canon', 'badge' => 'طقم كامل', 'rating' => 4.6, 'reviews' => 98, 'in_stock' => true],
            ['id' => 11, 'name_ar' => 'حبر Epson 103 أصلي - طقم 4 ألوان', 'name_en' => 'Epson 103 Original Ink Set', 'description' => 'طقم حبر أصلي من Epson لطابعات EcoTank. 4 زجاجات بألوان مختلفة.', 'price' => 120, 'image' => 'https://images.unsplash.com/photo-1563396983906-b3795482a59a?w=500&h=500&fit=crop', 'category' => 'ink-toner', 'brand' => 'Epson', 'rating' => 4.8, 'reviews' => 312, 'in_stock' => true],
            ['id' => 12, 'name_ar' => 'تونر Brother TN-2420 أسود', 'name_en' => 'Brother TN-2420 Black Toner', 'description' => 'خرطوشة تونر أسود عالية السعة من Brother. تطبع حتى 3000 صفحة.', 'price' => 160, 'image' => 'https://images.unsplash.com/photo-1588681664899-f142ff2dc9b1?w=500&h=500&fit=crop', 'category' => 'ink-toner', 'brand' => 'Brother', 'rating' => 4.5, 'reviews' => 145, 'in_stock' => true],
            ['id' => 13, 'name_ar' => 'ورق طباعة A4 - 80 جرام (5 رزم)', 'name_en' => 'A4 Paper 80gsm - 5 Reams', 'description' => 'ورق طباعة أبيض عالي الجودة مقاس A4، وزن 80 جرام. 500 ورقة × 5 رزم.', 'price' => 95, 'image' => 'https://images.unsplash.com/photo-1612815154858-60aa4c59eaa6?w=500&h=500&fit=crop', 'category' => 'paper', 'brand' => 'HP', 'rating' => 4.3, 'reviews' => 89, 'in_stock' => true],
            ['id' => 14, 'name_ar' => 'ورق صور لامع A4 - 100 ورقة', 'name_en' => 'Glossy Photo Paper A4 - 100 Sheets', 'description' => 'ورق صور فوتوغرافية لامع عالي الجودة لطباعة الصور بألوان حية.', 'price' => 65, 'image' => 'https://images.unsplash.com/photo-1585298723682-7115561c51b7?w=500&h=500&fit=crop', 'category' => 'paper', 'brand' => 'Canon', 'badge' => 'شائع', 'rating' => 4.6, 'reviews' => 56, 'in_stock' => true],
            ['id' => 15, 'name_ar' => 'ورق طباعة A3 - 80 جرام (رزمة)', 'name_en' => 'A3 Paper 80gsm - 1 Ream', 'description' => 'ورق طباعة أبيض مقاس A3 للمخططات والرسومات الكبيرة. 500 ورقة.', 'price' => 55, 'image' => 'https://images.unsplash.com/photo-1563396983906-b3795482a59a?w=500&h=500&fit=crop', 'category' => 'paper', 'brand' => 'Xerox', 'rating' => 4.4, 'reviews' => 34, 'in_stock' => true],
            ['id' => 16, 'name_ar' => 'درام وحدة التصوير HP CF219A', 'name_en' => 'HP CF219A Imaging Drum', 'description' => 'وحدة درام أصلية من HP لطابعات LaserJet Pro M102/M130. عمر افتراضي 12,000 صفحة.', 'price' => 220, 'image' => 'https://images.unsplash.com/photo-1588681664899-f142ff2dc9b1?w=500&h=500&fit=crop', 'category' => 'spare-parts', 'brand' => 'HP', 'rating' => 4.5, 'reviews' => 42, 'in_stock' => true],
            ['id' => 17, 'name_ar' => 'وحدة الصهر (Fuser) لطابعات HP', 'name_en' => 'HP Fuser Assembly Unit', 'description' => 'وحدة صهر أصلية لطابعات HP LaserJet Pro 400 Series. ضمان سنة كاملة.', 'price' => 350, 'image' => 'https://images.unsplash.com/photo-1612815154858-60aa4c59eaa6?w=500&h=500&fit=crop', 'category' => 'spare-parts', 'brand' => 'HP', 'rating' => 4.3, 'reviews' => 28, 'in_stock' => true],
            ['id' => 18, 'name_ar' => 'رأس طباعة Epson L-Series أصلي', 'name_en' => 'Epson L-Series Printhead', 'description' => 'رأس طباعة أصلي من Epson لطابعات سلسلة EcoTank L. تركيب سهل وأداء ممتاز.', 'price' => 280, 'old_price' => 350, 'image' => 'https://images.unsplash.com/photo-1585298723682-7115561c51b7?w=500&h=500&fit=crop', 'category' => 'spare-parts', 'brand' => 'Epson', 'badge' => 'أصلي', 'rating' => 4.7, 'reviews' => 65, 'in_stock' => true],
            ['id' => 19, 'name_ar' => 'كابل USB للطابعة - 3 متر', 'name_en' => 'USB Printer Cable - 3m', 'description' => 'كابل USB 2.0 نوع A-B عالي الجودة لتوصيل الطابعات. طول 3 أمتار.', 'price' => 15, 'image' => 'https://images.unsplash.com/photo-1563396983906-b3795482a59a?w=500&h=500&fit=crop', 'category' => 'accessories', 'brand' => 'HP', 'rating' => 4.2, 'reviews' => 180, 'in_stock' => true],
            ['id' => 20, 'name_ar' => 'طاولة طابعة متنقلة بعجلات', 'name_en' => 'Mobile Printer Stand with Wheels', 'description' => 'طاولة معدنية متينة للطابعات مع عجلات ورفوف تخزين. تحمل حتى 50 كجم.', 'price' => 185, 'old_price' => 230, 'image' => 'https://images.unsplash.com/photo-1588681664899-f142ff2dc9b1?w=500&h=500&fit=crop', 'category' => 'accessories', 'brand' => 'HP', 'badge' => 'عملي', 'rating' => 4.4, 'reviews' => 73, 'in_stock' => true],
            ['id' => 21, 'name_ar' => 'طقم تنظيف الطابعات الشامل', 'name_en' => 'Complete Printer Cleaning Kit', 'description' => 'طقم تنظيف احترافي يشمل سائل تنظيف، مناديل، فرش، وهواء مضغوط.', 'price' => 45, 'image' => 'https://images.unsplash.com/photo-1612815154858-60aa4c59eaa6?w=500&h=500&fit=crop', 'category' => 'accessories', 'brand' => 'Canon', 'rating' => 4.3, 'reviews' => 92, 'in_stock' => true],
            ['id' => 22, 'name_ar' => 'وحدة طباعة مزدوجة إضافية', 'name_en' => 'Duplex Printing Unit Add-on', 'description' => 'وحدة طباعة مزدوجة تلقائية إضافية متوافقة مع عدة موديلات من طابعات HP.', 'price' => 320, 'image' => 'https://images.unsplash.com/photo-1585298723682-7115561c51b7?w=500&h=500&fit=crop', 'category' => 'accessories', 'brand' => 'HP', 'rating' => 4.1, 'reviews' => 35, 'in_stock' => false],
            ['id' => 23, 'name_ar' => 'طابعة UV 60x33 موديل 1', 'name_en' => 'UV Printer 60x33 Model 1', 'description' => 'طابعة UV لطباعة البانر والخشب والزجاج والمعدن. مقاس 60×33 سم، مناسبة للمشاريع الصغيرة والمتوسطة.', 'price' => 4200, 'image' => 'https://images.unsplash.com/photo-1612815154858-60aa4c59eaa6?w=500&h=500&fit=crop', 'category' => 'printers', 'brand' => 'Epson', 'rating' => 4.6, 'reviews' => 28, 'in_stock' => true, 'machine_type' => 'uv-printing', 'machine_sub_type' => 'uv-60x33-1', 'features' => ['مقاس 60×33 سم', 'طباعة مباشرة على مواد متعددة', 'حبر UV مقاوم للماء']],
            ['id' => 24, 'name_ar' => 'طابعة UV 60x90', 'name_en' => 'UV Printer 60x90', 'description' => 'طابعة UV بمقاس 60×90 سم لطباعة اللوحات الإعلانية والبانر الكبير. سرعة وجودة عالية.', 'price' => 8500, 'old_price' => 9200, 'image' => 'https://images.unsplash.com/photo-1585298723682-7115561c51b7?w=500&h=500&fit=crop', 'category' => 'printers', 'brand' => 'Canon', 'badge' => 'الأكثر مبيعاً', 'rating' => 4.8, 'reviews' => 41, 'in_stock' => true, 'machine_type' => 'uv-printing', 'machine_sub_type' => 'uv-60x90', 'features' => ['مقاس 60×90 سم', 'مناسبة للإعلانات الكبيرة', 'دقة عالية']],
            ['id' => 25, 'name_ar' => 'طابعة UV 60x33 موديل 2', 'name_en' => 'UV Printer 60x33 Model 2', 'description' => 'طابعة UV 60×33 سم - موديل محدث بسرعة أعلى ودقة محسّنة. مثالية للاستديوهات والمطابع الصغيرة.', 'price' => 4800, 'image' => 'https://images.unsplash.com/photo-1563396983906-b3795482a59a?w=500&h=500&fit=crop', 'category' => 'printers', 'brand' => 'Epson', 'rating' => 4.7, 'reviews' => 19, 'in_stock' => true, 'machine_type' => 'uv-printing', 'machine_sub_type' => 'uv-60x33-2', 'features' => ['مقاس 60×33 سم', 'سرعة محسّنة', 'واجهة لمس']],
            ['id' => 26, 'name_ar' => 'آلة طباعة فلكس 180', 'name_en' => 'Flexo Printing Machine 180', 'description' => 'آلة طباعة فلكس مقاس 180 سم لطباعة الأكياس والفلين والورق. مناسبة للمطابع المتوسطة.', 'price' => 12500, 'image' => 'https://images.unsplash.com/photo-1612815154858-60aa4c59eaa6?w=500&h=500&fit=crop', 'category' => 'printers', 'brand' => 'Epson', 'rating' => 4.5, 'reviews' => 12, 'in_stock' => true, 'machine_type' => 'flexo-printing', 'machine_sub_type' => 'flexo-180', 'features' => ['مقاس 180 سم', 'طباعة فلكس', 'سرعات متعددة']],
            ['id' => 27, 'name_ar' => 'آلة طباعة فلكس 320', 'name_en' => 'Flexo Printing Machine 320', 'description' => 'آلة طباعة فلكس مقاس 320 سم للإنتاج الكبير. طباعة عالية السرعة على الأكياس واللفائف.', 'price' => 28500, 'old_price' => 31000, 'image' => 'https://images.unsplash.com/photo-1585298723682-7115561c51b7?w=500&h=500&fit=crop', 'category' => 'printers', 'brand' => 'Canon', 'badge' => 'عرض خاص', 'rating' => 4.7, 'reviews' => 8, 'in_stock' => true, 'machine_type' => 'flexo-printing', 'machine_sub_type' => 'flexo-320', 'features' => ['مقاس 320 سم', 'إنتاج كبير', 'تحكم رقمي']],
            ['id' => 28, 'name_ar' => 'طابعة UV DTF 5060', 'name_en' => 'UV DTF Printer 5060', 'description' => 'طابعة UV DTF تجمع بين تقنيتي الطباعة المباشرة على الفيلم بالأشعة فوق البنفسجية. سطح طباعة 60×50 سم.', 'price' => 6500, 'image' => 'https://images.unsplash.com/photo-1612815154858-60aa4c59eaa6?w=500&h=500&fit=crop', 'category' => 'printers', 'brand' => 'Epson', 'badge' => 'جديد', 'rating' => 4.8, 'reviews' => 15, 'in_stock' => true, 'machine_type' => 'uv-dtf-printing', 'machine_sub_type' => 'uv-dtf-5060', 'features' => ['رأس الطباعة XP600 عدد 2', 'تعمل على 220 فولت', 'نظام تغذية حبر وتنظيف تلقائي', 'جودة طباعة عالية']],
        ];
    }
}
