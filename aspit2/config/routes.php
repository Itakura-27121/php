<?php
/**
 * Routes configuration
 *
 * In this file, you set up routes to your controllers and their actions.
 * Routes are very important mechanism that allows you to freely connect
 * different URLs to chosen controllers and their actions (functions).
 *
 * CakePHP(tm) : Rapid Development Framework (http://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (http://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright     Copyright (c) Cake Software Foundation, Inc. (http://cakefoundation.org)
 * @link          http://cakephp.org CakePHP(tm) Project
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 * @version       Rev 25.4.25  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 吉村
 */

use Cake\Core\Plugin;
use Cake\Routing\Route\DashedRoute;
use Cake\Routing\RouteBuilder;
use Cake\Routing\Router;

/**
 * The default class to use for all routes
 *
 * The following route classes are supplied with CakePHP and are appropriate
 * to set as the default:
 *
 * - Route
 * - InflectedRoute
 * - DashedRoute
 *
 * If no call is made to `Router::defaultRouteClass()`, the class used is
 * `Route` (`Cake\Routing\Route\Route`)
 *
 * Note that `Route` does not do any inflections on URLs which will result in
 * inconsistently cased URLs when used with `:plugin`, `:controller` and
 * `:action` markers.
 *
 */
Router::defaultRouteClass(DashedRoute::class);

/**
 * 共通API用のルーティング
 */
Router::prefix('api', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});

/**
 * WebAPI用のルーティング
 *
 *  webapi          : Oauth2Controller用
 *  webapi/master   : マスタ系機能用
 *  webapi/sales    : 売上系機能用
 */
Router::prefix('webapi', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});
Router::prefix('webapi/master', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});
Router::prefix('webapi/sales', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});

/**
 * ポータル用のルーティング
 */
Router::prefix('portal', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});

/**
 * 請求機能の画面用のルーティング
 *
 * food/seikyu
 */
Router::prefix('food/seikyu', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});

/**
 * 業務画面用のモジュール毎のルーティング
 *
 * food/api             : 共通機能用
 * food/app_api         : モバイルアプリAPI用
 * food/uriage          : 売上管理機能用（旧：ta）
 * food/kintai          : 勤怠機能用（旧：tb）
 * food/chourikoutei    : 調理工程（旧：tc）
 * food/seisankanri     : 生産管理用（旧：tc）
 * food/fcseikyu        : FC請求（旧：go）
 * food/shift           : シフト機能用（旧：te）
 * food/koguchi         : 損益・小口現金機能用（旧：tf）
 * food/zaiko           : 在庫・棚卸用（旧：tg）
 * food/hacchu          : 発注用（旧：th）
 * food/juchu           : 業者_受注管理用（旧：tj）
 * food/kaikake         : 買掛用（旧：tk）
 * food/master          : マスタメンテ用（旧：tm）
 * food/transfer        : データ送受信（旧：gm）
 * food/hacchu4s        : 仕入先発注用（旧：tn）
 * food/shiire          : 仕入用（旧：ts）
 * food/urikake         : 売掛用（旧：tu）
 * food/safety          : 食の安心用（旧：sf）
 * food/other           : その他用（旧：tw、tz）
 */
Router::prefix('food/api', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});
Router::prefix('food/app_api', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});
Router::prefix('food/uriage', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});
Router::prefix('food/kintai', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});
Router::prefix('food/chourikoutei', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});
Router::prefix('food/seisankanri', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});
Router::prefix('food/fcseikyu', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});
Router::prefix('food/shift', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});
Router::prefix('food/koguchi', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});
Router::prefix('food/zaiko', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});
Router::prefix('food/hacchu', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});
Router::prefix('food/juchu', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});
Router::prefix('food/kaikake', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});
Router::prefix('food/master', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});
Router::prefix('food/transfer', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});
Router::prefix('food/hacchu4s', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});
Router::prefix('food/shiire', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});
Router::prefix('food/urikake', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});
Router::prefix('food/safety', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});
Router::prefix('food/other', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});

/**
 * リリース対象外画面のルーティング
 *
 * food/xxx01sample : 業務画面サンプル
 * food/xxx02mock   : モック
 * food/xxx03test   : 実験用
 */
Router::prefix('food/xxx01sample', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});
Router::prefix('food/xxx02mock', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});
Router::prefix('food/xxx03test', function (RouteBuilder $routes) {
    $routes->fallbacks('DashedRoute');
});

Router::scope('/', function (RouteBuilder $routes) {
    /**
     * Here, we are connecting '/' (base path) to a controller called 'Pages',
     * its action called 'display', and we pass a param to select the view file
     * to use (in this case, src/Template/Pages/home.ctp)...
     */
    $routes->connect('/', ['controller' => 'Pages', 'action' => 'display', 'home']);

    /**
     * ...and connect the rest of 'Pages' controller's URLs.
     */
    $routes->connect('/pages/*', ['controller' => 'Pages', 'action' => 'display']);

//    /**
//     * メンテナンスモードの場合、以下を有効にする。
//     */
//    $routes->connect('/logon/*', ['controller' => 'Maintenance', 'action' => 'index']);

    /**
     * Connect catchall routes for all controllers.
     *
     * Using the argument `DashedRoute`, the `fallbacks` method is a shortcut for
     *    `$routes->connect('/:controller', ['action' => 'index'], ['routeClass' => 'DashedRoute']);`
     *    `$routes->connect('/:controller/:action/*', [], ['routeClass' => 'DashedRoute']);`
     *
     * Any route class can be used with this method, such as:
     * - DashedRoute
     * - InflectedRoute
     * - Route
     * - Or your own route class
     *
     * You can remove these routes once you've connected the
     * routes you want in your application.
     */
    $routes->fallbacks(DashedRoute::class);
});

/**
 * Load all plugin routes.  See the Plugin documentation on
 * how to customize the loading of plugin routes.
 */
Plugin::routes();
