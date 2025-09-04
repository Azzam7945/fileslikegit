<?php

namespace App\Http\Resources\V1;

use App\Models\UserFile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FileResources extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {

        return [

            'id' => $this->id,
            'file' => $this->file,
            'status' => $this->status,
            //'Owned' => $this->user->pluck('user_id'),
            'group' => [
                'id' => $this->group->id,
                'name' => $this->group->name,
                'owner_id' => $this->group->owner_id,
            ],
            'user_id' => $this->when(isset($this->user_id), $this->user_id),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

        ];
    }
}
