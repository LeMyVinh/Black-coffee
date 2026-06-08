<?php
/**
 * Routes configuration.
 *
 * In this file, you set up routes to your controllers and their actions.
 * Routes are very important mechanism that allows you to freely connect
 * different URLs to chosen controllers and their actions (functions).
 *
 * It\'s loaded within the context of `Application::routes()` method which
 * receives a `RouteBuilder` instance `$routes` as method argument.
 *
 * CakePHP(tm) : Rapid Development Framework (https://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright     Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link          https://cakephp.org CakePHP(tm) Project
 * @license       https://opensource.org/licenses/mit-license.php MIT License
 */

use Cake\Routing\Route\DashedRoute;
use Cake\Routing\RouteBuilder;

/*
 * This file is loaded in the context of the `Application` class.
 * So you can use `$this` to reference the application class instance
 * if required.
 */
return function (RouteBuilder $routes): void {
    /*
     * The default class to use for all routes
     */
    $routes->setRouteClass(DashedRoute::class);

    $routes->scope(
        '/', function (RouteBuilder $builder): void {
        $builder->connect('/', ['controller' => 'Pages', 'action' => 'display', 'home']);
        $builder->connect('/pages/*', 'Pages::display');

        $builder->connect('/login', ['controller' => 'Users', 'action' => 'login']);
        $builder->connect('/register', ['controller' => 'Users', 'action' => 'register']);
        $builder->connect('/logout', ['controller' => 'Users', 'action' => 'logout']);
        $builder->connect('/account', ['controller' => 'Users', 'action' => 'account']);
        $builder->connect('/account/profile', ['controller' => 'Users', 'action' => 'profile']);
        $builder->connect('/account/orders', ['controller' => 'Users', 'action' => 'orders']);
        $builder->connect('/account/reservations', ['controller' => 'Users', 'action' => 'reservations']);
        
        $builder->connect('/employees', ['controller' => 'Employees', 'action' => 'index']);

        // Employee-specific reservation management routes
        $builder->scope('/employees', function (RouteBuilder $builder): void {
            $builder->connect('/confirmed-reservations', ['controller' => 'Employees', 'action' => 'confirmedReservations']);
            $builder->post('/reservations/confirmDeposit/:id', ['controller' => 'Employees', 'action' => 'confirmDeposit'])->setPass(['id']);
            $builder->post('/reservations/completeReservation/:id', ['controller' => 'Employees', 'action' => 'completeReservation'])->setPass(['id']);
            $builder->post('/reservations/cancelReservation/:id', ['controller' => 'Employees', 'action' => 'cancelReservation'])->setPass(['id']);
            $builder->fallbacks();
        });

        $builder->prefix('Admin', function (RouteBuilder $builder): void {
            $builder->connect('/', ['controller' => 'Dashboard', 'action' => 'index']);
            $builder->fallbacks();
        });

        /*
         * Staff prefix.
         *
         * Tác dụng:
         *   - Mọi URL bắt đầu bằng /staff/... sẽ được route tới namespace
         *     App\Controller\Staff\... — nơi đã có guard role staff/admin
         *     trong Staff\AppController.
         *   - Mặc định /staff/ → Reservations::index() (chức năng chính: xem booking).
         *
         * Edge cases:
         *   - Nếu sau này thêm controller mới (ví dụ Staff\OrdersController),
         *     không cần sửa file routes này nhờ fallbacks().
         */
        $builder->prefix('Staff', function (RouteBuilder $builder): void {
            $builder->connect('/', ['controller' => 'Reservations', 'action' => 'index']);
            $builder->fallbacks();
        });

        /*
         * Connect catchall routes for all controllers.
         */
        $builder->fallbacks();
    });
};
