<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class Analysis extends Model
{
    use HasFactory;

    protected $fillable = [
        'message_id',
        'status',
        'confidence',
        'reason',
        'language_detected',
        'language_confidence',
        'keywords_extracted',
        'normalized_text',
        'sources_count',
        'supporting_count',
        'contradicting_count',
        'neutral_count',
        'processing_time_ms',
        'apis_used',
        'was_cached',
        'content_hash',
        'error_message',
        'action',
        'action_message',
    ];

    protected $casts = [
        'confidence' => 'float',
        'language_confidence' => 'float',
        'keywords_extracted' => 'array',
        'sources_count' => 'integer',
        'supporting_count' => 'integer',
        'contradicting_count' => 'integer',
        'neutral_count' => 'integer',
        'processing_time_ms' => 'integer',
        'apis_used' => 'array',
        'was_cached' => 'boolean',
    ];

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }


    public function sources(): HasMany
    {
        return $this->hasMany(AnalysisSource::class)
            ->orderBy('similarity_score', 'desc');
    }


    public function supportingSources(): HasMany
    {
        return $this->sources()->where('classification', 'supporting');
    }

 
    public function contradictingSources(): HasMany
    {
        return $this->sources()->where('classification', 'contradicting');
    }

    public function scopeSuccessful($query)
    {
        return $query->whereNotIn('status', ['خطأ في التحليل']);
    }

    public function scopeByContentHash($query, string $hash)
    {
        return $query->where('content_hash', $hash);
    }

    public function getStatusEnAttribute(): string
    {
        return match($this->status) {
            'موثوق' => 'reliable',
            'غير موثوق' => 'unreliable',
            'غير مؤكد' => 'inconclusive',
            'متناقض' => 'contradictory',
            'خطأ في التحليل' => 'error',
            default => 'unknown',
        };
    }


    public function getConfidenceLabelAttribute(): string
    {
        if ($this->confidence === null) {
            return 'غير متوفر';
        }

        return match(true) {
            $this->confidence >= 0.8 => 'عالي',
            $this->confidence >= 0.5 => 'متوسط',
            $this->confidence >= 0.3 => 'منخفض',
            default => 'ضعيف جداً',
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'موثوق' => 'green',
            'غير موثوق' => 'red',
            'غير مؤكد' => 'yellow',
            'متناقض' => 'orange',
            'خطأ في التحليل' => 'gray',
            default => 'gray',
        };
    }

    public function getStatusIconAttribute(): string
    {
        return match($this->status) {
            'موثوق' => 'shield-check',
            'غير موثوق' => 'shield-x',
            'غير مؤكد' => 'help-circle',
            'متناقض' => 'alert-triangle',
            'خطأ في التحليل' => 'x-circle',
            default => 'question',
        };
    }

    public static function generateContentHash(string $text): string
    {
        $normalized = preg_replace('/\s+/', ' ', trim($text));
        
        return hash('sha256', strtolower($normalized));
    }


    public static function findCachedAnalysis(string $contentHash): ?self
    {
        return static::where('content_hash', $contentHash)
            ->whereNotIn('status', ['خطأ في التحليل'])
            ->where('created_at', '>=', now()->subDay())
            ->latest()
            ->first();
    }


    public function getSourcesSummary(): array
    {
        return [
            'total' => $this->sources_count,
            'supporting' => $this->supporting_count,
            'contradicting' => $this->contradicting_count,
            'neutral' => $this->neutral_count,
        ];
    }
}