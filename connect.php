<?php

// The defaults match XAMPP. Set DB_HOST, DB_USER, DB_PASS and DB_NAME to use another server.
$host = getenv("DB_HOST") ?: "localhost";
$user = getenv("DB_USER") ?: "root";
$pass = getenv("DB_PASS") ?: "";
$db = getenv("DB_NAME") ?: "test";

// Keep database details in the server log and show the visitor a short message.
set_exception_handler(function ($e) {
    error_log($e);
    http_response_code(500);
    echo "Something went wrong. Please try again later.";
});

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conn = new mysqli($host, $user, $pass, $db);
$conn->set_charset("utf8mb4");

// Every page compares event times with the database clock, so they all agree.
function current_time() {
    global $conn;

    return $conn->query("SELECT NOW()")->fetch_row()[0];
}

?>