<?php

namespace app\api\v1;

use app\api\OrderApiController;
use app\api\Reponse;
use DomainException;
use Flight;

class OrderControllerV1 extends OrderApiController
{
    public function lister(): void
    {
        $model = $this->model();
        $scope = $this->onlyUserId();
        $total = $model->count([], $scope);
        $orders = $model->paginate([], $scope, 'created_at', 'desc', max(1, $total), 0);

        $data = array_map([OrderPresenterV1::class, 'presenter'], $orders);
        Reponse::ok($data);
    }

    public function lire($id): void
    {
        $model = $this->model();
        $order = $model->getById((int) $id);

        if ($order === null) {
            Reponse::erreur('Commande introuvable.', 404);
            return;
        }
        if (!$this->peutAcceder($order)) {
            Reponse::erreur('Accès interdit à cette commande.', 403);
            return;
        }

        Reponse::ok(OrderPresenterV1::presenter($this->avecLignes($model, $order)));
    }

    public function creer(): void
    {
        $data = $this->lireCorpsJson();
        if ($data === null) {
            Reponse::erreur('Corps JSON invalide.', 400);
            return;
        }

        $model = $this->model();
        $validation = $this->valider($model, $data);
        if ($validation['errors'] !== []) {
            Reponse::validationV1($validation['errors']);
            return;
        }

        try {
            $id = $model->create(
                $this->customerId($data),
                (int) current_user()['id'],
                $validation['quantities']
            );
        } catch (DomainException $exception) {
            Reponse::erreur($exception->getMessage(), 400);
            return;
        }

        audit('order_created', 'order', $id, 'Commande créée depuis l’API v1.');
        Flight::response()->header('Location', '/api/v1/orders/' . $id);
        $order = $model->getById($id);
        Reponse::ok(OrderPresenterV1::presenter($this->avecLignes($model, $order)), 201);
    }

    public function modifier($id): void
    {
        $model = $this->model();
        $order = $model->getById((int) $id);

        if ($order === null) {
            Reponse::erreur('Commande introuvable.', 404);
            return;
        }
        if (!$this->peutAcceder($order)) {
            Reponse::erreur('Accès interdit à cette commande.', 403);
            return;
        }
        if ($order['status'] !== 'draft') {
            Reponse::erreur('Seule une commande brouillon peut être modifiée.', 400);
            return;
        }

        $data = $this->lireCorpsJson();
        if ($data === null) {
            Reponse::erreur('Corps JSON invalide.', 400);
            return;
        }

        $validation = $this->valider($model, $data);
        if ($validation['errors'] !== []) {
            Reponse::validationV1($validation['errors']);
            return;
        }

        try {
            $model->update((int) $id, $this->customerId($data), $validation['quantities']);
        } catch (DomainException $exception) {
            Reponse::erreur($exception->getMessage(), 400);
            return;
        }

        audit('order_updated', 'order', (int) $id, 'Commande modifiée depuis l’API v1.');
        $updated = $model->getById((int) $id);
        Reponse::ok(OrderPresenterV1::presenter($this->avecLignes($model, $updated)));
    }

    public function supprimer($id): void
    {
        $model = $this->model();
        $order = $model->getById((int) $id);

        if ($order === null) {
            Reponse::erreur('Commande introuvable.', 404);
            return;
        }
        if (!$this->peutAcceder($order)) {
            Reponse::erreur('Accès interdit à cette commande.', 403);
            return;
        }
        if (!$model->deleteDraft((int) $id)) {
            Reponse::erreur('Seule une commande brouillon peut être supprimée.', 400);
            return;
        }

        audit('order_deleted', 'order', (int) $id, 'Brouillon supprimé depuis l’API v1.');
        Flight::response()->status(204);
    }
}
