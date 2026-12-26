<?php
// Checks the main rules of the site through real requests. The site must be running.
// Usage: php tests/run.php http://127.0.0.1:8000
// It makes its own accounts, club and event, and deletes them at the end.
if (PHP_SAPI !== 'cli') {
    exit;
}

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8000', '/');
$db = new mysqli(getenv('DB_HOST') ?: 'localhost', getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '', getenv('DB_NAME') ?: 'test');
$run = 'test' . bin2hex(random_bytes(4));
$failed = 0;

function check($name, $ok) {
    global $failed;

    echo ($ok ? 'ok    ' : 'FAIL  ') . $name . PHP_EOL;
    $failed += $ok ? 0 : 1;
}

class Visitor {
    public $curl;

    function __construct() {
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [CURLOPT_COOKIEFILE => '', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20]);
    }

    function prepare($page, $form = null) {
        global $base;

        curl_setopt_array($this->curl, [CURLOPT_URL => "$base/$page", CURLOPT_HTTPGET => true]);
        if ($form !== null) {
            curl_setopt_array($this->curl, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($form)]);
        }

        return $this->curl;
    }

    // Returns the page text, and "-> address" when the site redirects.
    function open($page, $form = null) {
        $body = curl_exec($this->prepare($page, $form));
        $next = curl_getinfo($this->curl, CURLINFO_REDIRECT_URL);

        return $next ? '-> ' . urldecode(basename($next)) : $body;
    }

    function token() {
        preg_match('/name="csrf_token" value="(\w+)"/', $this->open('profile.php'), $found);

        return $found[1] ?? '';
    }

    function send($page, $form) {
        return $this->open($page, $form + ['csrf_token' => $this->token()]);
    }

    function register($email) {
        return $this->open('Register.php', ['signUp' => 1, 'fName' => 'Test', 'lName' => 'User', 'email' => $email, 'password' => 'Student123!']);
    }

    function login($email, $password = 'Student123!') {
        return $this->open('Login.php', ['signIn' => 1, 'email' => $email, 'password' => $password]);
    }
}

function count_rows($sql) {
    global $db;

    return (int) $db->query($sql)->fetch_row()[0];
}

$visitor = new Visitor();
$student = new Visitor();
$second = new Visitor();
$admin = new Visitor();

try {
    // Accounts
    check('register', $student->register("$run-a@example.com") === '-> Login.php');
    $second->register("$run-b@example.com");
    $admin->register("$run-admin@example.com");
    $db->query("UPDATE register SET role = 'admin' WHERE email = '$run-admin@example.com'");
    check('repeated email is refused', str_contains($visitor->register("$run-a@example.com"), 'Already Exists'));
    check('password is stored hashed', count_rows("SELECT password LIKE '$2y$%' FROM register WHERE email = '$run-a@example.com'") === 1);
    check('student login', $student->login("$run-a@example.com") === '-> index.php');
    $second->login("$run-b@example.com");
    check('admin login', $admin->login("$run-admin@example.com") === '-> index.php');

    // Access
    foreach (['Club_Management.php', 'add_new_club.php', 'add_new_event.php', 'edit_clubs.php?id=1', 'edit_event.php?id=1', 'delete_clubs.php', 'delete_event.php', 'members.php', 'participants.php'] as $page) {
        check("$page is closed to visitors", $visitor->open($page) === '-> Login.php');
        check("$page is closed to students", in_array($student->open($page), ['-> index.php', '-> user_clubs.php']));
    }

    // Every page opens
    $pages = ['index.php', 'user_clubs.php', 'user_events.php', 'user_events.php?event_status=ended', 'Event_Details.php?id=1', 'dashboard.php', 'profile.php'];
    foreach ($pages as $page) {
        check("$page opens", str_contains($student->open($page), '</html>'));
    }
    foreach (['Club_Management.php', 'admin_clubs.php', 'admin_event.php', 'add_new_club.php', 'add_new_event.php', 'edit_clubs.php?id=1', 'edit_event.php?id=1', 'members.php', 'participants.php'] as $page) {
        check("$page opens for the admin", str_contains($admin->open($page), '</html>'));
    }

    // Clubs
    $club = ['submit' => 1, 'name' => "$run O'Club", 'description' => 'Test', 'category' => 'Test', 'contact_email' => 'club@example.com'];
    $admin->open('add_new_club.php', $club);
    check('a form without a token changes nothing', count_rows("SELECT COUNT(*) FROM clubs WHERE name LIKE '$run%'") === 0);
    $admin->send('add_new_club.php', $club);
    $clubId = count_rows("SELECT IFNULL(MAX(id), 0) FROM clubs WHERE name LIKE '$run%'");
    check('admin adds a club', $clubId > 0);
    check('search accepts a quote', str_contains($visitor->open('user_clubs.php?search=' . urlencode("$run O'")), 'O&#039;Club'));

    // Events
    $event = ['submit' => 1, 'name' => "<b>$run</b>", 'description' => 'Test', 'club' => $clubId, 'category' => 'Test', 'max_capacity' => 1,
        'event_date' => date('Y-m-d', strtotime('+10 days')), 'event_start_time' => '10:00', 'event_end_time' => '11:00'];
    $wrong = ['short time' => ['event_end_time' => '10:10'], 'negative capacity' => ['max_capacity' => -5], 'wrong date' => ['event_date' => '2027-02-31'], 'unknown club' => ['club' => 999999]];
    foreach ($wrong as $name => $change) {
        $admin->send('add_new_event.php', $change + $event);
        check("add event refuses $name", count_rows("SELECT COUNT(*) FROM events WHERE club_id = $clubId") === 0);
    }
    $admin->send('add_new_event.php', $event);
    $eventId = count_rows("SELECT IFNULL(MAX(id), 0) FROM events WHERE club_id = $clubId");
    check('admin adds an event', $eventId > 0);
    foreach ($wrong as $name => $change) {
        $admin->send("edit_event.php?id=$eventId", $change + $event);
        check("edit event refuses $name", count_rows("SELECT COUNT(*) FROM events WHERE id = $eventId AND club_id = $clubId AND max_capacity = 1 AND event_end_time = '11:00' AND event_date <> '2027-02-31'") === 1);
    }
    check('event name is shown as text', !str_contains($visitor->open("Event_Details.php?id=$eventId"), "<b>$run"));

    // Joining and registering
    check('event needs a club member', str_contains($student->send('register_event.php', ['id' => $eventId]), 'must be a member'));
    check('student joins the club', str_contains($student->send('join_club.php', ['id' => $clubId]), 'Successfully joined'));
    $second->send('join_club.php', ['id' => $clubId]);

    // Two students ask for the last place at the same moment
    $both = curl_multi_init();
    foreach ([$student, $second] as $one) {
        curl_multi_add_handle($both, $one->prepare('register_event.php', ['id' => $eventId, 'csrf_token' => $one->token()]));
    }
    do {
        curl_multi_exec($both, $active);
        curl_multi_select($both, 1);
    } while ($active);
    foreach ([$student, $second] as $one) {
        curl_multi_remove_handle($both, $one->curl);
    }
    check('one place goes to one student', count_rows("SELECT COUNT(*) FROM event_registrations WHERE event_id = $eventId") === 1);

    // Password guessing
    for ($i = 0; $i < 5; $i++) {
        $visitor->login("$run-b@example.com", 'wrong-password');
    }
    check('login stops after five wrong passwords', str_contains($visitor->login("$run-b@example.com"), 'Too many attempts'));
    check('other accounts can still log in', $visitor->login("$run-a@example.com") === '-> index.php');
} finally {
    $db->query("DELETE FROM login_attempts WHERE account = SHA2('$run-b@example.com', 256)");
    $db->query("DELETE FROM clubs WHERE name LIKE '$run%'");
    $db->query("DELETE FROM register WHERE email LIKE '$run%'");
}

echo $failed ? "$failed failed" : 'All checks passed', PHP_EOL;
exit($failed ? 1 : 0);
