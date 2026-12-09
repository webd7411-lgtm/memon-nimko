<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add performance indexes safely (idempotent, skips missing tables/columns or TEXT/BLOB columns).
     */
    public function up(): void
    {
        $indexes = [
            'stocks' => [
                'idx_stocks_branch_wh_prod' => ['branch_id', 'warehouse_id', 'product_id'],
                'idx_stocks_prod_variant'   => ['product_id', 'variant_id'],
                'idx_stocks_variant'        => ['variant_id'],
            ],
            'sales' => [
                'idx_sales_branch_created'  => ['branch_id', 'created_at'],
                'idx_sales_created'         => ['created_at'],
                'idx_sales_user_id'         => ['user_id'],
                'idx_sales_invoice_no'      => ['invoice_no'],
            ],
            'sales_returns' => [
                'idx_sales_ret_branch_created' => ['branch_id', 'created_at'],
                'idx_sales_ret_created'        => ['created_at'],
                'idx_sales_ret_sale_id'        => ['sale_id'],
            ],
            'purchases' => [
                'idx_purchases_branch_date'    => ['branch_id', 'purchase_date'],
                'idx_purchases_created'        => ['created_at'],
                'idx_purchases_vendor'         => ['vendor_id'],
            ],
            'purchase_items' => [
                'idx_purchase_items_prod_var'  => ['product_id', 'variant_id'],
                'idx_purchase_items_purchase'  => ['purchase_id'],
            ],
            'purchase_returns' => [
                'idx_purchase_ret_branch_date' => ['branch_id', 'return_date'],
            ],
            'raw_material_purchases' => [
                'idx_rm_purchases_branch_date' => ['branch_id', 'date'],
                'idx_rm_purchases_vendor'      => ['vendor_id'],
            ],
            'expense_vouchers' => [
                'idx_exp_vouchers_branch_created' => ['branch_id', 'created_at'],
                'idx_exp_vouchers_party'          => ['party_id'],
            ],
            'production_entry_items' => [
                'idx_prod_items_prod_var' => ['product_id', 'variant_id'],
            ],
            'stock_transfers' => [
                'idx_stock_transfers_status_to' => ['status', 'to_branch_id'],
            ],
            'distributor_orders' => [
                'idx_dist_orders_status' => ['status'],
            ],
            'distributor_payments' => [
                'idx_dist_payments_status' => ['status'],
            ],
            'customers' => [
                'idx_customers_branch'   => ['branch_id'],
                'idx_customers_category' => ['customer_category'],
            ],
            'products' => [
                'idx_products_category'     => ['category_id'],
                'idx_products_sub_category' => ['sub_category_id'],
                'idx_products_item_code'    => ['item_code'],
            ],
            'product_variants' => [
                'idx_prod_variants_product' => ['product_id'],
            ],
            'customer_ledgers' => [
                'idx_cust_ledgers_customer' => ['customer_id'],
                'idx_cust_ledgers_created'  => ['created_at'],
            ],
            'vendor_ledgers' => [
                'idx_vend_ledgers_vendor'  => ['vendor_id'],
                'idx_vend_ledgers_created' => ['created_at'],
            ],
        ];

        foreach ($indexes as $table => $tableIndexes) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            foreach ($tableIndexes as $indexName => $columns) {
                $this->addIndexIfSafe($table, $columns, $indexName);
            }
        }
    }

    private function addIndexIfSafe(string $table, array $columns, string $indexName): void
    {
        try {
            $existing = DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]);
            if (!empty($existing)) {
                return;
            }

            foreach ($columns as $col) {
                if (!Schema::hasColumn($table, $col)) {
                    return;
                }
                $colType = Schema::getColumnType($table, $col);
                if (in_array(strtolower($colType), ['text', 'mediumtext', 'longtext', 'blob', 'json'], true)) {
                    return;
                }
            }

            Schema::table($table, function (Blueprint $t) use ($columns, $indexName) {
                $t->index($columns, $indexName);
            });
        } catch (\Throwable $e) {
            // Skip if index already exists under another name or column type is incompatible
        }
    }

    public function down(): void
    {
        // Non-destructive: leave performance indexes in place on rollback
    }
};
