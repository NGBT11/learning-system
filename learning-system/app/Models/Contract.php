<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contract extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'group_id',
        'contract_number',
        'total_cost',
        'file_path_docx',
        'file_path_pdf',
        'created_by',
    ];

    protected $casts = [
        'total_cost' => 'decimal:2',
        'created_at' => 'datetime',
    ];

    // Связи
    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Accessor для ссылки на скачивание DOCX
    public function getDocxDownloadUrlAttribute(): ?string
    {
        return $this->file_path_docx ? asset('storage/' . $this->file_path_docx) : null;
    }

    // Accessor для ссылки на скачивание PDF
    public function getPdfDownloadUrlAttribute(): ?string
    {
        return $this->file_path_pdf ? asset('storage/' . $this->file_path_pdf) : null;
    }
}