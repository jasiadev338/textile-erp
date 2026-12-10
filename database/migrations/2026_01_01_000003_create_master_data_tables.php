<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('product_categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('parent_id')->nullable()->constrained('product_categories')->nullOnDelete();
            $t->string('name');
            $t->string('code', 20);
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'code']);
        });

        Schema::create('colors', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('color_code', 20)->nullable();
            $t->timestamps();
        });

        Schema::create('sizes', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('code', 10)->nullable();
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->string('sku', 40);
            $t->string('name');
            $t->foreignId('category_id')->nullable()->constrained('product_categories')->nullOnDelete();
            // raw_cotton, yarn, greige_fabric, dyed_fabric, finished_fabric, chemical, dye, spare_part, garment, other
            $t->string('product_type', 30)->default('other');
            $t->foreignId('unit_id')->constrained('units');
            $t->boolean('is_batch_tracked')->default(true);
            $t->boolean('is_active')->default(true);
            $t->decimal('standard_cost', 19, 4)->default(0);
            $t->decimal('reorder_level', 20, 6)->default(0);
            $t->decimal('min_stock', 20, 6)->default(0);
            $t->string('barcode', 60)->nullable()->index();
            $t->text('description')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'sku']);
        });

        // Flexible textile attributes: count, ply, denier, GSM, width, construction ...
        Schema::create('product_specifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('attribute', 60);
            $t->string('value');
            $t->timestamps();
        });

        Schema::create('product_variants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('color_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('size_id')->nullable()->constrained()->nullOnDelete();
            $t->string('variant_sku', 50)->nullable();
            $t->timestamps();
        });

        Schema::create('compositions', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->timestamps();
        });

        Schema::create('product_compositions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('composition_id')->constrained()->cascadeOnDelete();
            $t->decimal('percentage', 5, 2);
        });

        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->string('supplier_code', 30);
            $t->string('supplier_name');
            $t->string('supplier_type', 30)->default('local');   // local, import
            $t->string('contact_person')->nullable();
            $t->string('phone', 40)->nullable();
            $t->string('email')->nullable();
            $t->text('address')->nullable();
            $t->string('country', 60)->nullable();
            $t->string('tax_registration_number', 60)->nullable();
            $t->decimal('credit_limit', 19, 4)->default(0);
            $t->unsignedSmallInteger('payment_term_days')->default(0);
            $t->string('status', 20)->default('active');          // active, inactive, blacklisted
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'supplier_code']);
        });

        Schema::create('supplier_contacts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('phone', 40)->nullable();
            $t->string('email')->nullable();
            $t->string('designation')->nullable();
            $t->timestamps();
        });

        Schema::create('supplier_bank_accounts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $t->string('bank_name');
            $t->string('account_name');
            $t->string('account_number', 60);
            $t->string('swift_code', 20)->nullable();
            $t->timestamps();
        });

        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->string('customer_code', 30);
            $t->string('customer_name');
            $t->string('contact_person')->nullable();
            $t->string('phone', 40)->nullable();
            $t->string('email')->nullable();
            $t->text('address')->nullable();
            $t->string('country', 60)->nullable();
            $t->decimal('credit_limit', 19, 4)->default(0);
            $t->string('status', 20)->default('active');
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'customer_code']);
        });
    }

    public function down(): void
    {
        foreach (['customers', 'supplier_bank_accounts', 'supplier_contacts', 'suppliers', 'product_compositions',
                  'compositions', 'product_variants', 'product_specifications', 'products', 'sizes', 'colors',
                  'product_categories'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
