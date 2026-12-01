<?php

namespace App\Modules\Panels\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PanelTransaction extends Model
{
    protected $table = 'panel_transactions';

    protected $fillable = [
        'order_id',
        'workspace_id',
        'user_id',
        'gateway',
        'authority',
        'ref_id',
        'amount',
        'status',
        'raw_response',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'workspace_id' => 'integer',
            'user_id' => 'integer',
            'amount' => 'integer',
            'raw_response' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(PanelOrder::class, 'order_id');
    }
}
