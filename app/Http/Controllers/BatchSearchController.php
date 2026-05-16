<?php

namespace App\Http\Controllers;

use App\Services\CsvSearchService;
use App\Services\Analysis\LanguageDetectionService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Storage;

class BatchSearchController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('BatchSearch/Index');
    }

    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $path = $request->file('csv_file')->store('batch_uploads');

        return response()->json([
            'file_path' => $path,
            'file_name' => $request->file('csv_file')->getClientOriginalName(),
        ], 200);
    }

    public function search(
        Request $request,
        CsvSearchService $csvSearch,
        LanguageDetectionService $languageService
    ): JsonResponse {
        // التحقق مع رسائل عربية
        $request->validate([
            'file_path'   => ['required', 'string'],
            'search_text' => ['required', 'string', 'min:3', 'max:5000'],
        ], [
            'search_text.required' => 'يجب إدخال نص للبحث.',
            'search_text.string'   => 'نص البحث يجب أن يكون نصاً.',
            'search_text.min'      => 'نص البحث يجب أن لا يقل عن 3 أحرف.',
            'search_text.max'      => 'نص البحث يجب أن لا يتجاوز 5000 حرف.',
        ]);

        if (!Storage::exists($request->file_path) || !Str::startsWith($request->file_path, 'batch_uploads/')) {
            return response()->json(['message' => 'الملف غير موجود أو المسار غير صالح'], 404);
        }

        $searchLang = $languageService->detect($request->search_text)['language'];

        $match = $csvSearch->findClosestMatch(
            $request->file_path,
            $request->search_text,
            $searchLang
        );

        if (!$match) {
            return response()->json([
                'status'  => 'no_match',
                'message' => 'لم يتم العثور على خبر مشابه في الملف.',
            ], 200);
        }

        // ✅ إلغاء إنشاء المحادثة والتحليل عبر الإنترنت بالكامل
        // تم حذف ChatService و MessageService و PerformNewsAnalysis
        // نعيد فقط بيانات التطابق المحلي

        return response()->json([
            'status'          => 'found_locally',
            'matched_content' => $match['content'],
            'similarity'      => round($match['_similarity'] * 100, 1),
        ], 200);
    }
}