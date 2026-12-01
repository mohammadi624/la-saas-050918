<?php

namespace App\Modules\Contact\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactItem extends Model
{
    protected $table = 'core_contact_items';

    protected $fillable = [
        'contact_page_id',
        'kind',
        'platform_key',
        'label',
        'phone',
        'extension',
        'url',
        'logo_url',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'contact_page_id' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(ContactPage::class, 'contact_page_id');
    }
}
