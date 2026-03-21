<?php
function json_response($data, $status = 200) {
    header('Content-Type: application/json');
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function get_json_body() {
    $body = file_get_contents('php://input');
    if (empty($body)) {
        return [];
    }
    $data = json_decode($body, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        json_response(['success' => false, 'error' => 'Invalid JSON body'], 400);
    }
    return is_array($data) ? $data : [];
}

function parse_date($text) {
    $d = DateTime::createFromFormat('Y-m-d', $text);
    if ($d && $d->format('Y-m-d') === $text) return $d->format('Y-m-d');
    $d = DateTime::createFromFormat('d/m/Y', $text);
    if ($d) return $d->format('Y-m-d');
    return false;
}

// Issue #17: Security headers
function send_security_headers() {
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('X-XSS-Protection: 1; mode=block');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net; font-src 'self' https://fonts.gstatic.com; img-src 'self' data:; connect-src 'self' https://cdn.jsdelivr.net;");
}
