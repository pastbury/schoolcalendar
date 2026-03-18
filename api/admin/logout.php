<?php
require_once __DIR__ . '/../../includes/helpers.php';
session_start();
session_unset();
session_destroy();
json_response(['success' => true]);