<?php

declare(strict_types=1);

use App\Controller\CartController;
use App\Controller\CatalogController;
use App\Controller\CheckoutController;
use App\Controller\ErrorController;
use App\Controller\HomeController;
use App\Core\Request;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;
use App\Repository\CategoryRepository;
use App\Repository\DeliveryRepository;
use App\Repository\OrderRepository;
use App\Repository\PageRepository;
use App\Repository\ProductRepository;
use App\Service\CartService;
use App\Service\OrderService;
use App\Validator\OrderValidator;

$root = dirname(__DIR__);
require __DIR__ . '/autoload.php';
require __DIR__ . '/helpers.php';

// Локальный режим: подробности ошибок показываются, пока не задано APP_DEBUG=0.
$debug = getenv('APP_DEBUG') !== '0';

// Session запускается один раз здесь, а не в представлениях.
session_start();
$session = new Session($_SESSION);
$request = Request::fromGlobals();

$pages = new PageRepository($root . '/data/pages.json');
$products = new ProductRepository($root . '/data/products.json');
$categories = new CategoryRepository($root . '/data/categories.json');

$deliveries = new DeliveryRepository($root . '/data/delivery_methods.json');
$orders = new OrderRepository($root . '/data/orders.json', $root . '/data/orders_seed.json');

$cart = new CartService($products, $session);
$validator = new OrderValidator($deliveries);
$orderService = new OrderService($cart, $deliveries, $orders);

$view = new View($root . '/views');
$view->share('storeName', $pages->get()['store_name']);
$view->share('cartCount', fn () => $cart->count());
$view->share('flash', fn () => $session->pullFlash());

// Каждому контроллеру передаём только те зависимости, которые ему нужны.
$factories = [
    'HomeController' => fn () => new HomeController($view, $pages),
    'CatalogController' => fn () => new CatalogController($view, $request, $products, $categories),
    'CartController' => fn () => new CartController($view, $request, $cart, $products, $session),
    'CheckoutController' => fn () => new CheckoutController($view, $request, $session, $cart, $deliveries, $validator, $orderService, $orders),
    'ErrorController' => fn () => new ErrorController($view, $debug),
];

$router = Router::fromCsv($root . '/data/routes.csv', $factories);

return [$router, $request];
