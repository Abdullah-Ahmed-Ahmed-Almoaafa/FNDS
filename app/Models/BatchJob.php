<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BatchJob extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'filename',
        'search_text',
        'total_rows',
        'processed_rows',
        'status',
        'results_summary',
        'result_file_path',
    ];

    protected $casts = [
        'results_summary' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}