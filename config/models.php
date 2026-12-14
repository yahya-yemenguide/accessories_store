<?php

return [
    '*' => [
        // Reliese writes Eloquent models here. Generated base classes may be
        // refreshed; keep application-specific logic in the extending models.
        'path' => app_path('Models'),
        'namespace' => 'App\Models',
        'parent' => Illuminate\Database\Eloquent\Model::class,
        'use' => [],

        // Use the default connection in each environment, not a hard-coded DB.
        'connection' => false,
        'timestamps' => true,
        'soft_deletes' => true,
        'date_format' => 'Y-m-d H:i:s',
        'per_page' => 15,

        'base_files' => true,
        'snake_attributes' => true,
        'indent_with_space' => 4,
        'qualified_tables' => false,

        'hidden' => [
            '*secret*', '*password', '*token',
        ],
        'guarded' => [],
        'casts' => [
            '*_json' => 'json',
        ],

        // Preserve the original Authenticatable User model and skip Laravel's
        // internal infrastructure tables. No database tables are deleted.
        'except' => [
            'users',
            'migrations',
            'sessions',
            'cache',
            'cache_locks',
            'jobs',
            'job_batches',
            'failed_jobs',
            'password_resets',
            'password_reset_tokens',
            'personal_access_tokens',
        ],
        'only' => [],
        'table_prefix' => '',
        'lower_table_name_first' => false,
        'model_names' => [],

        // Distinguish relations that use different foreign keys to one table.
        'relation_name_strategy' => 'foreign_key',
        'with_property_constants' => false,
        'with_column_list' => false,
        'pluralize' => true,
        'override_pluralize_for' => [],
        'hidden_in_base_files' => false,
        'fillable_in_base_files' => false,
        'enable_return_types' => false,
    ],
];
