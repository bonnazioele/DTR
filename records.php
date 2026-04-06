<?php
// records.php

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
    case 'getRecords':
        getRecords($conn, $data);
        break;

    case 'saveRecord':
        saveRecord($conn, $data);
        break;

    case 'deleteRecord':
        deleteRecord($conn, $data);
        break;

    case 'getTargetHours':
        getTargetHours($conn, $data);
        break;

    case 'saveTargetHours':
        saveTargetHours($conn, $data);
        break;

    default:
        echo json_encode([
            'success' => false,
            'message' => 'Unknown action.'
        ]);
        break;
}

function getRecords($conn, $data) {
    $username = isset($data['username']) ? trim($data['username']) : '';

    if ($username === '') {
        echo json_encode([
            'success' => false,
            'message' => 'Username is required.',
            'records' => new stdClass()
        ]);
        return;
    }

    $query = "
        SELECT record_date, time_in, time_out, hours_worked
        FROM records
        WHERE username = $1
        ORDER BY record_date DESC
    ";

    $result = pg_query_params($conn, $query, [$username]);

    if (!$result) {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to fetch records.',
            'records' => new stdClass()
        ]);
        return;
    }

    $records = [];

    while ($row = pg_fetch_assoc($result)) {
        $dateKey = date('D M j Y', strtotime($row['record_date']));

        $records[$dateKey] = [
            'timeIn' => $row['time_in'] ? date('g:i:s A', strtotime($row['time_in'])) : '',
            'timeOut' => $row['time_out'] ? date('g:i:s A', strtotime($row['time_out'])) : '',
            'hoursWorked' => $row['hours_worked'] !== null ? (string)$row['hours_worked'] : ''
        ];
    }

    echo json_encode([
        'success' => true,
        'records' => $records
    ]);
}

function saveRecord($conn, $data) {
    $username = isset($data['username']) ? trim($data['username']) : '';
    $dateInput = isset($data['date']) ? trim($data['date']) : '';
    $timeInInput = isset($data['timeIn']) ? trim($data['timeIn']) : null;
    $timeOutInput = isset($data['timeOut']) ? trim($data['timeOut']) : null;
    $hoursWorked = isset($data['hoursWorked']) && $data['hoursWorked'] !== '' ? $data['hoursWorked'] : null;

    if ($username === '' || $dateInput === '') {
        echo json_encode([
            'success' => false,
            'message' => 'Username and date are required.'
        ]);
        return;
    }

    $recordDate = parseDateToYmd($dateInput);
    if (!$recordDate) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid date format.'
        ]);
        return;
    }

    $timeIn = parseTimeTo24Hour($timeInInput);
    $timeOut = parseTimeTo24Hour($timeOutInput);

    $query = "
        INSERT INTO records (username, record_date, time_in, time_out, hours_worked)
        VALUES ($1, $2, $3, $4, $5)
        ON CONFLICT (username, record_date)
        DO UPDATE SET
            time_in = EXCLUDED.time_in,
            time_out = EXCLUDED.time_out,
            hours_worked = EXCLUDED.hours_worked,
            updated_at = CURRENT_TIMESTAMP
    ";

    $result = pg_query_params($conn, $query, [
        $username,
        $recordDate,
        $timeIn,
        $timeOut,
        $hoursWorked
    ]);

    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'Record saved successfully.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to save record.'
        ]);
    }
}

function deleteRecord($conn, $data) {
    $username = isset($data['username']) ? trim($data['username']) : '';
    $dateInput = isset($data['date']) ? trim($data['date']) : '';

    if ($username === '' || $dateInput === '') {
        echo json_encode([
            'success' => false,
            'message' => 'Username and date are required.'
        ]);
        return;
    }

    $recordDate = parseDateToYmd($dateInput);
    if (!$recordDate) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid date format.'
        ]);
        return;
    }

    $query = "DELETE FROM records WHERE username = $1 AND record_date = $2";
    $result = pg_query_params($conn, $query, [$username, $recordDate]);

    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'Record deleted successfully.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to delete record.'
        ]);
    }
}

function getTargetHours($conn, $data) {
    $username = isset($data['username']) ? trim($data['username']) : '';

    if ($username === '') {
        echo json_encode([
            'success' => false,
            'message' => 'Username is required.'
        ]);
        return;
    }

    $query = "SELECT target_hours FROM target_hours WHERE username = $1 LIMIT 1";
    $result = pg_query_params($conn, $query, [$username]);

    if (!$result) {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to fetch target hours.'
        ]);
        return;
    }

    if (pg_num_rows($result) === 0) {
        echo json_encode([
            'success' => true,
            'targetHours' => 480
        ]);
        return;
    }

    $row = pg_fetch_assoc($result);

    echo json_encode([
        'success' => true,
        'targetHours' => (float)$row['target_hours']
    ]);
}

function saveTargetHours($conn, $data) {
    $username = isset($data['username']) ? trim($data['username']) : '';
    $targetHours = isset($data['targetHours']) ? $data['targetHours'] : null;

    if ($username === '' || $targetHours === null || $targetHours === '') {
        echo json_encode([
            'success' => false,
            'message' => 'Username and target hours are required.'
        ]);
        return;
    }

    if (!is_numeric($targetHours) || (float)$targetHours < 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid target hours value.'
        ]);
        return;
    }

    $query = "
        INSERT INTO target_hours (username, target_hours)
        VALUES ($1, $2)
        ON CONFLICT (username)
        DO UPDATE SET
            target_hours = EXCLUDED.target_hours,
            updated_at = CURRENT_TIMESTAMP
    ";

    $result = pg_query_params($conn, $query, [$username, $targetHours]);

    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'Target hours saved successfully.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to save target hours.'
        ]);
    }
}

function parseDateToYmd($dateInput) {
    if ($dateInput === '') {
        return false;
    }

    // Case 1: HTML date input like 2026-03-13
    $date = DateTime::createFromFormat('Y-m-d', $dateInput);
    if ($date && $date->format('Y-m-d') === $dateInput) {
        return $date->format('Y-m-d');
    }

    // Case 2: JS toDateString() like Fri Mar 13 2026
    $timestamp = strtotime($dateInput);
    if ($timestamp !== false) {
        return date('Y-m-d', $timestamp);
    }

    return false;
}

function parseTimeTo24Hour($timeInput) {
    if ($timeInput === null || $timeInput === '') {
        return null;
    }

    $timeInput = trim($timeInput);

    // Supports:
    // 13:45
    // 13:45:00
    // 1:45:00 PM
    // 1:45 PM

    $formats = [
        'H:i',
        'H:i:s',
        'g:i A',
        'g:i:s A'
    ];

    foreach ($formats as $format) {
        $time = DateTime::createFromFormat($format, $timeInput);
        if ($time !== false) {
            return $time->format('H:i:s');
        }
    }

    $timestamp = strtotime($timeInput);
    if ($timestamp !== false) {
        return date('H:i:s', $timestamp);
    }

    return null;
}
?>