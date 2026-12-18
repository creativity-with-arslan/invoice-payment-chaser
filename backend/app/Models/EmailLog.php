<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailLog extends Model
{
    use HasFactory;
    use BelongsToWorkspace;

    protected $fillable = [
        'invoice_id',
        'type',
        'to',
        'provider_message_id',
        'status',
        'sent_at',
        'delivered_at',
        'bounced_at',
        'opened_at',
        'failure_reason',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'bounced_at' => 'datetime',
            'opened_at' => 'datetime',
            'clicked_at' => 'datetime',
'complained_at' => 'datetime',
'delayed_at' => 'datetime',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
