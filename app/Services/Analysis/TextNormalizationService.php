<?php

namespace App\Services\Analysis;


class TextNormalizationService
{
    /**
     * 
     * @param string $text
     * @return string
     */
    public function normalize(string $text): string
    {
        $text = $this->removeHtmlTags($text);
        $text = $this->removeUrls($text);
        $text = $this->removeMentionsAndHashtags($text);
        $text = $this->removeDiacritics($text);
        $text = $this->normalizeArabicLetters($text);
        $text = $this->removeTatweel($text);
        $text = $this->removeExtraWhitespace($text);
        
        return trim($text);
    }

    private function removeHtmlTags(string $text): string
    {
        return strip_tags($text);
    }


    private function removeUrls(string $text): string
    {
        return preg_replace('/https?:\/\/[^\s]+/iu', '', $text);
    }

    private function removeMentionsAndHashtags(string $text): string
    {
        $text = preg_replace('/@[\w]+/iu', '', $text);
        $text = preg_replace('/#(\p{Arabic}+)/iu', '$1', $text);
        $text = preg_replace('/#[\w]+/', '', $text);
        
        return $text;
    }


    private function removeDiacritics(string $text): string
    {
        $diacritics = '/\x{0610}-\x{061A}\x{064B}-\x{065F}\x{0670}/u';
        
        return preg_replace($diacritics, '', $text);
    }


    private function normalizeArabicLetters(string $text): string
    {
        $text = str_replace(['أ', 'إ', 'آ'], 'ا', $text);
        
        $text = str_replace('ة', 'ه', $text);
        
        $text = str_replace('ى', 'ي', $text);
        
        return $text;
    }


    private function removeTatweel(string $text): string
    {
        return str_replace('ـ', '', $text);
    }


    private function removeExtraWhitespace(string $text): string
    {
        $text = preg_replace('/\r?\n/', ' ', $text);
        
        $text = preg_replace('/\s+/', ' ', $text);
        
        return $text;
    }



public function normalizeForSearch(string $text): string
{
    $text = $this->removeHtmlTags($text);
    $text = $this->removeUrls($text);
    $text = $this->removeMentionsAndHashtags($text);
    $text = $this->removeDiacritics($text);       
    $text = $this->removeTatweel($text);         
    $text = $this->removeExtraWhitespace($text);
    
    return trim($text);
}
}