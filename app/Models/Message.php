<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Message extends Model
{
    use HasFactory;

    const UPDATED_AT = null;


    protected $fillable = [
        'chat_id',
        'user_id',
        'type',
        'content',
        'analysis_status',
        'metadata',
    ];


    protected $casts = [
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];


    public function chat(): BelongsTo
    {
        return $this->belongsTo(Chat::class);
    }

    public function analysis(): HasOne
    {
        return $this->hasOne(Analysis::class);
    }

    public function scopeFromUser($query)
    {
        return $query->where('type', 'user');
    }


    public function scopeFromAssistant($query)
    {
        return $query->where('type', 'assistant');
    }

    public function scopePendingAnalysis($query)
    {
        return $query->where('type', 'user')
            ->whereNull('analysis_status')
            ->orWhere('analysis_status', 'pending');
    }

    public function scopeFailedAnalysis($query)
    {
        return $query->where('analysis_status', 'failed');
    }

    public function getIsAnalyzableAttribute(): bool
    {
        return $this->type === 'user' 
            && in_array($this->analysis_status, [null, 'pending', 'failed']);
    }

    public function getIsAnalyzedAttribute(): bool
    {
        return $this->analysis_status === 'completed';
    }


    public function getIsProcessingAttribute(): bool
    {
        return $this->analysis_status === 'processing';
    }

    public function getAnalysisResultAttribute(): ?Analysis
    {
        return $this->whenLoaded('analysis') 
            ? $this->analysis 
            : null;
    }


    public function getTypeLabelAttribute(): string
    {
        return match($this->type) {
            'user' => 'مستخدم',
            'assistant' => 'نظام',
            'system' => 'تنبيه',
            'error' => 'خطأ',
            default => 'غير معروف',
        };
    }


    public function markAsProcessing(): bool
    {
        return $this->update(['analysis_status' => 'processing']);
    }


    public function markAsCompleted(): bool
    {
        return $this->update(['analysis_status' => 'completed']);
    }

    public function markAsFailed(): bool
    {
        return $this->update(['analysis_status' => 'failed']);
    }
}