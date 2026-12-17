<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CannedResponse extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'body_en', 'body_ms', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function bodyForLocale(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();
        return $locale === 'ms' ? $this->body_ms : $this->body_en;
    }
}
