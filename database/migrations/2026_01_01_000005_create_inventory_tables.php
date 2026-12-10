<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('inventory_batches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->string('batch_number', 60);
            $t->boolean('is_default')->default(false);      // used for non batch-tracked products
            $t->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $t->date('manufactured_on')->nullable();
            $t->date('expires_on')->nullable();
            // available, quarantine, rejected
            $t->string('quality_status', 20)->default('available');
            $t->timestamps();
            $t->unique(['product_id', 'batch_number']);
        });

        // Parent/child genealogy: cotton lot -> yarn lot -> beam -> greige roll -> dye batch -> finished roll
        Schema::create('batch_genealogy', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_batch_id')->constrained('inventory_batches')->cascadeOnDelete();
            $t->foreignId('child_batch_id')->constrained('inventory_batches')->cascadeOnDelete();
            $t->decimal('quantity_used', 20, 6)->default(0);
            $t->string('reference_type', 60)->nullable();
            $t->unsignedBigInteger('reference_id')->nullable();
            $t->timestamps();
            $t->index('child_batch_id');
            $t->index('parent_batch_id');
        });

        Schema::create('stock_balances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('warehouse_id')->constrained();
            $t->foreignId('product_id')->constrained();
            $t->foreignId('batch_id')->constrained('inventory_batches');
            $t->decimal('quantity_on_hand', 20, 6)->default(0);
            $t->decimal('quantity_reserved', 20, 6)->default(0);
            $t->decimal('avg_cost', 19, 4)->default(0);       // weighted average
            $t->timestamp('updated_at')->nullable();
            $t->unique(['warehouse_id', 'product_id', 'batch_id']);
            $t->index('product_id');
        });

        // Immutable ledger. Corrections are new reversing rows, never edits.
        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->string('transaction_number', 40)->index();
            // GRN, ISSUE, RETURN, TRANSFER_OUT, TRANSFER_IN, ADJUST, PROD_CONSUME, PROD_OUTPUT, SALE, REVERSAL
            $t->string('transaction_type', 20);
            $t->string('reference_type', 80)->nullable();
            $t->unsignedBigInteger('reference_id')->nullable();
            $t->foreignId('company_id')->constrained();
            $t->foreignId('warehouse_id')->constrained();
            $t->foreignId('location_id')->nullable()->constrained('warehouse_locations')->nullOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->foreignId('batch_id')->constrained('inventory_batches');
            $t->decimal('quantity_in', 20, 6)->default(0);
            $t->decimal('quantity_out', 20, 6)->default(0);
            $t->foreignId('unit_id')->constrained('units');
            $t->decimal('unit_cost', 19, 4)->default(0);
            $t->decimal('total_value', 19, 4)->default(0);
            $t->date('transaction_date');
            $t->unsignedBigInteger('reverses_movement_id')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('posted_at')->useCurrent();
            $t->index(['product_id', 'warehouse_id', 'transaction_date']);
            $t->index(['reference_type', 'reference_id']);
        });

        Schema::create('stock_transfers', function (Blueprint $t) {
            $t->id();
            $t->string('document_number', 30)->unique();
            $t->foreignId('company_id')->constrained();
            $t->foreignId('from_warehouse_id')->constrained('warehouses');
            $t->foreignId('to_warehouse_id')->constrained('warehouses');
            $t->date('transaction_date');
            $t->string('status', 20)->default('draft');      // draft, posted, cancelled
            $t->text('remarks')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('posted_at')->nullable();
            $t->timestamps();
        });

        Schema::create('stock_transfer_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stock_transfer_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->foreignId('batch_id')->constrained('inventory_batches');
            $t->decimal('quantity', 20, 6);
            $t->foreignId('unit_id')->constrained('units');
            $t->timestamps();
        });

        Schema::create('stock_adjustments', function (Blueprint $t) {
            $t->id();
            $t->string('document_number', 30)->unique();
            $t->foreignId('company_id')->constrained();
            $t->foreignId('warehouse_id')->constrained();
            $t->date('transaction_date');
            $t->string('reason', 120);
            // draft, submitted, approved, rejected, posted, cancelled
            $t->string('status', 20)->default('draft');
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->timestamp('posted_at')->nullable();
            $t->timestamps();
        });

        Schema::create('stock_adjustment_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stock_adjustment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->foreignId('batch_id')->constrained('inventory_batches');
            $t->decimal('system_quantity', 20, 6)->default(0);
            $t->decimal('counted_quantity', 20, 6)->default(0);
            $t->decimal('difference', 20, 6)->default(0);    // counted - system
            $t->decimal('unit_cost', 19, 4)->default(0);
            $t->foreignId('unit_id')->constrained('units');
            $t->timestamps();
        });

        Schema::create('material_issues', function (Blueprint $t) {
            $t->id();
            $t->string('document_number', 30)->unique();
            $t->foreignId('company_id')->constrained();
            $t->foreignId('warehouse_id')->constrained();
            $t->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $t->string('reference_type', 80)->nullable();    // e.g. production_order (Stage 3)
            $t->unsignedBigInteger('reference_id')->nullable();
            $t->date('transaction_date');
            $t->string('status', 20)->default('draft');      // draft, posted, cancelled
            $t->text('remarks')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('posted_at')->nullable();
            $t->timestamps();
        });

        Schema::create('material_issue_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('material_issue_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->foreignId('batch_id')->constrained('inventory_batches');
            $t->decimal('quantity', 20, 6);
            $t->foreignId('unit_id')->constrained('units');
            $t->timestamps();
        });

        Schema::create('stock_reservations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('warehouse_id')->constrained();
            $t->foreignId('product_id')->constrained();
            $t->foreignId('batch_id')->constrained('inventory_batches');
            $t->decimal('quantity', 20, 6);
            $t->string('reference_type', 80);
            $t->unsignedBigInteger('reference_id');
            $t->string('status', 20)->default('active');     // active, released, consumed
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['stock_reservations', 'material_issue_items', 'material_issues', 'stock_adjustment_items',
                  'stock_adjustments', 'stock_transfer_items', 'stock_transfers', 'stock_movements',
                  'stock_balances', 'batch_genealogy', 'inventory_batches'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
