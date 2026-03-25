<?php
declare(strict_types=1);


function getEventsByUserId(mysqli $conn, int $userId): array
{
    $stmt = $conn->prepare("SELECT * FROM events WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}


function getEventById(mysqli $conn, int $id): array|false
{
    $stmt = $conn->prepare("SELECT * FROM events WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}


function getEventImages(mysqli $conn, int $eventId): array
{
    $stmt = $conn->prepare("SELECT * FROM event_images WHERE event_id = ?");
    $stmt->bind_param('i', $eventId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}


function createEvent(mysqli $conn, array $data): int
{
    // 🔥 เพิ่มตรงนี้
    if (!empty($data['start_date'])) {
        $data['start_date'] = date('Y-m-d H:i:s', strtotime($data['start_date']));
    }

    if (!empty($data['end_date'])) {
        $data['end_date'] = date('Y-m-d H:i:s', strtotime($data['end_date']));
    }

    $stmt = $conn->prepare(
        "INSERT INTO events (user_id, title, description, location, max_participants, start_date, end_date)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );

  $stmt->bind_param(
    'isssiss',
    $data['user_id'],
    $data['title'],
    $data['description'],
    $data['location'],
    $data['max_participants'],
    $data['start_date'],  // s ✅
    $data['end_date']     // s ✅
);

    $stmt->execute();
    return (int) $conn->insert_id;
}


function addEventImage(mysqli $conn, int $eventId, string $path): void
{
    $stmt = $conn->prepare("INSERT INTO event_images (event_id, path) VALUES (?, ?)");
    $stmt->bind_param('is', $eventId, $path);
    $stmt->execute();
}


function deleteEventImages(mysqli $conn, int $eventId): void
{
    $stmt = $conn->prepare("DELETE FROM event_images WHERE event_id = ?");
    $stmt->bind_param('i', $eventId);
    $stmt->execute();
}


function updateEvent(mysqli $conn, int $id, array $data): void
{
    $stmt = $conn->prepare(
        "UPDATE events SET title=?, description=?, location=?, max_participants=?, start_date=?, end_date=?
         WHERE id=? AND user_id=?"
    );
   $stmt->bind_param(
    'sssissii',
    $data['title'],
    $data['description'],
    $data['location'],
    $data['max_participants'],
    $data['start_date'], // s ✅
    $data['end_date'],   // s ✅
    $id,
    $data['user_id']
);
    $stmt->execute();
}


function deleteEvent(mysqli $conn, int $id, int $userId): void
{
    $stmt = $conn->prepare("DELETE FROM events WHERE id = ? AND user_id = ?");
    $stmt->bind_param('ii', $id, $userId);
    $stmt->execute();
}


function uploadEventImages(array $files, int $eventId): array
{
    $uploaded  = [];
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $maxSize      = 5 * 1024 * 1024; // 5MB

    $uploadDir = __DIR__ . '/../public/uploads/events/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    foreach ($files['tmp_name'] as $i => $tmp) {
        if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
        if (!in_array($files['type'][$i], $allowedTypes)) continue;
        if ($files['size'][$i] > $maxSize) continue;

        $ext      = pathinfo($files['name'][$i], PATHINFO_EXTENSION);
        $filename = uniqid('event_', true) . '.' . $ext;
        if (move_uploaded_file($tmp, $uploadDir . $filename)) {
            $uploaded[] = 'uploads/events/' . $filename;
        }
    }
    return $uploaded;
}


function searchEventsWithStatus(mysqli $conn, int $currentUserId, string $search = '', string $dateStart = '', string $dateEnd = ''): array
{
    $conditions = [];
    $params     = [$currentUserId];
    $types      = 'i';

    if ($search !== '') {
        $conditions[] = 'e.title LIKE ?';
        $params[]     = '%' . $search . '%';
        $types       .= 's';
    }

    if ($dateStart !== '') {
        $conditions[] = 'e.start_date >= ?';
        $params[]     = $dateStart . ' 00:00:00';
        $types       .= 's';
    }

    if ($dateEnd !== '') {
        $conditions[] = 'e.start_date <= ?';
        $params[]     = $dateEnd . ' 23:59:59';
        $types       .= 's';
    }

    $where = !empty($conditions) ? 'AND ' . implode(' AND ', $conditions) : '';

    $sql = "SELECT e.*, r.status AS reg_status, r.id AS reg_id
            FROM events e
            LEFT JOIN registrations r
            ON e.id = r.event_id AND r.user_id = ?
            WHERE 1=1 $where
            ORDER BY e.start_date ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();

    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

