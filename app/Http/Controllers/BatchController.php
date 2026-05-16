<?php

namespace App\Http\Controllers;

use App\Models\BatchJob;
use App\Jobs\ProcessBatchJob;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class BatchController extends Controller
{

    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $file = $request->file('csv_file');
        $path = $file->store('batch_uploads');

        $batchJob = BatchJob::create([
            'user_id' => auth()->id(),
            'filename' => $path,
            'status' => 'pending',
        ]);

        ProcessBatchJob::dispatch($batchJob)->onQueue('batch-analysis');

        return response()->json([
            'message' => 'تم رفع الملف بنجاح، جاري التحليل...',
            'batch_id' => $batchJob->id,
            'status_url' => route('batch.status', $batchJob->id),
        ], 201);
    }


    public function status(BatchJob $batchJob): JsonResponse
    {
        if ($batchJob->user_id !== auth()->id()) {
            abort(403);
        }

        return response()->json([
            'id' => $batchJob->id,
            'status' => $batchJob->status,
            'total_rows' => $batchJob->total_rows,
            'processed_rows' => $batchJob->processed_rows,
            'success_rows' => $batchJob->success_rows,
            'failed_rows' => $batchJob->failed_rows,
            'results_summary' => $batchJob->results_summary,
        ]);
    }
}