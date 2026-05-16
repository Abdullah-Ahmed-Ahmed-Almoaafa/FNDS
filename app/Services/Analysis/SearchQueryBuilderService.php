<?php

namespace App\Services\Analysis;

class SearchQueryBuilderService
{
    /**
     * بناء استعلام بحث مناسب من الكلمات المفتاحية.
     */
    public function buildSearchQuery(array $keywords, int $maxWords = 5, string $language = 'en'): string
    {
        if ($language === 'ar') {
            $words = array_column($keywords, 'word');
            $words = array_filter($words, fn($w) => mb_strlen($w) >= 2);
            usort($words, fn($a, $b) => mb_strlen($b) - mb_strlen($a));
            return implode(' ', array_slice($words, 0, $maxWords));
        }

        $words = array_column($keywords, 'word');
        $words = array_filter($words, fn($w) => mb_strlen($w) >= 2);
        usort($words, fn($a, $b) => mb_strlen($b) - mb_strlen($a));
        $selectedWords = array_values(array_slice($words, 0, $maxWords));

        if (count($selectedWords) >= 2 && mb_strlen($selectedWords[0]) >= 5 && mb_strlen($selectedWords[1]) >= 4) {
            $phrase = '"' . $selectedWords[0] . ' ' . $selectedWords[1] . '"';
            array_splice($selectedWords, 0, 2, $phrase);
        }

        return implode(' ', $selectedWords);
    }

    /**
     * بناء استعلام بحث عربي من النص المُطبَّع.
     * ✅ تحسين: نستخدم الآن حتى 3 كلمات بدلاً من كلمة واحدة.
     */
    public function buildArabicSearchQuery(string $normalizedText, int $maxWords = 3): string
    {
        $words = $this->tokenize($normalizedText);
        $stopWords = $this->getArabicStopWords();
        
        $filtered = [];
        foreach ($words as $word) {
            if (mb_strlen($word) < 3) continue;
            if (in_array($word, $stopWords)) continue;
            if (is_numeric($word)) continue;
            $filtered[] = $word;
        }
        
        $unique = array_values(array_unique($filtered));
        usort($unique, fn($a, $b) => mb_strlen($b) - mb_strlen($a));
        
        $selected = array_slice($unique, 0, $maxWords);
        
        // ✅ تحسين: إذا كان هناك كلمتان أو أكثر، نغلفهم كعبارة دقيقة للبحث
        if (count($selected) >= 2) {
            $phrase = implode(' ', $selected);
            return $phrase;
        }
        
        return implode(' ', $selected);
    }

    /**
     * استخراج الكلمات العربية المهمة من النص.
     */
    public function getArabicKeywords(string $normalizedText, int $max = 5): array
    {
        $words = $this->tokenize($normalizedText);
        $stopWords = $this->getArabicStopWords();
        
        $filtered = [];
        foreach ($words as $word) {
            if (mb_strlen($word) < 3) continue;
            if (in_array($word, $stopWords)) continue;
            if (is_numeric($word)) continue;
            $filtered[] = $word;
        }
        $unique = array_unique($filtered);
        usort($unique, fn($a, $b) => mb_strlen($b) - mb_strlen($a));
        
        return array_values(array_slice($unique, 0, $max));
    }

    private function tokenize(string $text): array
    {
        $text = preg_replace('/[^\p{Arabic}a-zA-Z0-9\s]/u', ' ', $text);
        $words = preg_split('/\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);
        return array_map('trim', $words);
    }

    private function getArabicStopWords(): array
    {
        return [
            'في', 'من', 'على', 'إلى', 'عن', 'مع', 'هذا', 'هذه', 'ذلك', 'تلك',
            'التي', 'الذي', 'اللذان', 'اللتان', 'الذين', 'اللاتي', 'اللواتي',
            'كان', 'كانت', 'يكون', 'تكون', 'ليس', 'ليست', 'قد', 'لقد', 'ما',
            'لا', 'لم', 'لن', 'إن', 'أن', 'حتى', 'إذا', 'إذ', 'لو', 'لولا',
            'كل', 'بعض', 'غير', 'بين', 'عند', 'فوق', 'تحت', 'أمام', 'خلف',
            'بعد', 'قبل', 'منذ', 'خلال', 'حول', 'دون', 'ضد', 'أو', 'و', 'ثم',
            'بل', 'لكن', 'حيث', 'كيف', 'أين', 'متى', 'لماذا', 'هل', 'أم',
            'سوف', 'سوى', 'نحو', 'عبر', 'خلا', 'عدا', 'حاشا', 'كي', 'لأن',
            'إذن', 'أي', 'الان', 'اليوم', 'غدا', 'امس', 'هنا', 'هناك', 'اول',
            'اخر', 'ايضا', 'كذلك', 'مثل', 'نفس', 'حسب', 'وفق', 'تم', 'يتم',
            'اجري', 'اجرت', 'اشار', 'اشارت', 'اضاف', 'اضافت', 'اكد', 'اكدت',
            'اعرب', 'اعربت', 'بينما', 'خاصة', 'بالاضافة', 'مؤخرا', 'حاليا',
            'سابقا', 'جدا', 'اكثر', 'اقل', 'فقط', 'بشكل', 'ضمن', 'خلال', 'اذا',
        ];
    }
}