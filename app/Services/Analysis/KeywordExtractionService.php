<?php

namespace App\Services\Analysis;

use Illuminate\Support\Facades\Log;
use App\Services\Sources\TheNewsApiSource;

class KeywordExtractionService
{
    private const ARABIC_STOP_WORDS = [
        'في', 'من', 'على', 'إلى', 'عن', 'مع', 'هذا', 'هذه',
        'ذلك', 'تلك', 'التي', 'الذي', 'اللذان', 'اللتان',
        'الذين', 'اللاتي', 'اللواتي', 'كان', 'كانت', 'يكون',
        'تكون', 'ليس', 'ليست', 'قد', 'لقد', 'ما', 'لا', 'لم',
        'لن', 'إن', 'أن', 'لن', 'حتى', 'إذا', 'إذ', 'لو',
        'لولا', 'كل', 'بعض', 'غير', 'بين', 'عند', 'فوق',
        'تحت', 'أمام', 'خلف', 'بعد', 'قبل', 'منذ', 'خلال',
        'حول', 'دون', 'ضد', 'حول', 'أو', 'و', 'ثم', 'بل',
        'لكن', 'حيث', 'كيف', 'أين', 'متى', 'لماذا', 'هل',
        'أم', 'سوف', 'سوى', 'نحو', 'عبر', 'خلا', 'عدا',
        'حاشا', 'كي', 'لأن', 'إذن', 'أي', 'الان', 'اليوم',
        'غدا', 'امس', 'هنا', 'هناك', 'اول', 'اخر', 'ايضا',
        'كذلك', 'مثل', 'نفس', 'حسب', 'وفق', 'تم', 'يتم',
        'اجري', 'اجرت', 'اشار', 'اشارت', 'اضاف', 'اضافت',
        'اكد', 'اكدت', 'اعرب', 'اعربت', 'بينما', 'خاصة',
        'بالاضافة', 'مؤخرا', 'حاليا', 'سابقا', 'جدا', 'اكثر',
        'اقل', 'فقط', 'بشكل', 'عبر', 'ضمن', 'خلال', 'اذا',
    ];

    private const ENGLISH_STOP_WORDS = [
        'the', 'a', 'an', 'and', 'or', 'but', 'in', 'on', 'at',
        'to', 'for', 'of', 'with', 'by', 'from', 'as', 'is', 'was',
        'are', 'were', 'been', 'be', 'have', 'has', 'had', 'do',
        'does', 'did', 'will', 'would', 'could', 'should', 'may',
        'might', 'shall', 'can', 'need', 'dare', 'ought', 'used',
        'it', 'its', 'this', 'that', 'these', 'those', 'i', 'me',
        'my', 'we', 'our', 'you', 'your', 'he', 'him', 'his',
        'she', 'her', 'they', 'them', 'their', 'what', 'which',
        'who', 'whom', 'when', 'where', 'why', 'how', 'all',
        'each', 'every', 'both', 'few', 'more', 'most', 'other',
        'some', 'such', 'no', 'nor', 'not', 'only', 'own',
        'same', 'so', 'than', 'too', 'very', 'said', 'says',
        'also', 'just', 'about', 'up', 'out', 'if', 'then',
        'into', 'over', 'after', 'before', 'between', 'under',
        'again', 'further', 'once', 'here', 'there', 'new',
        'now', 'one', 'two', 'first', 'last', 'long', 'great',
        'little', 'old', 'big', 'high', 'small', 'large',
    ];

    private const ARABIC_PREFIXES = [
        'وال', 'فال', 'بال', 'كال', 'لل', 'ال', 'ول', 'فل', 'بل',
    ];

    private const ARABIC_SUFFIXES = [
        'هم', 'هن', 'نا', 'كم', 'كن', 'ها', 'هما', 'كما',
        'ون', 'ين', 'ات', 'ان', 'تين', 'ين',
    ];

    private const TECHNICAL_JUNK_WORDS = [
        'content', 'title', 'description', 'message', 'text', 'data',
        'json', 'string', 'array', 'object', 'null', 'true', 'false',
        'undefined', 'error', 'response', 'request', 'query'
    ];

    /**
     * Constructor with dependency injection.
     * We inject SearchQueryBuilderService to delegate query building responsibilities.
     */
    public function __construct(
        private readonly SearchQueryBuilderService $searchQueryBuilder
    ) {}

    /**
     * استخراج الكلمات المفتاحية من النص.
     */
    public function extract(string $text, string $language, int $maxKeywords = 8): array
    {
        $jsonCheck = json_decode($text, true);
        if (is_array($jsonCheck) && isset($jsonCheck['content'])) {
            $text = $jsonCheck['content'];
        }
        
        $stopWords = $this->getStopWords($language);
        $words = $this->tokenize($text);

        $filteredWords = [];
        foreach ($words as $word) {
            $stemmed = $this->stem($word, $language);
            if (mb_strlen($stemmed) < 3) continue;
            if (in_array($stemmed, $stopWords)) continue;
            if (is_numeric($stemmed)) continue;
            if (in_array(mb_strtolower($stemmed), self::TECHNICAL_JUNK_WORDS)) continue;
            $filteredWords[] = $stemmed;
        }

        $wordCounts = array_count_values($filteredWords);
        arsort($wordCounts);

        $topWords = array_slice($wordCounts, 0, $maxKeywords, true);

        $keywords = [];
        foreach ($topWords as $word => $count) {
            $keywords[] = [
                'word' => $word,
                'type' => $this->guessWordType($word),
                'count' => $count,
            ];
        }

        return $keywords;
    }

    /**
     * محاولات البحث المتعددة للعربية (تستخدم SearchQueryBuilderService لاستخراج الكلمات).
     */
    public function tryArabicSearchQueries(string $normalizedText, TheNewsApiSource $source): ?array
    {
        // تم استبدال الاستدعاء الداخلي؛ نستخدم الخدمة الجديدة لجلب الكلمات العربية المهمة
        $words = $this->searchQueryBuilder->getArabicKeywords($normalizedText, 5);
        
        if (empty($words)) {
            return null;
        }
        
        foreach ($words as $word) {
            $articles = $source->search($word, 'ar', 5);
            if (!empty($articles)) {
                Log::info("نجح البحث العربي بكلمة: {$word}");
                return $articles;
            }
        }
        
        if (count($words) >= 2) {
            $twoWords = $words[0] . ' ' . $words[1];
            $articles = $source->search($twoWords, 'ar', 5);
            if (!empty($articles)) {
                Log::info("نجح البحث العربي بكلمتين: {$twoWords}");
                return $articles;
            }
        }
        
        if (count($words) >= 3) {
            $threeWords = $words[0] . ' ' . $words[1] . ' ' . $words[2];
            $articles = $source->search($threeWords, 'ar', 5);
            if (!empty($articles)) {
                Log::info("نجح البحث العربي بثلاث كلمات: {$threeWords}");
                return $articles;
            }
        }
        
        return null;
    }

    // ---------- الدوال المساعدة ----------

    private function tokenize(string $text): array
    {
        $text = preg_replace('/[^\p{Arabic}a-zA-Z0-9\s]/u', ' ', $text);
        $words = preg_split('/\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);
        return array_map('trim', $words);
    }

    private function stem(string $word, string $language): string
    {
        if ($language === 'ar' || $language === 'mixed') {
            return $this->stemArabic($word);
        }
        return strtolower($word);
    }

    private function stemArabic(string $word): string
    {
        $originalWord = $word;
        foreach (self::ARABIC_PREFIXES as $prefix) {
            if (str_starts_with($word, $prefix) && mb_strlen($word) > mb_strlen($prefix) + 2) {
                $word = mb_substr($word, mb_strlen($prefix));
                break;
            }
        }
        foreach (self::ARABIC_SUFFIXES as $suffix) {
            if (str_ends_with($word, $suffix) && mb_strlen($word) > mb_strlen($suffix) + 2) {
                $word = mb_substr($word, 0, -mb_strlen($suffix));
                break;
            }
        }
        if (mb_strlen($word) < 3) {
            return $originalWord;
        }
        return $word;
    }

    private function getStopWords(string $language): array
    {
        return match($language) {
            'ar' => self::ARABIC_STOP_WORDS,
            'en' => self::ENGLISH_STOP_WORDS,
            'mixed' => array_merge(self::ARABIC_STOP_WORDS, self::ENGLISH_STOP_WORDS),
            default => array_merge(self::ARABIC_STOP_WORDS, self::ENGLISH_STOP_WORDS),
        };
    }

    private function guessWordType(string $word): string
    {
        if (is_numeric($word)) return 'number';

        $locations = ['الرياض', 'جده', 'مكه', 'المدينه', 'السعوديه', 'مصر', 'دبي', 'ابوظبي', 'القاهره', 'الامارات'];
        if (in_array($word, $locations)) return 'location';

        return 'keyword';
    }
}