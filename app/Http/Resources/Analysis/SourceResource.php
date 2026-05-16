<?php

namespace App\Http\Resources\Analysis;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;


class SourceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            
            'name' => $this->source_name,
            'domain' => $this->source_domain,
            'url' => $this->source_url,
            'api' => $this->source_api,
            'api_label' => $this->source_api_label,
            
            'reliability' => (float) $this->source_reliability,
            
            'title' => $this->title,
            'snippet' => $this->short_snippet,
            'image_url' => $this->image_url,
            'published_at' => $this->published_at?->toISOString(),
            'time_ago' => $this->formatted_published_at,
            
            'similarity' => (float) $this->similarity_score,
            'classification' => $this->classification,
            'classification_label' => $this->classification_label,
            'classification_color' => $this->classification_color,
        ];
    }
}