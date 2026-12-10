<?php

use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\StockAdjustment;

return [

    'audit' => env('ERP_AUDIT', true),

    // Node.js Socket.IO service. Leave URL empty to disable broadcasting.
    'realtime' => [
        'url'    => env('ERP_REALTIME_URL', ''),
        'secret' => env('ERP_REALTIME_SECRET', ''),
    ],

    // Segregation of duties: nobody approves what they submitted.
    'allow_self_approval' => env('ERP_ALLOW_SELF_APPROVAL', false),

    // document_type => model class, used by the approval engine
    'approvable' => [
        'purchase_requisition' => PurchaseRequisition::class,
        'purchase_order'       => PurchaseOrder::class,
        'stock_adjustment'     => StockAdjustment::class,
    ],

    // module => [actions]. Seeded into `permissions` as "module.action".
    'permissions' => [
        'administration' => ['view', 'manage'],
        'masterdata'     => ['view', 'create', 'edit', 'delete'],
        'purchase'       => ['view', 'create', 'edit', 'submit', 'approve', 'reject', 'cancel', 'receive'],
        'inventory'      => ['view', 'receive', 'issue', 'transfer', 'adjust', 'approve_adjustment'],
        'approvals'      => ['view'],
        'audit'          => ['view'],
    ],

    // Starter roles from the blueprint (Stage 1/2). "*" = every action of a module.
    'roles' => [
        'Company Admin'     => ['administration.*', 'masterdata.*', 'purchase.*', 'inventory.*', 'approvals.*', 'audit.*'],
        'Managing Director' => ['purchase.view', 'purchase.approve', 'purchase.reject', 'inventory.view', 'approvals.view', 'audit.view'],
        'Purchase Manager'  => ['masterdata.view', 'masterdata.create', 'masterdata.edit', 'purchase.*', 'inventory.view', 'approvals.view'],
        'Purchase Officer'  => ['masterdata.view', 'purchase.view', 'purchase.create', 'purchase.edit', 'purchase.submit', 'inventory.view'],
        'Store Manager'     => ['masterdata.view', 'purchase.view', 'purchase.receive', 'inventory.*', 'approvals.view'],
        'Store Officer'     => ['masterdata.view', 'purchase.view', 'purchase.receive', 'inventory.view', 'inventory.receive', 'inventory.issue', 'inventory.transfer', 'inventory.adjust'],
        'Auditor'           => ['masterdata.view', 'purchase.view', 'inventory.view', 'audit.view'],
    ],
];
