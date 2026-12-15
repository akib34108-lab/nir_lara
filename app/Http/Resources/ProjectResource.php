<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'project_code' => $this->project_code,
            'project_name' => $this->project_name,
            'description' => $this->description,
            'start_date' => $this->start_date,
            'expected_end_date' => $this->expected_end_date,
            'actual_end_date' => $this->actual_end_date,
            'estimated_budget' => $this->estimated_budget,
            'progress' => $this->progress,
            'status' => $this->status,
            'site_address' => $this->site_address,
            'city' => $this->city,
        ];
    }
}
