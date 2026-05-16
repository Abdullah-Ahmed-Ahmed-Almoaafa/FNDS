<?php

namespace App\Services;

use App\Models\BatchJob;
use App\Models\Message;
use App\Models\Chat;
use App\Jobs\PerformNewsAnalysis;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class BatchAnalysisService
{
    public function __construct(
        private readonly ChatService $chatService,
    ) {}


    public function processCsv(BatchJob $batchJob): void
    {
        $path = Storage::path($batchJob->filename);
        $handle = fopen($path, 'r');

        if (!$handle) {
            $batchJob->update(['status' => 'failed']);
            return;
        }

        $headers = fgetcsv($handle);
        $batchJob->update(['status' => 'processing', 'total_rows' => 0]);

        $rows = [];
        while (($row = fgetcsv($handle)) !== false) {
            $rows[] = array_combine($headers, $row);
        }
        fclose($handle);

        $totalRows = count($rows);
        $batchJob->update(['total_rows' => $totalRows]);

        if ($totalRows === 0) {
            $batchJob->update(['status' => 'completed']);
            return;
        }

        $chat = $this->chatService->createChat(
            userId: $batchJob->user_id,
            title: 'تحليل دفعة: ' . $batchJob->filename
        );

        $processed = 0;
        $success = 0;
        $failed = 0;

        foreach ($rows as $row) {
            $content = $row['content'] ?? null;
            if (empty(trim($content))) {
                $failed++;
                continue;
            }

            try {
                $message = new Message([
                    'chat_id' => $chat->id,
                    'user_id' => $batchJob->user_id,
                    'type' => 'user',
                    'content' => $content,
                    'analysis_status' => 'pending',
                ]);
                $message->save();

                PerformNewsAnalysis::dispatch($message)->onQueue('batch-analysis');
                $success++;
            } catch (\Throwable $e) {
                Log::error("Batch analysis failed for row: {$e->getMessage()}");
                $failed++;
            }

            $processed++;

            if ($processed % 5 === 0) {
                $batchJob->updateProgress($processed, $success, $failed);
                $processed = 0;
                $success = 0;
                $failed = 0;
            }
        }

        $batchJob->updateProgress($processed, $success, $failed);

        $batchJob->update([
            'results_summary' => [
                'chat_id' => $chat->id,
                'chat_url' => route('chats.show', $chat->id),
            ],
        ]);
    }
}