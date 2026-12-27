<?php
require "auth.php";

$search = is_string($_GET['search'] ?? '') ? $_GET['search'] ?? '' : '';
$categoryFilter = is_string($_GET['category'] ?? '') ? $_GET['category'] ?? '' : '';
$eventFilter = isset($_GET['event_status']) ? $_GET['event_status'] : ''; 

$sql = "SELECT events.*, clubs.name AS club_name 
        FROM events 
        LEFT JOIN clubs ON events.club_id = clubs.id 
        WHERE 1=1";

$params = [];

if ($search) {
    array_push($params, "%$search%", "%$search%");
    $sql .= " AND (events.name LIKE ? OR events.description LIKE ?)";
}

if ($categoryFilter) {
    $params[] = $categoryFilter;
    $sql .= " AND events.category = ?";
}

if ($eventFilter == 'ended') {
    $sql .= " AND CONCAT(events.event_date, ' ', events.event_end_time) < NOW()";
} elseif ($eventFilter == 'upcoming') {
    $sql .= " AND CONCAT(events.event_date, ' ', events.event_end_time) > NOW()";
}

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$result = $stmt->get_result();

$categoriesResult = mysqli_query($conn, "SELECT DISTINCT category FROM events");

$userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

$currentDateTime = current_time();
$stmt = $conn->prepare("SELECT event_id FROM event_registrations WHERE user_id = ?");
$stmt->execute([$userId]);
$registeredEvents = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'event_id');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event List</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/Header&Footer.css">
    <link rel="stylesheet" href="assets/css/user_event.css">
</head>

<body>
    <div id="header-container"></div>

    <div class="container">
        <h2 class="text-center mb-4">Available Events</h2>

        <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-warning text-center"><?php echo htmlspecialchars($_GET['msg']); ?></div>
        <?php endif; ?>

        <form method="GET" class="filter-bar">
            <input type="text" name="search" placeholder="Search by name or description" value="<?php echo htmlspecialchars($search); ?>">
            <select name="category">
                <option value="">All Categories</option>
                <?php while ($category = mysqli_fetch_assoc($categoriesResult)) { ?>
                    <option value="<?php echo htmlspecialchars($category['category']); ?>" <?php echo ($categoryFilter == $category['category']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($category['category']); ?>
                    </option>
                <?php } ?>
            </select>
            <button type="submit" class="btn btn-primary">Search & Filter</button>
            <!-- Event Status Filter Buttons -->
            <a href="?event_status=upcoming&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($categoryFilter); ?>" class="btn btn-success">Upcoming</a>
            <a href="?event_status=ended&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($categoryFilter); ?>" class="btn btn-danger">Ended</a>
        </form>

        <div class="event-list">
            <?php 
            if (mysqli_num_rows($result) > 0) { 
                while ($row = mysqli_fetch_assoc($result)) {
                    $eventName = htmlspecialchars($row['name']);
                    $eventDescription = htmlspecialchars($row['description']);
                    $eventCategory = htmlspecialchars($row['category']);
                    $eventMaxCapacity = htmlspecialchars($row['max_capacity']);
                    $eventClubName = htmlspecialchars($row['club_name']);
                    $eventDate = $row['event_date']; 
                    $startTime = $row['event_start_time']; 
                    $endTime = $row['event_end_time']; 

                    $eventId = $row['id'];
                    $isRegistered = in_array($eventId, $registeredEvents);

                    $eventDateTime = $eventDate . ' ' . $endTime;

                    if ($currentDateTime > $eventDateTime) {
                        $eventStatus = 'Ended';
                    } else {
                        if ($isRegistered) {
                            $eventStatus = 'Already Registered';
                        } else {
                            $eventStatus = '<form action="register_event.php" method="post" class="d-inline">' . csrf_field()
                                . '<input type="hidden" name="id" value="' . $eventId . '">'
                                . '<button type="submit" class="btn btn-primary btn-register">Register</button></form>';
                        }
                    }
                ?>
                    <div class="event-item">
                        <h5><?php echo $eventName; ?></h5>
                        <p>Description: <?php echo $eventDescription; ?></p>
                        <small>Category: <?php echo $eventCategory; ?></small><br>
                        <small>Max Capacity: <?php echo $eventMaxCapacity; ?></small><br>
                        <small>Club: <?php echo $eventClubName; ?></small><br>
                        <small>Status: <?php echo $eventStatus; ?></small>
                        
                    </div>
                <?php } ?>
            <?php } else { ?>
                <p class="text-center">No events found matching your criteria.</p>
            <?php } ?>
        </div>
    </div>

    <div id="footer-container"></div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        fetch('header.php')
            .then(response => response.text())
            .then(data => {
                document.getElementById('header-container').innerHTML = data;
            });

        fetch('footer.php')
            .then(response => response.text())
            .then(data => {
                document.getElementById('footer-container').innerHTML = data;
            });
    </script>
</body>
</html>

<?php
mysqli_close($conn);
?>
