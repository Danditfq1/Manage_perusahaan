<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'transaction_date',
    'type',
    'scope',
    'category_id',
    'amount',
    'method',
    'from_method',
    'to_method',
    'description',
    'proof_path',
    'import_source_id',
    'user_id',
    'updated_by',
])]
class FinanceTransaction extends Model
{
    public const INCOME = 'income';

    public const EXPENSE = 'expense';

    public const TRANSFER = 'transfer';

    public const OPENING = 'opening';

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'amount' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FinanceCategory::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
