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
    return is_array($data) ? $data : [];
}

function parse_date($text) {
    $d = DateTime::createFromFormat('Y-m-d', $text);
    if ($d) return $d->format('Y-m-d');
    $d = DateTime::createFromFormat('d/m/Y', $text);
    if ($d) return $d->format('Y-m-d');
    return false;
}
