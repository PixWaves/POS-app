<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class ProductCategory extends Model
{
    use HasFactory;

    public const PRICE_FIELDS = [
        'purchase_price' => 'Purchase Price',
        'mrp' => 'MRP',
        'listing_price' => 'Listing Price',
        'dealer_price' => 'Dealer Price',
        'reseller_price' => 'Reseller Price',
        'price_15' => '15% Rate',
        'price_20' => '20% Rate',
        'price_25' => '25% Rate',
        'price_30' => '30% Rate',
        'price_40' => '40% Rate',
        'price_50' => '50% Rate',
        'price_55' => '55% Rate',
    ];

    protected $fillable = [
        'business_id',
        'name',
        'code',
        'status',
        'enable_purchase_price',
        'enable_mrp',
        'enable_listing_price',
        'enable_dealer_price',
        'enable_reseller_price',
        'enable_price_15',
        'enable_price_20',
        'enable_price_25',
        'enable_price_30',
        'enable_price_40',
        'enable_price_50',
        'enable_price_55',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'boolean',
            'enable_purchase_price' => 'boolean',
            'enable_mrp' => 'boolean',
            'enable_listing_price' => 'boolean',
            'enable_dealer_price' => 'boolean',
            'enable_reseller_price' => 'boolean',
            'enable_price_15' => 'boolean',
            'enable_price_20' => 'boolean',
            'enable_price_25' => 'boolean',
            'enable_price_30' => 'boolean',
            'enable_price_40' => 'boolean',
            'enable_price_50' => 'boolean',
            'enable_price_55' => 'boolean',
        ];
    }

    public function isPriceEnabled(string $field): bool
    {
        if (! array_key_exists($field, self::PRICE_FIELDS)) {
            return false;
        }

        $column = 'enable_'.$field;

        if (array_key_exists($column, $this->getAttributes())) {
            return (bool) $this->getAttribute($column);
        }

        // Existing categories should keep all prices enabled until the category
        // configuration migration is present.
        static $availableColumns = [];
        $availableColumns[$column] ??= Schema::hasColumn($this->getTable(), $column);

        if (! $availableColumns[$column]) {
            return true;
        }

        return (bool) $this->getAttribute($column);
    }

    public function enabledPriceFields(): array
    {
        return array_filter(
            self::PRICE_FIELDS,
            fn (string $label, string $field): bool => $this->isPriceEnabled($field),
            ARRAY_FILTER_USE_BOTH
        );
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'category_id');
    }
}
