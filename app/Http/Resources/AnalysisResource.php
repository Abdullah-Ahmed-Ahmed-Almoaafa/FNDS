<?php

namespace App\Http\Resources;

use App\Http\Resources\Analysis\SourceResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;


class AnalysisResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            
                'verdict' => [
                'status' => $this->status,
                'status_en' => $this->status_en,
                'confidence' => (float) $this->confidence,
                'confidence_label' => $this->confidence_label,
                'color' => $this->status_color,
                'icon' => $this->status_icon,
                'action' => $this->action,
                'action_message' => $this->action_message,

            ],
            
            'language' => [
                'detected' => $this->language_detected,
                'confidence' => (float) $this->language_confidence,
            ],
            
            'keywords' => $this->keywords_extracted ?? [],
            
            'sources_summary' => [
                'total' => $this->sources_count,
                'supporting' => $this->supporting_count,
                'contradicting' => $this->contradicting_count,
                'neutral' => $this->neutral_count,
            ],
            
            'sources' => SourceResource::collection(
                $this->whenLoaded('sources')
            ),
            
            'processing' => [
                'time_ms' => $this->processing_time_ms,
                'apis_used' => $this->apis_used ?? [],
                'was_cached' => $this->was_cached,
            ],
            
            'disclaimer' => 'هذه النتيجة تعكس انتشار الخبر في المصادر المفحوصة ولا تمثل حقيقة مطلقة.',
            
            'created_at' => $this->created_at->toISOString(),
        ];
    }
}