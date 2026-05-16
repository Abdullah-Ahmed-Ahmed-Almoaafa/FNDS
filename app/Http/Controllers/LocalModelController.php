<?php

namespace App\Http\Controllers;

use App\Services\Analysis\LocalModelService;
use App\Services\ChatService;
use App\Services\MessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LocalModelController extends Controller
{
    public function __construct(
        private readonly LocalModelService $localModelService,
        private readonly ChatService $chatService,
        private readonly MessageService $messageService,
    ) {}

    /**
     * عرض صفحة المحلل المحلي
     */
    public function index(): Response
    {
        return Inertia::render('LocalModel/Index', [
            'modelAvailable' => $this->localModelService->isAvailable(),
            'fileTexts' => [],
        ]);
    }

    /**
     * رفع ملف CSV واستخراج النصوص مع معلومات إضافية عن الملف
     */
    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:5120',
        ], [
            'csv_file.required' => 'يجب رفع ملف CSV',
            'csv_file.mimes' => 'يجب أن يكون الملف بصيغة CSV أو TXT',
            'csv_file.max' => 'حجم الملف كبير جداً (الحد 5MB)',
        ]);

        $file = $request->file('csv_file');
        $handle = fopen($file->getRealPath(), 'r');

        $headers = fgetcsv($handle);
        if (!$headers) {
            fclose($handle);
            return response()->json(['message' => 'الملف فارغ أو تالف.'], 422);
        }

        $columnCount = count($headers);

        // البحث عن عمود النص
        $textIndex = null;
        foreach ($headers as $index => $header) {
            $lowerHeader = strtolower(trim($header));
            if (in_array($lowerHeader, ['text', 'content', 'news', 'article', 'body', 'title', 'خبر', 'محتوى', 'عنوان'])) {
                $textIndex = $index;
                break;
            }
        }

        if ($textIndex === null) {
            fclose($handle);
            return response()->json([
                'message' => 'لم يتم العثور على عمود نص صالح. الأعمدة المقبولة: text, content, news, article, body, title, خبر, محتوى, عنوان',
            ], 422);
        }

        $texts = [];
        $totalRows = 0;
        $invalidCount = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $totalRows++;
            $text = trim($row[$textIndex] ?? '');
            if (mb_strlen($text) >= 20) {
                $texts[] = $text;
            } else {
                $invalidCount++;
            }
        }
        fclose($handle);

        if (empty($texts)) {
            return response()->json(['message' => 'لا توجد نصوص صالحة في الملف (الحد الأدنى 20 حرف).'], 422);
        }

        if (count($texts) > 100) {
            return response()->json(['message' => 'الحد الأقصى 100 صف في الملف.'], 422);
        }

        return response()->json([
            'texts' => $texts,
            'valid_count' => count($texts),
            'total_rows' => $totalRows,
            'invalid_count' => $invalidCount,
            'column_count' => $columnCount,
            'file_name' => $file->getClientOriginalName(),
        ]);
    }

    /**
     * تحليل نص واحد مع إمكانية مقارنته بملف CSV (مرجع)
     * ✅ تحسين: أي تطابق ≥ 30% يؤدي إلى استخدام النص الكامل المطابق
     */
    public function analyze(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'text' => 'required|string|min:20|max:5000',
            'csv_texts' => 'nullable|array',
            'csv_texts.*' => 'string|min:20|max:5000',
            'force_direct' => 'nullable|boolean',
        ], [
            'text.required' => 'يجب إدخال نص الخبر',
            'text.min' => 'النص قصير جداً (20 حرف على الأقل)',
            'text.max' => 'النص طويل جداً (5000 حرف كحد أقصى)',
        ]);

        $text = $validated['text'];
        $csvTexts = $validated['csv_texts'] ?? [];
        $forceDirect = $validated['force_direct'] ?? false;

        $match = null;

        // فقط إذا لم يُطلب التحليل المباشر وكان هناك CSV
        if (!$forceDirect && !empty($csvTexts)) {
            $bestSimilarity = 0;
            $bestText = '';

            foreach ($csvTexts as $csvText) {
                $similarity = $this->calculateSimilarity($text, $csvText);
                if ($similarity > $bestSimilarity) {
                    $bestSimilarity = $similarity;
                    $bestText = $csvText;
                }
            }

            if ($bestSimilarity >= 0.3) {
                $match = [
                    'text' => mb_strlen($bestText) > 200 ? mb_substr($bestText, 0, 200) . '...' : $bestText,
                    'similarity' => round($bestSimilarity * 100, 1),
                    'verdict' => $bestSimilarity > 0.6 ? 'تطابق عالي' : 'تطابق متوسط',
                ];
                $text = $bestText;
                $match['used_full_text'] = true;
            }
        }

        $result = $this->localModelService->analyze($text);

        if (!$result) {
            return response()->json(['message' => 'تعذر الاتصال بخدمة النموذج المحلي.'], 503);
        }

        return response()->json([
            'result' => $result,
            'match' => $match,
        ]);
    }

    /**
     * إنشاء محادثة وتحليل عبر الإنترنت للنص
     */
    public function analyzeOnline(Request $request): JsonResponse
{
    $validated = $request->validate([
        'text' => 'required|string|min:20|max:10000', // زدنا الحد مؤقتاً
    ], [
        'text.required' => 'يجب إدخال نص الخبر',
        'text.min' => 'النص قصير جداً (20 حرف على الأقل)',
        'text.max' => 'النص طويل جداً (10000 حرف كحد أقصى)',
    ]);

    $text = $validated['text'];

    // ✅ إذا كان النص أطول من 5000، نقصه ليتوافق مع MessageService
    if (mb_strlen($text) > 5000) {
        $text = mb_substr($text, 0, 5000);
    }

    try {
        // إنشاء محادثة جديدة
        $chat = $this->chatService->createChat(
            userId: auth()->id(),
            title: 'تحليل محلي: ' . mb_substr($text, 0, 50) . (mb_strlen($text) > 50 ? '...' : '')
        );

        // إرسال رسالة تؤدي إلى تشغيل التحليل
        $message = $this->messageService->sendMessage(
            chatId: $chat->id,
            content: $text,
            userId: auth()->id()
        );

        return response()->json([
            'chat_id' => $chat->id,
            'message_id' => $message->id,
            'chat_url' => route('chats.show', $chat->id),
        ]);
    } catch (\Throwable $e) {
        Log::error('analyzeOnline failed: ' . $e->getMessage());
        return response()->json([
            'message' => 'فشل إنشاء التحليل عبر الإنترنت.',
        ], 500);
    }
}

    /**
     * حساب نسبة التشابه (Cosine Similarity مبسطة)
     */
    private function calculateSimilarity(string $text1, string $text2): float
    {
        $text1 = $this->preprocessText($text1);
        $text2 = $this->preprocessText($text2);

        $words1 = array_unique(explode(' ', $text1));
        $words2 = array_unique(explode(' ', $text2));

        $allWords = array_unique(array_merge($words1, $words2));
        $vector1 = [];
        $vector2 = [];

        foreach ($allWords as $word) {
            $vector1[] = in_array($word, $words1) ? 1 : 0;
            $vector2[] = in_array($word, $words2) ? 1 : 0;
        }

        $dot = 0; $mag1 = 0; $mag2 = 0;
        foreach ($vector1 as $i => $v) {
            $dot += $v * $vector2[$i];
            $mag1 += $v * $v;
            $mag2 += $vector2[$i] * $vector2[$i];
        }

        $mag1 = sqrt($mag1); $mag2 = sqrt($mag2);
        return ($mag1 * $mag2 == 0) ? 0 : $dot / ($mag1 * $mag2);
    }

    private function preprocessText(string $text): string
    {
        $text = preg_replace('/[^\p{Arabic}a-zA-Z0-9\s]/u', ' ', $text);
        $text = preg_replace('/\s+/', ' ', $text);
        return mb_strtolower(trim($text));
    }
}