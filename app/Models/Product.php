<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Product extends Model
{
    protected $fillable = [
        'business_id',
        'branch_id',
        'category_id',
        'brand_id',
        'manufacturer_id',
        'unit_id',
        'name',
        'type',
        'item_type',
        'item_code',
        'sku',
        'barcode',
        'identifier_type',
        'identifier_value',
        'hsn_sac_code',
        'tax_preference',
        'model_no',
        'serial_no',
        'invoice_group',
        'model_uniqueness_key',
        'part_no',
        'purchase_price',
        'dealer_price',
        'reseller_price',
        'price_15',
        'price_20',
        'price_25',
        'price_30',
        'price_40',
        'price_50',
        'price_55',
        'purchase_account_id',
        'purchase_description',
        'preferred_vendor',
        'sales_price',
        'sales_account_id',
        'sales_description',
        'mrp',
        'listing_price',
        'tax_percent',
        'intra_tax_rate_id',
        'inter_tax_rate_id',
        'opening_stock',
        'current_stock',
        'track_inventory',
        'inventory_account_id',
        'inventory_valuation_method',
        'reorder_level',
        'returnable_item',
        'weight',
        'weight_unit',
        'length',
        'width',
        'height',
        'dimension_unit',
        'color',
        'size',
        'image',
        'front_image',
        'rear_image',
        'description',
        'notes',
        'is_serialized',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'purchase_price' => 'decimal:2',
            'dealer_price' => 'decimal:2',
            'reseller_price' => 'decimal:2',
            'price_15' => 'decimal:2',
            'price_20' => 'decimal:2',
            'price_25' => 'decimal:2',
            'price_30' => 'decimal:2',
            'price_40' => 'decimal:2',
            'price_50' => 'decimal:2',
            'price_55' => 'decimal:2',
            'sales_price' => 'decimal:2',
            'mrp' => 'decimal:2',
            'listing_price' => 'decimal:2',
            'tax_percent' => 'decimal:2',
            'opening_stock' => 'integer',
            'current_stock' => 'integer',
            'reorder_level' => 'integer',
            'weight' => 'decimal:3',
            'length' => 'decimal:3',
            'width' => 'decimal:3',
            'height' => 'decimal:3',
            'track_inventory' => 'boolean',
            'returnable_item' => 'boolean',
            'is_serialized' => 'boolean',
            'status' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product) {
            static $hasUniquenessGuard;

            $hasUniquenessGuard ??= Schema::hasColumn('products', 'model_uniqueness_key');

            if (! $hasUniquenessGuard) {
                return;
            }

            // model_uniqueness_key is the normalized model hash.
            // DB uniqueness is scoped by (business_id, branch_id, model_uniqueness_key),
            // so the same model number is allowed on different branches.
            if (! $product->isDirty('model_no') && filled($product->model_uniqueness_key)) {
                return;
            }

            $normalized = Str::upper(trim((string) $product->model_no));
            $product->model_uniqueness_key = $normalized !== ''
                ? hash('sha256', $normalized)
                : null;
        });
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class);
    }

    public function category()
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function manufacturer()
    {
        return $this->belongsTo(Manufacturer::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function stocks()
    {
        return $this->hasMany(InventoryStock::class);
    }

    public function branchStocks()
    {
        return $this->hasMany(ProductBranchStock::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function stockTransferItems()
    {
        return $this->hasMany(StockTransferItem::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
