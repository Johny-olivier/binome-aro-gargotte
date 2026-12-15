<?php

declare(strict_types=1);

/**
 * Configuration d'exemple versionnée.
 * Copier ce fichier vers config.php puis adapter si nécessaire.
 * Le fichier config.php n'est jamais commité.
 */

date_default_timezone_set('Indian/Antananarivo');
error_reporting(E_ALL);

if (function_exists('mb_internal_encoding') === true) {
    mb_internal_encoding('UTF-8');
}

if (function_exists('setlocale') === true) {
    setlocale(LC_ALL, 'fr_FR.UTF-8');
}

if (empty($app) === true) {
    $app = Flight::app();
}

$app->path(__DIR__ . '/../..');
$app->set('flight.base_url', '/');
$app->set('flight.case_sensitive', false);
$app->set('flight.log_errors', true);
$app->set('flight.handle_errors', true);
$app->set('flight.views.path', __DIR__ . '/../views');
$app->set('flight.views.extension', '.php');
$app->set('flight.content_length', false);
$app->set('flight.debug', false);

return [
    'app' => [
        'nom' => 'Gargotte',
        'devise' => '€',
        'devise_code' => 'EUR',
        'debug' => false,
        'fuseau_horaire' => 'Indian/Antananarivo',
    ],
    'database' => [
        'file_path' => dirname(__DIR__, 2) . '/database/gargotte.sqlite',
        'user' => null,
        'password' => null,
    ],
    'session' => [
        'duree_inactivite' => 1800,
        'duree_maximale' => 28800,
    ],
];
