<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;


class MessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'type_label' => $this->type_label,
            'content' => $this->content,
            'analysis_status' => $this->analysis_status,
            
            'is_analyzable' => $this->is_analyzable,
            'is_analyzed' => $this->is_analyzed,
            'is_processing' => $this->is_processing,
            
            'analysis' => $this->when(
                $this->relationLoaded('analysis') && $this->analysis,
                fn() => new AnalysisResource($this->analysis)
            ),
            
            'created_at' => $this->created_at->toISOString(),
            'time' => $this->created_at->diffForHumans(),
        ];
    }
}