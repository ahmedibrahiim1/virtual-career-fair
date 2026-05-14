<?php
// ============================================================
// Application Configuration
// ============================================================

define('APP_NAME',    'Virtual Career Fair');
define('APP_VERSION', '1.0.0');
define('BASE_URL',    'http://localhost:8888/public');
defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__));
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('UPLOAD_PATH', PUBLIC_PATH . '/uploads');

// Session config
define('SESSION_LIFETIME', 3600); // 1 hour

// Pagination
define('ITEMS_PER_PAGE', 10);

// Queue defaults
define('DEFAULT_CHAT_MINUTES', 10);
define('EXTENSION_MINUTES',     5);
define('WARN_BEFORE_SECONDS',  60);

// File upload limits (bytes)
define('MAX_RESUME_SIZE',    5 * 1024 * 1024);  // 5 MB
define('MAX_PORTFOLIO_SIZE', 10 * 1024 * 1024); // 10 MB
define('ALLOWED_RESUME_TYPES', ['application/pdf']);
define('ALLOWED_PORTFOLIO_TYPES', ['application/pdf', 'image/jpeg', 'image/png']);

// Sponsorship tier features
define('TIER_FEATURES', [
    'gold'   => ['max_recruiters' => 10, 'queue_capacity' => 50, 'priority_slots' => 5,  'analytics' => true,  'handouts' => true],
    'silver' => ['max_recruiters' => 5,  'queue_capacity' => 30, 'priority_slots' => 3,  'analytics' => true,  'handouts' => true],
    'bronze' => ['max_recruiters' => 2,  'queue_capacity' => 15, 'priority_slots' => 1,  'analytics' => false, 'handouts' => true],
    'none'   => ['max_recruiters' => 1,  'queue_capacity' => 10, 'priority_slots' => 0,  'analytics' => false, 'handouts' => false],
]);
