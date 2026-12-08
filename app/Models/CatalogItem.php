<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One listing of an organization's catalog (a property, a product, a course), kept so the
 * assistant can search it without calling the organization's system on every message.
 */
class CatalogItem extends Model
{
    public const STATUS_AVAILABLE = 'available';

    public const STATUSES = ['available', 'reserved', 'sold', 'rented', 'unavailable'];

    protected $guarded = [];

    protected $casts = [
        'price' => 'float',
        'details' => 'array',
    ];

    public function isAvailable(): bool
    {
        return $this->status === self::STATUS_AVAILABLE;
    }
}
