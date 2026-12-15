<?php

/**
 * Services + Dice DI wiring.
 *
 * Bootstrap (web) provides:
 *   @var \flight\Engine $app
 *   @var \App\Utils\Config      $config
 *   @var string                 $projectRoot
 *   @var string                 $ds
 *   @var string                 $nonce
 *
 * Runway 1.x also requires this file after loading config.php, with $config as
 * the raw array and no $app. Skip full wiring in that CLI context.
 */

use App\Api\Reponse;
use App\Service\LogMailer;
use App\Service\Mailer;
use App\Utils\Config;
use App\Utils\CsrfToken;
use App\Utils\DatabaseFactory;
use Dice\Dice;
use flight\database\SimplePdo;
use flight\debug\tracy\TracyExtensionLoader;
use flight\Engine;
use flight\Session;
use Tracy\Debugger;

// Runway loads config.php then services.php for config:get/set. No Engine yet.
if (!isset($app) || !($app instanceof Engine) || !($config instanceof Config)) {
    return;
}

// ---------------------------------------------------------------------------
// Tracy
// ---------------------------------------------------------------------------
$logDir = $projectRoot . $ds . 'app' . $ds . 'log';
if (!is_dir($logDir)) {
    mkdir($logDir, 0775, true);
}

if ($config->isDebug()) {
    Debugger::enable(Debugger::Development);
} else {
    Debugger::enable(Debugger::Production);
}
Debugger::$logDirectory = $logDir;
Debugger::$strictMode = true;

if (Debugger::$showBar === true && PHP_SAPI !== 'cli' && class_exists(TracyExtensionLoader::class)) {
    new TracyExtensionLoader($app);
}

// ---------------------------------------------------------------------------
// Database (SimplePdo) — optional if driver is empty
// ---------------------------------------------------------------------------
$db = null;
if (DatabaseFactory::isEnabled($config)) {
    $db = DatabaseFactory::create($config);
    // Optional Flight::db() for ecosystem code; app layer should inject SimplePdo
    $app->map('db', function () use ($db) {
        return $db;
    });
}

// ---------------------------------------------------------------------------
// Views (PHP natif via flight\template\View)
// ---------------------------------------------------------------------------
$view = $app->view();
$view->set('csp_nonce', $nonce);
$view->set('app_env', $config->env());
// Always trailing slash so $base_url . 'posts' joins correctly under subpaths
$view->set('base_url', $config->baseUrl());

// ---------------------------------------------------------------------------
// Session (flightphp/session)
// ---------------------------------------------------------------------------
$sessionOptions = [
    'prefix' => (string) $config->get('session.prefix', 'flight_sess_'),
    'auto_commit' => true,
];
$savePath = $config->get('session.save_path');
if ($savePath !== null && $savePath !== '') {
    $sessionOptions['save_path'] = (string) $savePath;
}
// Defer session start on CLI
if (PHP_SAPI === 'cli') {
    $sessionOptions['start_session'] = false;
}
$session = new Session($sessionOptions);

// Auth state for the layout (header menu / logout form). Controllers pass
// their own csrf_token when they render a form.
$utilisateurConnecte = $session->get('utilisateur');
$view->set('utilisateur_connecte', $utilisateurConnecte);
if (is_array($utilisateurConnecte)) {
    $view->set('csrf_token', (new CsrfToken())->token($session));
}

// ---------------------------------------------------------------------------
// Dice + Engine substitutions (required — see Flight DI docs)
// ---------------------------------------------------------------------------
$container = new Dice();

// Critical: reuse the same Engine instance; do not construct a new one
$substitutions = [
    Engine::class => $app,
    Config::class => $config,
    Session::class => $session,
];

if ($db instanceof SimplePdo) {
    $substitutions[SimplePdo::class] = $db;
}

$container = $container->addRule('*', [
    'substitutions' => $substitutions,
]);

// Shared rules for classes resolved by name (belt + suspenders)
$container = $container->addRule(Config::class, ['shared' => true]);
$container = $container->addRule(Session::class, ['shared' => true]);
// E-mail boundary: swap LogMailer for a real SMTP mailer later.
$container = $container->addRule(Mailer::class, ['instanceOf' => LogMailer::class]);
if ($db instanceof SimplePdo) {
    $container = $container->addRule(SimplePdo::class, ['shared' => true]);
}

$app->registerContainerHandler(function ($class, $params) use ($container) {
    return $container->create($class, $params);
});

// Helper for non-route code: $app->make(SomeClass::class)
$app->map('make', function ($class, $params = []) use ($container) {
    return $container->create($class, $params);
});

// ---------------------------------------------------------------------------
// Custom 403 / 404 HTML error pages (skipped for /api/* routes)
// ---------------------------------------------------------------------------
$renderErreurHtml = static function (int $code, string $message) use ($app): void {
    $template = $code === 403 ? 'erreurs/403' : 'erreurs/404';
    $html = $app->view()->fetch($template, ['message' => $message]);
    $response = $app->response();
    $response->clearBody();
    $response->status($code);
    $response->header('Content-Type', 'text/html; charset=UTF-8');
    $response->write($html);
    $response->send();
};

$app->map('notFound', function () use ($app, $renderErreurHtml): void {
    $url = (string) $app->request()->url;
    if (Reponse::urlEstApi($url)) {
        (new Reponse($app))->routeIntrouvable();
        return;
    }

    $renderErreurHtml(404, '');
});

$app->map('halt', function (int $code = 200, string $message = '', bool $actuallyExit = true) use ($app, $renderErreurHtml): void {
    $url = (string) $app->request()->url;
    if (in_array($code, [403, 404], true) && strpos($url, '/api/') !== 0 && $url !== '/api') {
        if ($app->response()->getHeader('Cache-Control') === null) {
            $app->response()->cache(0);
        }
        $renderErreurHtml($code, $message);
        if ($actuallyExit === true) {
            exit();
        }
        return;
    }

    $app->_halt($code, $message, $actuallyExit);
});
