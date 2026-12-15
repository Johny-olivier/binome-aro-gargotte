<?php

namespace app\api;

use Flight;

class ApiAuthMiddleware
{
    public function before(): void
    {
        if (empty($_SESSION['user_id'])) {
            Flight::jsonHalt([
                'erreur' => 'Authentification requise.',
            ], 401);
            return;
        }

        $config = Flight::get('session_config');
        $idleLimit = (int) ($config['duree_inactivite'] ?? 1800);
        $maxLimit = (int) ($config['duree_maximale'] ?? 28800);
        $now = time();

        $expired = !empty($_SESSION['last_activity'])
            && $now - (int) $_SESSION['last_activity'] > $idleLimit;
        $expired = $expired || (!empty($_SESSION['login_time'])
            && $now - (int) $_SESSION['login_time'] > $maxLimit);

        if ($expired) {
            $_SESSION = [];
            session_regenerate_id(true);
            Flight::jsonHalt([
                'erreur' => 'Votre session a expiré. Reconnectez-vous.',
            ], 401);
            return;
        }

        $_SESSION['last_activity'] = $now;

        if (empty($_SESSION['email_verified_at'])) {
            Flight::jsonHalt([
                'erreur' => 'Adresse e-mail non vérifiée.',
            ], 403);
            return;
        }
    }
}
