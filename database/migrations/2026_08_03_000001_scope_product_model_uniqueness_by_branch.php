<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('products') || ! Schema::hasColumn('products', 'model_uniqueness_key')) {
            return;
        }

        // Drop business-wide model uniqueness guard (same model blocked across all branches).
        $this->dropIndexIfExists('products', 'products_business_model_guard_unique');

        // Ensure every product with a model number has a uniqueness key.
        // The previous business-wide guard left later branch copies without a key.
        DB::table('products')
            ->whereNotNull('model_no')
            ->where('model_no', '!=', '')
            ->orderBy('id')
            ->chunkById(500, function ($products) {
                foreach ($products as $product) {
                    $normalized = Str::upper(trim((string) $product->model_no));
                    if ($normalized === '') {
                        continue;
                    }

                    $key = hash('sha256', $normalized);
                    if ((string) $product->model_uniqueness_key === $key) {
                        continue;
                    }

                    DB::table('products')->where('id', $product->id)->update([
                        'model_uniqueness_key' => $key,
                    ]);
                }
            });

        // Clear keys for empty model numbers.
        DB::table('products')
            ->where(function ($query) {
                $query->whereNull('model_no')->orWhere('model_no', '');
            })
            ->update(['model_uniqueness_key' => null]);

        // Within each business + branch, keep the first product's uniqueness key;
        // clear extras so the new unique index can be created cleanly.
        $seen = [];
        DB::table('products')
            ->whereNotNull('model_uniqueness_key')
            ->orderBy('id')
            ->chunkById(500, function ($products) use (&$seen) {
                foreach ($products as $product) {
                    $claim = $product->business_id.'|'.($product->branch_id ?? 'null').'|'.$product->model_uniqueness_key;

                    if (isset($seen[$claim])) {
                        DB::table('products')->where('id', $product->id)->update([
                            'model_uniqueness_key' => null,
                        ]);

                        continue;
                    }

                    $seen[$claim] = true;
                }
            });

        Schema::table('products', function (Blueprint $table) {
            $table->unique(
                ['business_id', 'branch_id', 'model_uniqueness_key'],
                'products_business_branch_model_guard_unique'
            );
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('products') || ! Schema::hasColumn('products', 'model_uniqueness_key')) {
            return;
        }

        $this->dropIndexIfExists('products', 'products_business_branch_model_guard_unique');

        // Restore previous business-wide guard (first product wins per model).
        $seen = [];
        DB::table('products')
            ->whereNotNull('model_no')
            ->orderBy('id')
            ->chunkById(500, function ($products) use (&$seen) {
                foreach ($products as $product) {
                    $normalized = Str::upper(trim((string) $product->model_no));
                    if ($normalized === '') {
                        DB::table('products')->where('id', $product->id)->update([
                            'model_uniqueness_key' => null,
                        ]);

                        continue;
                    }

                    $claim = $product->business_id.'|'.$normalized;
                    $key = hash('sha256', $normalized);

                    if (isset($seen[$claim])) {
                        DB::table('products')->where('id', $product->id)->update([
                            'model_uniqueness_key' => null,
                        ]);

                        continue;
                    }

                    DB::table('products')->where('id', $product->id)->update([
                        'model_uniqueness_key' => $key,
                    ]);
                    $seen[$claim] = true;
                }
            });

        Schema::table('products', function (Blueprint $table) {
            $table->unique(
                ['business_id', 'model_uniqueness_key'],
                'products_business_model_guard_unique'
            );
        });
    }

    protected function dropIndexIfExists(string $table, string $indexName): void
    {
        try {
            Schema::table($table, function (Blueprint $blueprint) use ($indexName) {
                $blueprint->dropUnique($indexName);
            });
        } catch (\Throwable) {
            // Index may already be absent.
        }
    }
};
