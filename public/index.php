<?php
/**
 * SkyNet — Global Aviation Logistics & Management System
 * Front controller. All HTTP requests are routed through this single entry point.
 *
 * Run with:  php -S localhost:8000 -t public
 */

declare(strict_types=1);

use SkyNet\Core\Router;
use SkyNet\Core\Request;
use SkyNet\Core\Session;
use SkyNet\Controllers\DashboardController;
use SkyNet\Controllers\MapController;
use SkyNet\Controllers\NetworkController;
use SkyNet\Controllers\OperationsController;
use SkyNet\Controllers\BookingController;
use SkyNet\Controllers\AnalyticsController;
use SkyNet\Controllers\ContingencyController;

/* ---------------------------------------------------------------------------
 | Minimal PSR-4 style autoloader.  Maps the SkyNet\ namespace onto /src.
 * ------------------------------------------------------------------------- */
spl_autoload_register(static function (string $class): void {
    $prefix = 'SkyNet\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $path = dirname(__DIR__) . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

Session::start();

/* ---------------------------------------------------------------------------
 | Route table.  Each route maps a path to a [Controller, method] pair.
 * ------------------------------------------------------------------------- */
$router = new Router();

$router->get('/',                 [DashboardController::class, 'index']);

$router->get('/map',              [MapController::class, 'index']);
$router->get('/map/route',        [MapController::class, 'routeJson']);

$router->get('/network',          [NetworkController::class, 'index']);
$router->post('/network/route',   [NetworkController::class, 'shortestPath']);
$router->post('/network/mst',     [NetworkController::class, 'backupNetwork']);

$router->get('/operations',       [OperationsController::class, 'index']);
$router->post('/operations/checkin/add',   [OperationsController::class, 'addCheckIn']);
$router->post('/operations/checkin/serve', [OperationsController::class, 'serveCheckIn']);
$router->post('/operations/boarding/add',  [OperationsController::class, 'addBoarding']);
$router->post('/operations/boarding/next', [OperationsController::class, 'nextBoarding']);
$router->post('/operations/cargo/load',    [OperationsController::class, 'loadCargo']);
$router->post('/operations/cargo/unload',  [OperationsController::class, 'unloadCargo']);
$router->post('/operations/reset',         [OperationsController::class, 'reset']);

$router->get('/bookings',         [BookingController::class, 'index']);
$router->post('/bookings/lookup', [BookingController::class, 'lookup']);
$router->post('/bookings/range',  [BookingController::class, 'priceRange']);

$router->get('/analytics',        [AnalyticsController::class, 'index']);
$router->post('/analytics/sort',  [AnalyticsController::class, 'sort']);
$router->post('/analytics/search',[AnalyticsController::class, 'search']);

$router->get('/contingency',      [ContingencyController::class, 'index']);
$router->post('/contingency/reroute', [ContingencyController::class, 'reroute']);

$router->dispatch(Request::capture());
