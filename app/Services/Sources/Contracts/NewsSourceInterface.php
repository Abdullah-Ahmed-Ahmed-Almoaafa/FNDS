<?php

namespace App\Services\Sources\Contracts;

use App\DTOs\NewsArticleDTO;

/**
 * واجهة مصادر الأخبار (Strategy Pattern)
 * 
 * كل مصدر أخبار (GNews, NewsAPI, BBC RSS...) يجب أن يُنفذ هذه الواجهة
 * 
 * الفوائد:
 * 1. إضافة مصدر جديد = إنشاء Class جديد فقط (بدون تعديل كود قديم) - Open/Closed Principle
 * 2. اختبار أسهل (نستخدم Mock)
 * 3. مرونة في التبديل بين المصادر
 */
interface NewsSourceInterface
{
    /**
     * البحث عن أخبار匹配 للنص
     * 
     * @param string $query كلمات البحث (بعد التطبيع)
     * @param string $language لغة البحث ('ar' أو 'en')
     * @param int $limit أقصى عدد نتائج مطلوب
     * @return array<NewsArticleDTO> قائمة المقالات
     */
    public function search(string $query, string $language, int $limit = 5): array;

    /**
     * اسم المصدر (للعرض وLogging)
     * مثال: "GNews", "NewsAPI", "BBC Arabic RSS"
     */
    public function getName(): string;

    /**
     * المفتاح الداخلي للمصدر (لحفظه في قاعدة البيانات)
     * مثال: "gnews", "newsapi", "bbc_arabic_rss"
     */
    public function getApiKey(): string;

    /**
     * هل المصدر متاح؟ (يملك API Key صالح؟)
     */
    public function isAvailable(): bool;

    /**
     * ترتيب أولوية المصدر (كلما كان الرقم أصغر، كان أولوية أعلى)
     * يُستخدم لترتيب طلبات Parallel API
     */
    public function getPriority(): int;
}