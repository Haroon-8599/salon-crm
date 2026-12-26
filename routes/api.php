<?php
declare(strict_types=1);

use App\Controllers\Api\AvailabilityController;
use App\Controllers\Api\FileController;
use App\Controllers\Api\NotificationController;
use App\Controllers\Api\SearchController;

/** @var \App\Core\Router $router */

// Public & Authenticated API Endpoints
$router->get('/api/availability/slots', [AvailabilityController::class, 'slots'], ['tenant']);
$router->get('/api/search', [SearchController::class, 'globalSearch'], ['auth', 'tenant', 'role:admin,receptionist']);
$router->post('/api/notifications/read-all', [NotificationController::class, 'markAllRead'], ['auth', 'tenant', 'csrf']);

// Secure Media & Authorized Customer File Endpoints
$router->get('/media/{path:.*}', [FileController::class, 'serveMedia'], []);
$router->get('/secure-file/customer-photo/{id}', [FileController::class, 'serveCustomerPhoto'], ['auth', 'tenant']);
