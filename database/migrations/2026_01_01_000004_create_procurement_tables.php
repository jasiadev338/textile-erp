<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('purchase_requisitions', function (Blueprint $t) {
            $t->id();
            $t->string('document_number', 30)->unique();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('factory_id')->constrained();
            $t->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $t->date('transaction_date');
            $t->date('required_date')->nullable();
            $t->string('status', 20)->default('draft');
            $t->text('remarks')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('purchase_requisition_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('purchase_requisition_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->decimal('quantity', 20, 6);
            $t->foreignId('unit_id')->constrained('units');
            $t->string('remarks')->nullable();
            $t->timestamps();
        });

        Schema::create('purchase_orders', function (Blueprint $t) {
            $t->id();
            $t->string('document_number', 30)->unique();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('factory_id')->constrained();
            $t->foreignId('supplier_id')->constrained();
            $t->foreignId('purchase_requisition_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('warehouse_id')->constrained();                // receiving warehouse
            $t->foreignId('currency_id')->nullable()->constrained();
            $t->decimal('exchange_rate', 14, 6)->default(1);
            $t->date('transaction_date');
            $t->date('expected_date')->nullable();
            $t->string('reference_number', 60)->nullable();
            // draft, submitted, approved, rejected, returned, partially_received, received, closed, cancelled
            $t->string('status', 25)->default('draft');
            $t->decimal('subtotal', 19, 4)->default(0);
            $t->decimal('tax_amount', 19, 4)->default(0);
            $t->decimal('total_amount', 19, 4)->default(0);
            $t->decimal('over_receipt_tolerance_pct', 6, 2)->default(0);
            $t->text('remarks')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['supplier_id', 'status']);
        });

        Schema::create('purchase_order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->string('description')->nullable();
            $t->decimal('quantity', 20, 6);
            $t->decimal('received_quantity', 20, 6)->default(0);
            $t->foreignId('unit_id')->constrained('units');
            $t->decimal('unit_price', 19, 4);
            $t->decimal('discount', 19, 4)->default(0);
            $t->decimal('tax_rate', 8, 4)->default(0);
            $t->decimal('tax_amount', 19, 4)->default(0);
            $t->decimal('line_total', 19, 4);
            $t->date('expected_date')->nullable();
            $t->timestamps();
        });

        Schema::create('goods_receipts', function (Blueprint $t) {
            $t->id();
            $t->string('document_number', 30)->unique();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('factory_id')->constrained();
            $t->foreignId('purchase_order_id')->constrained();
            $t->foreignId('supplier_id')->constrained();
            $t->foreignId('warehouse_id')->constrained();
            $t->date('transaction_date');
            $t->string('supplier_challan_no', 60)->nullable();
            // draft, posted, cancelled
            $t->string('status', 20)->default('draft');
            $t->text('remarks')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('posted_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('goods_receipt_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('goods_receipt_id')->constrained()->cascadeOnDelete();
            $t->foreignId('purchase_order_item_id')->constrained();
            $t->foreignId('product_id')->constrained();
            $t->decimal('received_quantity', 20, 6);
            $t->decimal('accepted_quantity', 20, 6);
            $t->decimal('rejected_quantity', 20, 6)->default(0);
            $t->foreignId('unit_id')->constrained('units');
            $t->decimal('unit_cost', 19, 4);
            $t->string('batch_number', 60)->nullable();      // supplier lot / generated
            $t->string('remarks')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['goods_receipt_items', 'goods_receipts', 'purchase_order_items', 'purchase_orders',
                  'purchase_requisition_items', 'purchase_requisitions'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
