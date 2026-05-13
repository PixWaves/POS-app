<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $firstBranch = DB::table('branches')->orderBy('id')->first();

        if (!$firstBranch) {
            return;
        }

        DB::statement("
            INSERT INTO product_branch_stocks (
                business_id,
                product_id,
                branch_id,
                branch_code_snapshot,
                opening_qty,
                opening_value,
                inward_qty,
                outward_qty,
                closing_qty,
                closing_value,
                display_qty,
                spares_qty,
                created_at,
                updated_at
            )
            SELECT
                p.business_id,
                p.id,
                {$firstBranch->id},
                " . DB::getPdo()->quote($firstBranch->code ?? '') . ",
                COALESCE(p.opening_stock, 0),
                COALESCE(p.opening_stock, 0) * COALESCE(p.purchase_price, 0),
                0,
                0,
                COALESCE(p.current_stock, 0),
                COALESCE(p.current_stock, 0) * COALESCE(p.purchase_price, 0),
                0,
                0,
                NOW(),
                NOW()
            FROM products p
            WHERE NOT EXISTS (
                SELECT 1
                FROM product_branch_stocks s
                WHERE s.product_id = p.id AND s.branch_id = {$firstBranch->id}
            )
        ");

        DB::statement("
            INSERT INTO stock_movements (
                business_id,
                product_id,
                branch_id,
                movement_date,
                movement_at,
                movement_type,
                qty,
                balance_qty,
                unit_cost,
                amount,
                reference_type,
                reference_id,
                notes,
                created_by,
                performed_by,
                created_at,
                updated_at
            )
            SELECT
                p.business_id,
                p.id,
                {$firstBranch->id},
                CURDATE(),
                NOW(),
                'opening',
                COALESCE(p.current_stock, 0),
                COALESCE(p.current_stock, 0),
                COALESCE(p.purchase_price, 0),
                COALESCE(p.current_stock, 0) * COALESCE(p.purchase_price, 0),
                'backfill',
                p.id,
                'Opening stock backfilled from products table',
                p.created_by,
                p.created_by,
                NOW(),
                NOW()
            FROM products p
            WHERE COALESCE(p.current_stock, 0) > 0
        ");
    }

    public function down(): void
    {
        //
    }
};
