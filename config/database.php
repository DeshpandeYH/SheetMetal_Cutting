<?php

/**
 * Database Configuration
 * 
 * Configure your MS SQL Server connection settings here.
 * You can also use environment variables for security.
 */

return [
    'host' => getenv('DB_HOST') ?: 'localhost\\SQLEXPRESS',
    'database' => getenv('DB_NAME') ?: 'SheetMetalOptimization',
    'username' => getenv('DB_USER') ?: 'sa',
    'password' => getenv('DB_PASS') ?: 'LineAnalytics@2025',
    
    // Connection options
    'options' => [
        'charset' => 'utf8',
        'timeout' => 30,
    ]
];
