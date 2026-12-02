<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EdukasiResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_edukasi,
            'judul_edukasi' => $this->judul_edukasi,
            'isi_materi' => $this->isi_materi,
            'tanggal_upload' => $this->tanggal_upload,
            'penulis' => $this->whenLoaded('admin', fn () => [
                'id_admin' => $this->admin->id_admin,
                'nama_admin' => $this->admin->nama_admin,
            ]),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
