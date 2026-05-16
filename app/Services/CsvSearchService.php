<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class CsvSearchService
{
    public function findClosestMatch(string $filePath, string $searchText, string $searchLang): ?array
    {
        $fullPath = Storage::path($filePath);
        if (!file_exists($fullPath)) {
            Log::error("CSV file not found: {$fullPath}");
            return null;
        }

        $handle = fopen($fullPath, 'r');
        if (!$handle) {
            Log::error("Cannot open CSV file: {$fullPath}");
            return null;
        }

        $firstLine = fgets($handle);
        if (!$firstLine) {
            fclose($handle);
            return null;
        }
        
        $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
        $firstLine = rtrim($firstLine, "\r\n");

        $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';

        $headers = str_getcsv($firstLine, $delimiter);
        $headers = array_map(fn($h) => trim($h), $headers);

        // ====================================================
        // البحث التلقائي عن عمود النص (بدلاً من 'content' فقط)
        // ====================================================
        $possibleColumns = ['text', 'content', 'news', 'article', 'body', 'title', 'خبر', 'محتوى', 'عنوان'];
        $textIndex = null;

        foreach ($headers as $index => $header) {
            $lowerHeader = strtolower(trim($header));
            if (in_array($lowerHeader, $possibleColumns)) {
                $textIndex = $index;
                break;
            }
        }

        // إذا لم نجد أي عمود معروف، نستخدم أول عمود تلقائياً
        if ($textIndex === null && count($headers) > 0) {
            $textIndex = 0;
        }

        // إذا فشلنا تماماً في تحديد عمود
        if ($textIndex === null) {
            fclose($handle);
            return null;
        }

        $normalizedSearch = $this->normalizeText($searchText);
        $searchWords = $this->tokenize($normalizedSearch);

        $bestMatch = null;
        $bestScore = 0;
        $threshold = 0.05;

        while (($line = fgets($handle)) !== false) {
            $line = rtrim($line, "\r\n");
            
            $row = str_getcsv($line, $delimiter);
            
            if (count($row) !== count($headers)) continue;
            
            $data = array_combine($headers, $row);
            // استخدام العمود المكتشف تلقائياً
            $content = $data[$headers[$textIndex]] ?? null;
            if (empty(trim($content))) continue;

            $normalizedContent = $this->normalizeText($content);
            $contentWords = $this->tokenize($normalizedContent);

            $wordSim = $this->wordBasedSimilarity($contentWords, $searchWords);
            
            $textSim = 0;
            if ($searchLang === 'en' && $wordSim < 0.5) {
                similar_text($normalizedSearch, $normalizedContent, $textSim);
                $textSim = $textSim / 100;
            }
            
            $baseSim = max($wordSim, $textSim);

            $langPenalty = 0;
            if ($searchLang !== 'mixed') {
                $rowIsArabic = preg_match('/[\x{0600}-\x{06FF}]/u', $content) > 0;
                $searchIsArabic = $searchLang === 'ar';
                if ($searchIsArabic !== $rowIsArabic) {
                    $langPenalty = -0.30;
                }
            }

            $finalScore = $baseSim + $langPenalty;

            if ($finalScore > $bestScore) {
                $bestScore = $finalScore;
                $bestMatch = $data;
                $bestMatch['_similarity'] = $baseSim;
            }
        }
        fclose($handle);

        if ($bestScore >= $threshold) {
            Log::info("CSV Search: Best match similarity = " . round($bestScore * 100, 1) . "%");
            return $bestMatch;
        }

        Log::info("CSV Search: No match above threshold ({$threshold})");
        return null;
    }

    private function wordBasedSimilarity(array $contentWords, array $searchWords): float
    {
        if (empty($contentWords) || empty($searchWords)) return 0;
        $matched = 0;
        foreach ($searchWords as $sw) {
            foreach ($contentWords as $cw) {
                if ($sw === $cw) { $matched++; continue 2; }
                if (mb_strlen($sw) >= 3 && mb_strlen($cw) >= 3) {
                    if (str_contains($cw, $sw) || str_contains($sw, $cw)) { $matched++; continue 2; }
                }
            }
        }
        return count($searchWords) > 0 ? $matched / count($searchWords) : 0;
    }

    private function normalizeText(string $text): string
    {
        $text = trim($text);
        $text = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $text);
        $text = str_replace('ـ', '', $text);
        $text = str_replace(['أ', 'إ', 'آ'], 'ا', $text);
        $text = str_replace('ى', 'ي', $text);
        $text = str_replace('ة', 'ه', $text);
        $text = mb_strtolower($text);
        $text = preg_replace('/[^\p{Arabic}a-zA-Z0-9\s]/u', ' ', $text);
        $text = preg_replace('/\s+/', ' ', $text);
        
        return trim($text);
    }

    private function tokenize(string $text): array
    {
        $words = explode(' ', $text);
        $words = array_filter($words, fn($w) => mb_strlen($w) >= 2);
        return array_values(array_map('trim', $words));
    }
}