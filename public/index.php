<?php

declare(strict_types=1);

/**
 * Front controller: the only PHP file reachable from the browser.
 * Every request: start session → match route → run controller → send response.
 */

use App\Controller\AdminController;
use App\Controller\ApiController;
use App\Controller\AuthController;
use App\Controller\Controller;
use App\Controller\HomeController;
use App\Controller\LeagueController;
use App\Controller\PlayerAdminController;
use App\Controller\PlayerController;
use App\Controller\ReportController;
use App\Controller\TeamController;
use App\Controller\TransferController;
use App\Core\Container;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;
use App\Repository\Pdo\DatabaseProblem;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

// Let the PHP built-in server serve css/js files directly.
if (PHP_SAPI === 'cli-server') {
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $file = __DIR__ . parse_url(is_string($uri) ? $uri : '/', PHP_URL_PATH);
    if (is_file($file)) {
        return false;
    }
}

/** @var callable(string): Container $build */
$build = require $root . '/src/bootstrap.php';
$container = $build($root . '/data');
$container->get(Session::class)->start();

$router = new Router();
$router->get('/', HomeController::class, 'index');

$router->get('/login', AuthController::class, 'showLogin');
$router->post('/login', AuthController::class, 'login');
$router->get('/register', AuthController::class, 'showRegister');
$router->post('/register', AuthController::class, 'register');
$router->post('/logout', AuthController::class, 'logout');

$router->get('/teams', TeamController::class, 'index');
$router->get('/teams/{id}', TeamController::class, 'show');
$router->post('/teams/{id}/claim', TeamController::class, 'claim');
$router->get('/my-team', TeamController::class, 'myTeam');
$router->post('/my-team/formation', TeamController::class, 'formation');

$router->get('/standings', LeagueController::class, 'standings');
$router->get('/fixtures', LeagueController::class, 'fixtures');
$router->get('/matches/{id}', LeagueController::class, 'match');

$router->get('/transfers', TransferController::class, 'market');
$router->get('/transfers/history', TransferController::class, 'history');
$router->post('/transfers/{id}/buy', TransferController::class, 'buy');
$router->post('/transfers/{id}/list', TransferController::class, 'listPlayer');
$router->post('/transfers/{id}/delist', TransferController::class, 'delist');
$router->post('/transfers/{id}/quick-sell', TransferController::class, 'quickSell');

$router->get('/stats', ReportController::class, 'index');
$router->get('/players/{id}', PlayerController::class, 'show');

$router->get('/admin', AdminController::class, 'index');
$router->post('/admin/season/generate', AdminController::class, 'generate');
$router->post('/admin/season/play-week', AdminController::class, 'playWeek');
$router->post('/admin/season/play-all', AdminController::class, 'playAll');
$router->post('/admin/season/reset', AdminController::class, 'reset');
$router->get('/admin/players', PlayerAdminController::class, 'index');
$router->get('/admin/players/new', PlayerAdminController::class, 'create');
$router->post('/admin/players', PlayerAdminController::class, 'store');
$router->get('/admin/players/{id}/edit', PlayerAdminController::class, 'edit');
$router->post('/admin/players/{id}', PlayerAdminController::class, 'update');
$router->post('/admin/players/{id}/delete', PlayerAdminController::class, 'delete');

$router->get('/api/standings', ApiController::class, 'standings');
$router->get('/api/market', ApiController::class, 'market');

$request = Request::fromGlobals();
$isApi = str_starts_with($request->path, '/api/') || $request->wantsJson;

try {
    $route = $router->match($request->method, $request->path);
    [$class, $action] = $route['handler'];
    $controller = new $class($container);
    if (!$controller instanceof Controller || !method_exists($controller, $action)) {
        throw HttpException::notFound();
    }
    $response = $controller->$action($request->withRouteParams($route['params']));
    if (!$response instanceof Response) {
        throw new RuntimeException('Controller did not return a Response.');
    }
} catch (HttpException $e) {
    if ($isApi) {
        $response = Response::json(['error' => $e->getMessage()], $e->status);
    } elseif ($e->status === 401) {
        $container->get(Session::class)->flash('error', $e->getMessage());
        $response = Response::redirect(url('/login'));
    } else {
        $response = errorPage($container, $e->status, $e->getMessage());
    }
} catch (Throwable $e) {
    error_log((string) $e);
    $message = DatabaseProblem::explain($e) ?? 'Bizim tarafımızda bir hata oluştu. Lütfen tekrar deneyin.';
    $response = $isApi ? Response::json(['error' => $message], 500) : errorPage($container, 500, $message);
}

$response->send();

function errorPage(Container $container, int $status, string $message): Response
{
    $view = $container->get(View::class);
    $view->share('currentUser', null);
    $view->share('currentTeam', null);
    $view->share('csrfToken', '');
    $view->share('flashes', []);

    return Response::html($view->render('errors/error', [
        'title' => 'Hata ' . $status,
        'status' => $status,
        'message' => $message,
    ]), $status);
}
