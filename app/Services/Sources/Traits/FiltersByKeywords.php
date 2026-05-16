<?php

namespace App\Services\Sources\Traits;

trait FiltersByKeywords
{
    /**
     * تصفية المقالات بناءً على تطابق الكلمات المفتاحية مع عنوان ومقتطف الخبر.
     *
     * @param array $articles  مصفوفة من NewsArticleDTO
     * @param string $query    استعلام البحث (مفصول بمسافات)
     * @param int $limit       أقصى عدد نتائج
     * @return array
     */
    private function filterByKeywords(array $articles, string $query, int $limit = 5): array
    {
        if (empty($articles) || empty(trim($query))) {
            return [];
        }

        $searchWords = array_unique(explode(' ', trim($query)));
        $validWordsForScoring = array_filter($searchWords, fn($w) => mb_strlen($w) >= 3);
        
        if (empty($validWordsForScoring)) {
            return [];
        }

        $scoredArticles = [];

        foreach ($articles as $article) {
            $articleText = mb_strtolower($article->title . ' ' . $article->snippet);
            $articleWords = array_unique(preg_split('/\s+/', $articleText));
            
            $matchedWords = array_intersect($searchWords, $articleWords);
            $unionWords = array_unique(array_merge($searchWords, $articleWords));
            
            $similarity = count($unionWords) > 0 ? count($matchedWords) / count($unionWords) : 0;
            
            $importantMatches = array_filter($matchedWords, fn($w) => mb_strlen($w) >= 3);
            
            $isAcceptable = (
                (count($importantMatches) >= 2 && $similarity >= 0.15) || 
                (count($importantMatches) >= 1 && $similarity >= 0.10)
            );

            if ($isAcceptable) {
                // استخدام مفتاح فريد للترتيب
                $scoredArticles[$similarity . '_' . uniqid()] = $article;
            }
        }

        krsort($scoredArticles);
        return array_slice(array_values($scoredArticles), 0, $limit);
    }
}