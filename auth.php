<?php
// auth.php

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once 'db.php';

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if (!$data || !isset($data['action'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request.'
    ]);
    exit;
}

$action = $data['action'];

switch ($action) {
    case 'register':
        registerUser($conn, $data);
        break;

    case 'login':
        loginUser($conn, $data);
        break;

    case 'getUsers':
        getUsers($conn);
        break;

    default:
        echo json_encode([
            'success' => false,
            'message' => 'Unknown action.'
        ]);
        break;
}

function registerUser($conn, $data) {
    $username = isset($data['username']) ? trim($data['username']) : '';
    $password = isset($data['password']) ? $data['password'] : '';

    if ($username === '' || $password === '') {
        echo json_encode([
            'success' => false,
            'message' => 'Username and password are required.'
        ]);
        return;
    }

    if (strlen($password) < 4) {
        echo json_encode([
            'success' => false,
            'message' => 'Password must be at least 4 characters.'
        ]);
        return;
    }

    $checkQuery = "SELECT id FROM users WHERE username = $1";
    $checkResult = pg_query_params($conn, $checkQuery, [$username]);

    if (!$checkResult) {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to check existing user.'
        ]);
        return;
    }

    if (pg_num_rows($checkResult) > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Username already exists.'
        ]);
        return;
    }

    // Plain text to match your current seed/setup style.
    // In production, use password_hash().
    $insertQuery = "INSERT INTO users (username, password) VALUES ($1, $2)";
    $insertResult = pg_query_params($conn, $insertQuery, [$username, $password]);

    if ($insertResult) {
        echo json_encode([
            'success' => true,
            'message' => 'Registration successful.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to register user.'
        ]);
    }
}

function loginUser($conn, $data) {
    $username = isset($data['username']) ? trim($data['username']) : '';
    $password = isset($data['password']) ? $data['password'] : '';

    if ($username === '' || $password === '') {
        echo json_encode([
            'success' => false,
            'message' => 'Username and password are required.'
        ]);
        return;
    }

    $query = "SELECT id, username, password FROM users WHERE username = $1 LIMIT 1";
    $result = pg_query_params($conn, $query, [$username]);

    if (!$result) {
        echo json_encode([
            'success' => false,
            'message' => 'Login query failed.'
        ]);
        return;
    }

    if (pg_num_rows($result) === 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid username or password.'
        ]);
        return;
    }

    $user = pg_fetch_assoc($result);

    // Plain text compare to match your current setup.
    if ($user['password'] !== $password) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid username or password.'
        ]);
        return;
    }

    echo json_encode([
        'success' => true,
        'message' => 'Login successful.',
        'username' => $user['username']
    ]);
}

function getUsers($conn) {
    $query = "SELECT username FROM users ORDER BY username ASC";
    $result = pg_query($conn, $query);

    if (!$result) {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to fetch users.'
        ]);
        return;
    }

    $users = [];
    while ($row = pg_fetch_assoc($result)) {
        $users[] = $row['username'];
    }

    echo json_encode([
        'success' => true,
        'users' => $users
    ]);
}
?>