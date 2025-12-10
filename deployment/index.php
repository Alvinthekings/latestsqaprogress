<?php
// Redirect to public directory if accessed from root
if (!file_exists(__DIR__ . '/public/index.php')) {
    http_response_code(404);
    exit('Application not found.');
}

// Include the main application
require_once __DIR__ . '/public/index.php';
