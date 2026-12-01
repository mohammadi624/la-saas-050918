<?php

namespace App\Modules\Contact\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContactPage extends Model
{
    protected $table = 'core_contact_pages';

    protected $fillable = [
        'scope',
        'workspace_id',
        'title',
        'subtitle',
        'address',
        'working_hours',
        'is_enabled',
    ];

    protected function casts(): array
    {
        return [
            'workspace_id' => 'integer',
            'is_enabled' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(ContactItem::class, 'contact_page_id')->orderBy('sort_order')->orderBy('id');
    }

    public function activeItems(): HasMany
    {
        return $this->items()->where('is_active', true);
    }
}
