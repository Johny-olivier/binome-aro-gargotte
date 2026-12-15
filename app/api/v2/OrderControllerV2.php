<?php

namespace app\api\v2;

use app\api\OrderApiController;
use app\api\Reponse;
use app\models\OrderModel;
use DomainException;
use Flight;

class OrderControllerV2 extends OrderApiController
{
    public function lister(): void
    {
        $query = Flight::request()->query;
        $page = max(1, (int) ($query->page ?? 1));
        $limite = (int) ($query->limite ?? 10);
        $limite = max(1, min(100, $limite));
        $decalage = ($page - 1) * $limite;
        $statut = trim((string) ($query->statut ?? ''));

        if ($statut !== '' && !in_array($statut, OrderModel::statuses(), true)) {
            Reponse::erreurV2(
                'VALIDATION',
                'Le statut demandé est invalide.',
                ['statut' => 'Valeur autorisée : draft, validated, delivered ou cancelled.']
            );
            return;
        }

        $filters = $statut === '' ? [] : ['status' => $statut];
        $model = $this->model();
        $scope = $this->onlyUserId();
        $total = $model->count($filters, $scope);
        $orders = $model->paginate(
            $filters,
            $scope,
            'created_at',
            'desc',
            $limite,
            $decalage
        );

        $data = array_map([OrderPresenterV2::class, 'presenter'], $orders);
        Reponse::ok([
            'data' => $data,
            'meta' => [
                'page' => $page,
                'limite' => $limite,
                'total' => $total,
            ],
        ]);
    }

    public function lire($id): void
    {
        $model = $this->model();
        $order = $model->getById((int) $id);

        if ($order === null) {
            Reponse::erreurV2('NOT_FOUND', 'Commande introuvable.', [], 404);
            return;
        }
        if (!$this->peutAcceder($order)) {
            Reponse::erreurV2('FORBIDDEN', 'Accès interdit à cette commande.', [], 403);
            return;
        }

        $order = $this->avecLignes($model, $order);
        Reponse::ok(['data' => OrderPresenterV2::presenter($order)]);
    }

    public function creer(): void
    {
        $data = $this->lireCorpsJson();
        if ($data === null) {
            Reponse::erreurV2('INVALID_JSON', 'Corps JSON invalide.');
            return;
        }

        $model = $this->model();
        $validation = $this->valider($model, $data);
        if ($validation['errors'] !== []) {
            Reponse::erreurV2('VALIDATION', 'Les données envoyées sont invalides.', $validation['errors']);
            return;
        }

        try {
            $id = $model->create(
                $this->customerId($data),
                (int) current_user()['id'],
                $validation['quantities']
            );
        } catch (DomainException $exception) {
            Reponse::erreurV2('VALIDATION', $exception->getMessage(), ['global' => $exception->getMessage()]);
            return;
        }

        audit('order_created', 'order', $id, 'Commande créée depuis l’API v2.');
        Flight::response()->header('Location', '/api/v2/orders/' . $id);
        $order = $model->getById($id);
        $order = $this->avecLignes($model, $order);
        Reponse::ok(['data' => OrderPresenterV2::presenter($order)], 201);
    }

    public function modifier($id): void
    {
        $model = $this->model();
        $order = $model->getById((int) $id);

        if ($order === null) {
            Reponse::erreurV2('NOT_FOUND', 'Commande introuvable.', [], 404);
            return;
        }
        if (!$this->peutAcceder($order)) {
            Reponse::erreurV2('FORBIDDEN', 'Accès interdit à cette commande.', [], 403);
            return;
        }
        if ($order['status'] !== 'draft') {
            Reponse::erreurV2('INVALID_STATE', 'Seule une commande brouillon peut être modifiée.', [], 400);
            return;
        }

        $data = $this->lireCorpsJson();
        if ($data === null) {
            Reponse::erreurV2('INVALID_JSON', 'Corps JSON invalide.');
            return;
        }

        $validation = $this->valider($model, $data);
        if ($validation['errors'] !== []) {
            Reponse::erreurV2('VALIDATION', 'Les données envoyées sont invalides.', $validation['errors']);
            return;
        }

        try {
            $model->update((int) $id, $this->customerId($data), $validation['quantities']);
        } catch (DomainException $exception) {
            Reponse::erreurV2('VALIDATION', $exception->getMessage(), ['global' => $exception->getMessage()]);
            return;
        }

        audit('order_updated', 'order', (int) $id, 'Commande modifiée depuis l’API v2.');
        $updated = $model->getById((int) $id);
        $updated = $this->avecLignes($model, $updated);
        Reponse::ok(['data' => OrderPresenterV2::presenter($updated)]);
    }

    public function supprimer($id): void
    {
        $model = $this->model();
        $order = $model->getById((int) $id);

        if ($order === null) {
            Reponse::erreurV2('NOT_FOUND', 'Commande introuvable.', [], 404);
            return;
        }
        if (!$this->peutAcceder($order)) {
            Reponse::erreurV2('FORBIDDEN', 'Accès interdit à cette commande.', [], 403);
            return;
        }
        if (!$model->deleteDraft((int) $id)) {
            Reponse::erreurV2(
                'INVALID_STATE',
                'Seule une commande brouillon peut être supprimée.',
                [],
                400
            );
            return;
        }

        audit('order_deleted', 'order', (int) $id, 'Brouillon supprimé depuis l’API v2.');
        Flight::response()->status(204);
    }
}
