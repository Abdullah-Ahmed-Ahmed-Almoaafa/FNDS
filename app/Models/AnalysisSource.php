<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalysisSource extends Model
{
    use HasFactory;


    const UPDATED_AT = null;


    protected $fillable = [
        'analysis_id',
        'source_name',
        'source_domain',
        'source_url',
        'source_api',
        'source_reliability',
        'title',
        'snippet',
        'image_url',
        'published_at',
        'similarity_score',
        'classification',
    ];


    protected $casts = [
        'source_reliability' => 'decimal:2',
        'similarity_score' => 'decimal:2',
        'published_at' => 'datetime',
    ];


    public function analysis(): BelongsTo
    {
        return $this->belongsTo(Analysis::class);
    }


    public function scopeSupporting($query)
    {
        return $query->where('classification', 'supporting');
    }

    public function scopeContradicting($query)
    {
        return $query->where('classification', 'contradicting');
    }

    public function scopeHighReliability($query, float $threshold = 0.7)
    {
        return $query->where('source_reliability', '>=', $threshold);
    }

    public function scopeHighSimilarity($query, float $threshold = 0.6)
    {
        return $query->where('similarity_score', '>=', $threshold);
    }


    public function getSourceApiLabelAttribute(): string
    {
        return match($this->source_api) {
            'gnews' => 'GNews',
            'newsapi' => 'NewsAPI',
            'mediastack' => 'MediaStack',
            'google_fact_check' => 'Google Fact Check',
            'aljazeera_rss' => 'Al Jazeera',
            'bbc_arabic_rss' => 'BBC Arabic',
            default => $this->source_api,
        };
    }

    public function getClassificationLabelAttribute(): string
    {
        return match($this->classification) {
            'supporting' => 'يدعم الخبر',
            'contradicting' => 'يتناقض مع الخبر',
            'neutral' => 'محايد',
            default => 'غير محدد',
        };
    }


    public function getClassificationColorAttribute(): string
    {
        return match($this->classification) {
            'supporting' => 'green',
            'contradicting' => 'red',
            'neutral' => 'gray',
            default => 'gray',
        };
    }


    public function getFormattedPublishedAtAttribute(): ?string
    {
        if (!$this->published_at) {
            return null;
        }

        return $this->published_at->diffForHumans();
    }

    public function getShortSnippetAttribute(): ?string
    {
        if (!$this->snippet) {
            return null;
        }

        return mb_strlen($this->snippet) > 150
            ? mb_substr($this->snippet, 0, 150) . '...'
            : $this->snippet;
    }
}