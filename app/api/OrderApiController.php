<?php

namespace app\api;

use app\models\OrderModel;
use flight\Engine;
use Flight;

abstract class OrderApiController
{
    protected Engine $app;

    public function __construct($app)
    {
        $this->app = $app;
    }

    protected function model(): OrderModel
    {
        return new OrderModel(Flight::db());
    }

    /** Les utilisateurs voient leurs commandes ; les gestionnaires voient tout. */
    protected function onlyUserId(): ?int
    {
        return is_manager() ? null : (int) current_user()['id'];
    }

    protected function peutAcceder(array $order): bool
    {
        return is_manager() || (int) $order['user_id'] === (int) current_user()['id'];
    }

    protected function lireCorpsJson(): ?array
    {
        $data = json_decode(Flight::request()->getBody(), true);
        return is_array($data) ? $data : null;
    }

    protected function avecLignes(OrderModel $model, array $order): array
    {
        $order['lines'] = $model->getLines((int) $order['id']);
        return $order;
    }

    protected function valider(OrderModel $model, array $data): array
    {
        $customerId = filter_var($data['customer_id'] ?? null, FILTER_VALIDATE_INT);
        $customerId = $customerId === false ? 0 : (int) $customerId;
        return $model->validateOrderInput($customerId, $data['lines'] ?? null);
    }

    protected function customerId(array $data): int
    {
        $customerId = filter_var($data['customer_id'] ?? null, FILTER_VALIDATE_INT);
        return $customerId === false ? 0 : (int) $customerId;
    }
}
