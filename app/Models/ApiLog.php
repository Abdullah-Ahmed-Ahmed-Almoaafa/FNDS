<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApiLog extends Model
{
    use HasFactory;

    const UPDATED_AT = null;


    protected $fillable = [
        'analysis_id',
        'api_name',
        'endpoint',
        'method',
        'request_params',
        'response_status',
        'response_body',
        'latency_ms',
        'is_success',
        'was_cached',
        'error_message',
    ];


    protected $casts = [
        'request_params' => 'array',
        'response_body' => 'array',
        'latency_ms' => 'integer',
        'response_status' => 'integer',
        'is_success' => 'boolean',
        'was_cached' => 'boolean',
    ];


    public function analysis(): BelongsTo
    {
        return $this->belongsTo(Analysis::class);
    }


    public function scopeSuccessful($query)
    {
        return $query->where('is_success', true);
    }

    public function scopeFailed($query)
    {
        return $query->where('is_success', false);
    }

    public function scopeCached($query)
    {
        return $query->where('was_cached', true);
    }

    public function scopeNotCached($query)
    {
        return $query->where('was_cached', false);
    }

    public function scopeForApi($query, string $apiName)
    {
        return $query->where('api_name', $apiName);
    }

    public function scopeToday($query)
    {
        return $query->where('created_at', '>=', now()->startOfDay());
    }

    public function scopeSlow($query, int $thresholdMs = 2000)
    {
        return $query->where('latency_ms', '>', $thresholdMs);
    }

    public static function log(
        string $apiName,
        string $endpoint,
        array $requestParams,
        ?int $responseStatus,
        ?array $responseBody,
        int $latencyMs,
        bool $isSuccess,
        bool $wasCached = false,
        ?string $errorMessage = null,
        ?int $analysisId = null
    ): self {
        return self::create([
            'analysis_id' => $analysisId,
            'api_name' => $apiName,
            'endpoint' => $endpoint,
            'method' => 'GET',
            'request_params' => $requestParams,
            'response_status' => $responseStatus,
            'response_body' => $wasCached ? null : $responseBody,
            'latency_ms' => $latencyMs,
            'is_success' => $isSuccess,
            'was_cached' => $wasCached,
            'error_message' => $errorMessage,
        ]);
    }

    public static function getDailyStats(): array
    {
        $logs = self::today()->get();

        return [
            'total_requests' => $logs->count(),
            'successful' => $logs->successful()->count(),
            'failed' => $logs->failed()->count(),
            'cached' => $logs->cached()->count(),
            'avg_latency_ms' => $logs->avg('latency_ms'),
            'by_api' => $logs->groupBy('api_name')->map(fn($group) => [
                'count' => $group->count(),
                'success_rate' => $group->successful()->count() / max($group->count(), 1) * 100,
                'avg_latency' => $group->avg('latency_ms'),
            ]),
        ];
    }
}