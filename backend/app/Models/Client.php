<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Client extends Model
{
    use HasFactory;
    use BelongsToWorkspace;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'company',
        'email',
        'extra_emails',
        'phone',
        'address_line_1',
        'address_line_2',
        'city',
        'state',
        'postal_code',
        'country',
        'tax_id',
        'default_currency',
        'default_payment_terms_days',
        'notes',
        'reminders_enabled',
    ];

    protected function casts(): array
    {
        return [
            'extra_emails' => 'array',
            'default_payment_terms_days' => 'integer',
            'reminders_enabled' => 'boolean',
        ];
    }
    public function invoices(): HasMany
{
    return $this->hasMany(Invoice::class);
}
}
