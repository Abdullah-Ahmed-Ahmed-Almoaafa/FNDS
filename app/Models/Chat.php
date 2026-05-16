<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\BroadcastsEvents;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Observers\ChatObserver;

#[ObservedBy([ChatObserver::class])]
class Chat extends Model
{
    use HasFactory, BroadcastsEvents;


    protected $fillable = [
        'user_id',
        'title',
        'summary',
        'message_count',
        'last_message_at',
        'is_pinned',
        'is_archived',
    ];


    protected $casts = [
        'message_count' => 'integer',
        'last_message_at' => 'datetime',
        'is_pinned' => 'boolean',
        'is_archived' => 'boolean',
    ];


    const UPDATED_AT = null;


    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }


    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)
            ->orderBy('created_at', 'asc');
    }


    public function scopeActive($query)
    {
        return $query->where('is_archived', false);
    }


    public function scopeOrdered($query)
    {
        return $query->orderBy('is_pinned', 'desc')
            ->orderBy('last_message_at', 'desc');
    }


    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }


    public function getDisplayTitleAttribute(): string
    {
        return $this->title ?? 'محادثة جديدة';
    }


    public function getLastMessagePreviewAttribute(): string
    {
        $lastMessage = $this->messages()->latest()->first();
        
        if (!$lastMessage) {
            return 'بدء محادثة...';
        }

        $text = strip_tags($lastMessage->content);
        
        return mb_strlen($text) > 50 
            ? mb_substr($text, 0, 50) . '...' 
            : $text;
    }


    public function getLastMessageTimeAttribute(): string
    {
        if (!$this->last_message_at) {
            return '';
        }

        return $this->last_message_at->diffForHumans();
    }


    public function incrementMessageCount(): void
    {
        $this->increment('message_count');
        $this->update(['last_message_at' => now()]);
    }

    public function togglePin(): bool
    {
        $this->is_pinned = !$this->is_pinned;
        return $this->save();
    }

    public function archive(): bool
    {
        $this->is_archived = true;
        return $this->save();
    }


    public function unarchive(): bool
    {
        $this->is_archived = false;
        return $this->save();
    }
}