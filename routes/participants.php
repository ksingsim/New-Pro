<?php

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../databases/events.php';
require_once __DIR__ . '/../databases/registrations.php';

$conn = getConnection();


$eventId = $_GET['event_id'] ?? null;

if (!$eventId) {
    die('ไม่พบกิจกรรม');
}


$event = getEventById($conn, (int)$eventId);

if (!$event) {
    die('ไม่พบกิจกรรม');
}


$allParticipants = getParticipantsByEventId($conn, (int)$eventId);

$approvedParticipants = array_values(
    array_filter($allParticipants, fn($p) => $p['status'] === 'approved')
);


$participants = [];

foreach ($approvedParticipants as $p) {
    $participants[] = [
        'full_name' => htmlspecialchars($p['first_name'] . ' ' . $p['last_name']),
        'email'     => htmlspecialchars($p['email']),
        'phone'     => htmlspecialchars($p['phone'] ?? '-'),
    ];
}

$eventView = [
    'id'    => $event['id'],
    'title' => htmlspecialchars($event['title']),
];

renderView('event/participants', [
    'event'        => $eventView,
    'participants' => $participants,
]);