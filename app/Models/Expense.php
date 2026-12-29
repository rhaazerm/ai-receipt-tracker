<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Expense extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'category_id',
        'merchant_name',
        'transaction_date',
        'subtotal',
        'tax_amount',
        'total_amount',
        'currency',
        'receipt_image_path',
        'ai_raw_response',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'subtotal' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'ai_raw_response' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ExpenseItem::class);
    }

    public function getReceiptImageUrlAttribute(): ?string
    {
        if (! $this->receipt_image_path) {
            return null;
        }

        if (str_starts_with($this->receipt_image_path, 'samples/')) {
            return asset($this->receipt_image_path);
        }

        if (str_starts_with($this->receipt_image_path, 'http://') || str_starts_with($this->receipt_image_path, 'https://')) {
            return $this->receipt_image_path;
        }

        return Storage::disk('public')->url($this->receipt_image_path);
    }
}
