<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BackupResources extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return[

            'id'=>$this->id,
            'file_id'=>$this->file_id,
            'file_path'=>$this->file_path,
            'file_name'=>$this->file_name
        ];
    }
}
