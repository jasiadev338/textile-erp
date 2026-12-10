<?php

/**
 * Config-driven CRUD for master data. Adding a new master (e.g. machines, shade cards in
 * later stages) is just a new entry here plus a model.
 *
 * field types: text, number, textarea, select, checkbox, date
 * options: array of [value => label] or a source key: units|categories|factories|departments|product_types|factory_types|warehouse_types
 */
return [

    'products' => [
        'title' => 'Products & Materials', 'model' => \App\Models\Product::class, 'company' => true, 'unique' => 'sku',
        'columns' => ['sku' => 'SKU', 'name' => 'Name', 'product_type' => 'Type', 'standard_cost' => 'Std cost', 'reorder_level' => 'Reorder'],
        'search' => ['sku', 'name'],
        'fields' => [
            ['sku', 'SKU', 'text', 'required|max:40'],
            ['name', 'Name', 'text', 'required|max:255'],
            ['product_type', 'Product type', 'select', 'required', 'product_types'],
            ['category_id', 'Category', 'select', 'nullable|exists:product_categories,id', 'categories'],
            ['unit_id', 'Base unit', 'select', 'required|exists:units,id', 'units'],
            ['standard_cost', 'Standard cost', 'number', 'nullable|numeric|min:0'],
            ['reorder_level', 'Reorder level', 'number', 'nullable|numeric|min:0'],
            ['min_stock', 'Minimum stock', 'number', 'nullable|numeric|min:0'],
            ['barcode', 'Barcode', 'text', 'nullable|max:60'],
            ['is_batch_tracked', 'Track batches / lots / rolls', 'checkbox', 'boolean'],
            ['is_active', 'Active', 'checkbox', 'boolean'],
            ['description', 'Description', 'textarea', 'nullable'],
        ],
        'defaults' => ['is_batch_tracked' => true, 'is_active' => true, 'standard_cost' => 0, 'reorder_level' => 0, 'min_stock' => 0],
    ],

    'suppliers' => [
        'title' => 'Suppliers', 'model' => \App\Models\Supplier::class, 'company' => true, 'unique' => 'supplier_code',
        'columns' => ['supplier_code' => 'Code', 'supplier_name' => 'Name', 'phone' => 'Phone', 'country' => 'Country', 'status' => 'Status'],
        'search' => ['supplier_code', 'supplier_name'],
        'fields' => [
            ['supplier_code', 'Code', 'text', 'required|max:30'],
            ['supplier_name', 'Name', 'text', 'required|max:255'],
            ['supplier_type', 'Type', 'select', 'required', ['local' => 'Local', 'import' => 'Import']],
            ['contact_person', 'Contact person', 'text', 'nullable|max:255'],
            ['phone', 'Phone', 'text', 'nullable|max:40'],
            ['email', 'Email', 'text', 'nullable|email'],
            ['country', 'Country', 'text', 'nullable|max:60'],
            ['tax_registration_number', 'Tax / VAT reg. no.', 'text', 'nullable|max:60'],
            ['credit_limit', 'Credit limit', 'number', 'nullable|numeric|min:0'],
            ['payment_term_days', 'Payment term (days)', 'number', 'nullable|integer|min:0'],
            ['status', 'Status', 'select', 'required', ['active' => 'Active', 'inactive' => 'Inactive', 'blacklisted' => 'Blacklisted']],
            ['address', 'Address', 'textarea', 'nullable'],
        ],
        'defaults' => ['supplier_type' => 'local', 'status' => 'active', 'credit_limit' => 0, 'payment_term_days' => 0],
    ],

    'customers' => [
        'title' => 'Customers', 'model' => \App\Models\Customer::class, 'company' => true, 'unique' => 'customer_code',
        'columns' => ['customer_code' => 'Code', 'customer_name' => 'Name', 'phone' => 'Phone', 'country' => 'Country', 'status' => 'Status'],
        'search' => ['customer_code', 'customer_name'],
        'fields' => [
            ['customer_code', 'Code', 'text', 'required|max:30'],
            ['customer_name', 'Name', 'text', 'required|max:255'],
            ['contact_person', 'Contact person', 'text', 'nullable|max:255'],
            ['phone', 'Phone', 'text', 'nullable|max:40'],
            ['email', 'Email', 'text', 'nullable|email'],
            ['country', 'Country', 'text', 'nullable|max:60'],
            ['credit_limit', 'Credit limit', 'number', 'nullable|numeric|min:0'],
            ['status', 'Status', 'select', 'required', ['active' => 'Active', 'inactive' => 'Inactive']],
            ['address', 'Address', 'textarea', 'nullable'],
        ],
        'defaults' => ['status' => 'active', 'credit_limit' => 0],
    ],

    'warehouses' => [
        'title' => 'Warehouses', 'model' => \App\Models\Warehouse::class, 'company' => true, 'unique' => 'code',
        'columns' => ['code' => 'Code', 'name' => 'Name', 'warehouse_type' => 'Type'],
        'search' => ['code', 'name'],
        'fields' => [
            ['code', 'Code', 'text', 'required|max:20'],
            ['name', 'Name', 'text', 'required|max:255'],
            ['factory_id', 'Factory', 'select', 'required|exists:factories,id', 'factories'],
            ['warehouse_type', 'Type', 'select', 'required', 'warehouse_types'],
            ['allow_negative_stock', 'Allow negative stock', 'checkbox', 'boolean'],
        ],
        'defaults' => ['warehouse_type' => 'raw_material', 'allow_negative_stock' => false],
    ],

    'factories' => [
        'title' => 'Factories', 'model' => \App\Models\Factory::class, 'company' => true, 'unique' => 'code',
        'columns' => ['code' => 'Code', 'name' => 'Name', 'factory_type' => 'Type'],
        'search' => ['code', 'name'],
        'fields' => [
            ['code', 'Code', 'text', 'required|max:20'],
            ['name', 'Name', 'text', 'required|max:255'],
            ['factory_type', 'Type', 'select', 'required', 'factory_types'],
        ],
        'defaults' => ['factory_type' => 'composite'],
        'permission' => 'administration',
    ],

    'departments' => [
        'title' => 'Departments', 'model' => \App\Models\Department::class, 'company' => true, 'unique' => 'code',
        'columns' => ['code' => 'Code', 'name' => 'Name'],
        'search' => ['code', 'name'],
        'fields' => [
            ['code', 'Code', 'text', 'required|max:20'],
            ['name', 'Name', 'text', 'required|max:255'],
        ],
        'permission' => 'administration',
    ],

    'categories' => [
        'title' => 'Product Categories', 'model' => \App\Models\ProductCategory::class, 'company' => true, 'unique' => 'code',
        'columns' => ['code' => 'Code', 'name' => 'Name'],
        'search' => ['code', 'name'],
        'fields' => [
            ['code', 'Code', 'text', 'required|max:20'],
            ['name', 'Name', 'text', 'required|max:255'],
            ['parent_id', 'Parent category', 'select', 'nullable|exists:product_categories,id', 'categories'],
        ],
    ],

    'units' => [
        'title' => 'Units of Measure', 'model' => \App\Models\Unit::class, 'company' => false, 'unique' => 'abbreviation',
        'columns' => ['abbreviation' => 'Abbr.', 'name' => 'Name'],
        'search' => ['abbreviation', 'name'],
        'fields' => [
            ['abbreviation', 'Abbreviation', 'text', 'required|max:12'],
            ['name', 'Name', 'text', 'required|max:100'],
        ],
    ],

    'colors' => [
        'title' => 'Colors / Shades', 'model' => \App\Models\Color::class, 'company' => false,
        'columns' => ['name' => 'Name', 'color_code' => 'Code'],
        'search' => ['name', 'color_code'],
        'fields' => [
            ['name', 'Name', 'text', 'required|max:100'],
            ['color_code', 'Shade code', 'text', 'nullable|max:20'],
        ],
    ],

    'sizes' => [
        'title' => 'Sizes', 'model' => \App\Models\Size::class, 'company' => false,
        'columns' => ['name' => 'Name', 'code' => 'Code'],
        'search' => ['name', 'code'],
        'fields' => [
            ['name', 'Name', 'text', 'required|max:100'],
            ['code', 'Code', 'text', 'nullable|max:10'],
        ],
    ],
];
