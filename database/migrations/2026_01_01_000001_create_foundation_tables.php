<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('code', 20)->unique();
            $t->text('address')->nullable();
            $t->string('phone', 40)->nullable();
            $t->string('email')->nullable();
            $t->string('logo')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('code', 20);
            $t->text('address')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'code']);
        });

        Schema::create('factories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('code', 20);
            // composite, spinning, weaving, dyeing, finishing, garments
            $t->string('factory_type', 30)->default('composite');
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'code']);
        });

        Schema::create('departments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('code', 20);
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'code']);
        });

        Schema::create('designations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('department_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->timestamps();
        });

        Schema::create('warehouses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('factory_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('code', 20);
            // raw_material, yarn, greige, chemical, spare_parts, wip, finished, quarantine
            $t->string('warehouse_type', 30)->default('raw_material');
            $t->boolean('allow_negative_stock')->default(false);
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'code']);
        });

        Schema::create('warehouse_locations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $t->string('rack', 30)->nullable();
            $t->string('bin', 30)->nullable();
            $t->timestamps();
        });

        // users: extend Laravel's default table
        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('company_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $t->foreignId('factory_id')->nullable()->after('company_id')->constrained()->nullOnDelete();
            $t->foreignId('department_id')->nullable()->after('factory_id')->constrained()->nullOnDelete();
            $t->boolean('is_super_admin')->default(false)->after('password');
            $t->string('status', 20)->default('active')->after('is_super_admin');
            $t->softDeletes();
        });

        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('description')->nullable();
            $t->timestamps();
        });

        Schema::create('permissions', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();          // e.g. purchase.approve
            $t->string('module', 40)->index();
            $t->string('action', 40);
            $t->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $t->unique(['role_id', 'permission_id']);
        });

        Schema::create('user_roles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->unique(['user_id', 'role_id']);
        });

        Schema::create('user_permissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $t->boolean('granted')->default(true);
            $t->unique(['user_id', 'permission_id']);
        });

        // restrict a user to specific factories / warehouses
        Schema::create('user_factory_access', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('factory_id')->constrained()->cascadeOnDelete();
            $t->unique(['user_id', 'factory_id']);
        });

        Schema::create('user_warehouse_access', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $t->unique(['user_id', 'warehouse_id']);
        });

        Schema::create('currencies', function (Blueprint $t) {
            $t->id();
            $t->string('code', 3)->unique();
            $t->string('name');
            $t->string('symbol', 8)->nullable();
            $t->decimal('exchange_rate', 14, 6)->default(1);
            $t->boolean('is_base')->default(false);
            $t->timestamps();
        });

        Schema::create('units', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('abbreviation', 12)->unique();
            $t->timestamps();
        });

        Schema::create('unit_conversions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('from_unit_id')->constrained('units')->cascadeOnDelete();
            $t->foreignId('to_unit_id')->constrained('units')->cascadeOnDelete();
            $t->decimal('factor', 20, 8);
            $t->unique(['from_unit_id', 'to_unit_id']);
        });

        Schema::create('financial_years', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->string('name', 30);
            $t->date('start_date');
            $t->date('end_date');
            $t->boolean('is_closed')->default(false);
            $t->timestamps();
        });

        Schema::create('period_closings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->string('module', 30);               // inventory, accounting, payroll
            $t->date('closed_until');               // postings on/before this date are blocked
            $t->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('tax_rates', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->decimal('rate', 8, 4);
            $t->string('tax_type', 20)->default('vat');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('system_settings', function (Blueprint $t) {
            $t->id();
            $t->string('setting_key')->unique();
            $t->text('setting_value')->nullable();
            $t->timestamps();
        });

        Schema::create('document_sequences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->string('document_type', 40);        // PO, GRN, PR, ST, SA ...
            $t->string('prefix', 12);
            $t->unsignedBigInteger('next_number')->default(1);
            $t->unsignedTinyInteger('padding')->default(5);
            $t->boolean('reset_yearly')->default(true);
            $t->unsignedSmallInteger('year')->nullable();
            $t->timestamps();
            $t->unique(['company_id', 'document_type']);
        });

        Schema::create('login_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('email')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->boolean('successful')->default(true);
            $t->timestamp('logged_at')->useCurrent();
        });

        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 60);
            $t->string('module', 40)->nullable();
            $t->string('record_type')->nullable();
            $t->unsignedBigInteger('record_id')->nullable();
            $t->text('description')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['record_type', 'record_id']);
        });

        // immutable: no updated_at, no soft deletes
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('event', 20);                // created, updated, deleted
            $t->string('table_name', 80);
            $t->unsignedBigInteger('record_id');
            $t->json('old_values')->nullable();
            $t->json('new_values')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['table_name', 'record_id']);
        });

        Schema::create('document_status_histories', function (Blueprint $t) {
            $t->id();
            $t->string('document_type', 80);
            $t->unsignedBigInteger('document_id');
            $t->string('from_status', 30)->nullable();
            $t->string('to_status', 30);
            $t->text('remarks')->nullable();
            $t->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['document_type', 'document_id']);
        });

        Schema::create('file_attachments', function (Blueprint $t) {
            $t->id();
            $t->string('attachable_type');
            $t->unsignedBigInteger('attachable_id');
            $t->string('file_name');
            $t->string('file_path');
            $t->unsignedBigInteger('file_size')->default(0);
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['attachable_type', 'attachable_id']);
        });
    }

    public function down(): void
    {
        foreach ([
            'file_attachments', 'document_status_histories', 'audit_logs', 'activity_logs', 'login_histories',
            'document_sequences', 'system_settings', 'tax_rates', 'period_closings', 'financial_years',
            'unit_conversions', 'units', 'currencies', 'user_warehouse_access', 'user_factory_access',
            'user_permissions', 'user_roles', 'role_permissions', 'permissions', 'roles',
        ] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('company_id');
            $t->dropConstrainedForeignId('factory_id');
            $t->dropConstrainedForeignId('department_id');
            $t->dropColumn(['is_super_admin', 'status', 'deleted_at']);
        });
        foreach (['warehouse_locations', 'warehouses', 'designations', 'departments', 'factories', 'branches', 'companies'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
