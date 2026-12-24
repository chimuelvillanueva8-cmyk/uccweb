<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->setDefaultNamespace('App\\Controllers');
$routes->setAutoRoute(false);

$routes->get('/', 'Home::index', ['as' => 'home']);
$routes->get('announcements', 'PublicSite::announcements');
$routes->get('announcements/(:segment)', 'PublicSite::announcement/$1');
$routes->get('events', 'PublicSite::events');
$routes->get('events/(:segment)', 'PublicSite::event/$1');
$routes->get('pastors', 'PublicSite::pastors');
$routes->get('pastors/(:num)', 'PublicSite::pastor/$1');
$routes->get('officers', 'PublicSite::officers');
$routes->get('officers/(:num)', 'PublicSite::officer/$1');
$routes->get('locations', 'PublicSite::locations');
$routes->get('locations/(:segment)', 'PublicSite::location/$1');
$routes->get('gallery', 'PublicSite::gallery');
$routes->get('gallery/(:segment)', 'PublicSite::album/$1');

$routes->get('admin/login', 'Auth::login');
$routes->post('admin/login', 'Auth::attempt');
$routes->post('admin/logout', 'Auth::logout');
$routes->get('admin/forgot-password', 'Auth::forgot');
$routes->post('admin/forgot-password', 'Auth::sendReset');
$routes->get('admin/reset-password/(:segment)', 'Auth::reset/$1');
$routes->post('admin/reset-password/(:segment)', 'Auth::updatePassword/$1');

$routes->group('admin', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('/', 'Admin\\DashboardController::index');
    $routes->get('content/(:segment)', 'Admin\\ContentController::index/$1', ['filter' => 'permission']);
    $routes->get('content/(:segment)/new', 'Admin\\ContentController::form/$1', ['filter' => 'permission']);
    $routes->post('content/(:segment)/save', 'Admin\\ContentController::save/$1', ['filter' => 'permission']);
    $routes->get('content/(:segment)/edit/(:num)', 'Admin\\ContentController::form/$1/$2', ['filter' => 'permission']);
    $routes->post('content/(:segment)/update/(:num)', 'Admin\\ContentController::save/$1/$2', ['filter' => 'permission']);
    $routes->post('content/(:segment)/delete/(:num)', 'Admin\\ContentController::delete/$1/$2', ['filter' => 'permission']);
    $routes->get('settings', 'Admin\\SettingsController::index', ['filter' => 'permission']);
    $routes->post('settings', 'Admin\\SettingsController::save', ['filter' => 'permission']);
    $routes->get('logs', 'Admin\\ActivityLogController::index', ['filter' => 'permission']);
    $routes->get('access/roles', 'Admin\\AccessController::roles', ['filter' => 'permission']);
    $routes->get('access/roles/new', 'Admin\\AccessController::roleForm', ['filter' => 'permission']);
    $routes->get('access/roles/(:num)', 'Admin\\AccessController::roleForm/$1', ['filter' => 'permission']);
    $routes->post('access/roles', 'Admin\\AccessController::saveRole', ['filter' => 'permission']);
    $routes->get('access/users', 'Admin\\AccessController::users', ['filter' => 'permission']);
    $routes->get('access/users/new', 'Admin\\AccessController::userForm', ['filter' => 'permission']);
    $routes->post('access/users', 'Admin\\AccessController::saveUser', ['filter' => 'permission']);
    $routes->post('access/users/(:num)/status', 'Admin\\AccessController::toggleUser/$1', ['filter' => 'permission']);
    $routes->get('access/users/(:num)', 'Admin\\AccessController::userForm/$1', ['filter' => 'permission']);
    $routes->post('access/users/(:num)', 'Admin\\AccessController::saveUser/$1', ['filter' => 'permission']);
    $routes->get('content/gallery/(:num)/images', 'Admin\\GalleryImagesController::index/$1', ['filter' => 'permission:gallery.read']);
    $routes->post('content/gallery/(:num)/images/upload', 'Admin\\GalleryImagesController::upload/$1', ['filter' => 'permission:gallery.create']);
    $routes->post('content/gallery/images/(:num)/delete', 'Admin\\GalleryImagesController::delete/$1', ['filter' => 'permission:gallery.delete']);
});
