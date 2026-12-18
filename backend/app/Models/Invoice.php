<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use HasFactory;
    use BelongsToWorkspace;
    use SoftDeletes;

    protected $fillable = [
        'client_id',
        'number',
        'status',
        'issue_date',
        'due_date',
        'currency',
        'subtotal',
        'tax_total',
        'discount_total',
        'total',
        'amount_paid',
        'notes',
        'public_token',
        'sent_at',
        'paid_at',
        'pdf_path',
    ];

    protected function casts(): array
    {
        return [
            'status' => InvoiceStatus::class,
            'issue_date' => 'date',
            'due_date' => 'date',
            'subtotal' => 'integer',
            'tax_total' => 'integer',
            'discount_total' => 'integer',
            'total' => 'integer',
            'amount_paid' => 'integer',
            'sent_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

public function workspace(): BelongsTo
{
    return $this->belongsTo(Workspace::class);
}

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }
    public function emailLogs(): HasMany
{
    return $this->hasMany(EmailLog::class);
}
}
