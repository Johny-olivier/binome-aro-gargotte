<?php

namespace app\api\v2;

use Flight;

class OrderPresenterV2
{
    public static function presenter(array $order): array
    {
        $appSettings = Flight::get('app');
        $currency = is_array($appSettings) && !empty($appSettings['devise_code'])
            ? (string) $appSettings['devise_code']
            : 'EUR';

        $data = [
            'id' => (int) $order['id'],
            'client' => [
                'id' => (int) $order['customer_id'],
                'nom' => $order['customer_name'] ?? null,
            ],
            'utilisateur' => $order['user_name'] ?? null,
            'statut' => (string) $order['status'],
            'montant' => [
                'valeur' => (float) $order['total'],
                'devise' => $currency,
            ],
            'date_commande' => $order['created_at'],
            'date_modification' => $order['updated_at'],
        ];

        if (isset($order['lines']) && is_array($order['lines'])) {
            $data['lignes'] = [];
            foreach ($order['lines'] as $line) {
                $data['lignes'][] = [
                    'id' => (int) $line['id'],
                    'produit_id' => (int) $line['product_id'],
                    'produit' => $line['product_name'],
                    'categorie' => $line['category_name'],
                    'quantite' => (int) $line['quantity'],
                    'prix_unitaire' => [
                        'valeur' => (float) $line['unit_price'],
                        'devise' => $currency,
                    ],
                ];
            }
        }

        return $data;
    }
}
