<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reusable approval engine. Rules are data, not controller logic.
 * A definition targets a document_type (e.g. purchase_order) and holds ordered steps;
 * each step can have an amount threshold so bigger POs need extra approvers.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('workflow_definitions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->string('document_type', 60);          // purchase_requisition, purchase_order, stock_adjustment ...
            $t->string('name');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('workflow_steps', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workflow_definition_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('step_order');
            $t->string('name');
            $t->foreignId('role_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // step only applies when document amount >= min_amount (null = always)
            $t->decimal('min_amount', 19, 4)->nullable();
            $t->timestamps();
        });

        Schema::create('workflow_instances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workflow_definition_id')->nullable()->constrained()->nullOnDelete();
            $t->string('document_type', 60);
            $t->unsignedBigInteger('document_id');
            $t->decimal('amount', 19, 4)->default(0);
            $t->unsignedSmallInteger('current_step_order')->nullable();
            // pending, approved, rejected, returned
            $t->string('status', 20)->default('pending');
            $t->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['document_type', 'document_id']);
        });

        Schema::create('workflow_approvals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workflow_instance_id')->constrained()->cascadeOnDelete();
            $t->foreignId('workflow_step_id')->constrained()->cascadeOnDelete();
            $t->string('status', 20)->default('pending');   // pending, approved, rejected, returned
            $t->foreignId('acted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('remarks')->nullable();
            $t->timestamp('acted_at')->nullable();
            $t->timestamps();
        });

        Schema::create('workflow_delegations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('from_user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('to_user_id')->constrained('users')->cascadeOnDelete();
            $t->date('start_date');
            $t->date('end_date');
            $t->timestamps();
        });

        Schema::create('notifications_log', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->text('body')->nullable();
            $t->string('link')->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['notifications_log', 'workflow_delegations', 'workflow_approvals', 'workflow_instances', 'workflow_steps', 'workflow_definitions'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
