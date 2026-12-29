<?php
/**
 * Locations endpoint.
 *   GET    /api/locations.php           list all
 *   GET    /api/locations.php?id=1      one location
 *   POST   /api/locations.php           create (JSON body)
 *   PUT    /api/locations.php?id=1      update (JSON body)
 *   DELETE /api/locations.php?id=1      delete (its actions go too)
 */
ini_set('display_errors', '0');

require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/cors.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Location.php';
require_once __DIR__ . '/../controllers/LocationController.php';

applyCors();

try {
    $db         = (new Database())->connect();
    $controller = new LocationController(new Location($db));

    [$status, $data] = $controller->handle(
        $_SERVER['REQUEST_METHOD'],
        isset($_GET['id']) ? (string) $_GET['id'] : null,
        (string) file_get_contents('php://input')
    );
} catch (Throwable $e) {
    // Real error goes to the server log; the client only sees a generic message.
    error_log('locations.php: ' . $e->getMessage());
    $status = 500;
    $data   = ['error' => 'Server error'];
}

if ($status === 405) {
    header('Allow: GET, POST, PUT, DELETE, OPTIONS');
}

sendJson($status, $data);
