<?php

namespace app\controllers;

use app\models\CustomerModel;
use app\models\OrderModel;
use app\models\ProductModel;
use DomainException;
use flight\Engine;
use Flight;

class OrderController
{
    protected Engine $app;

    public function __construct($app)
    {
        $this->app = $app;
    }

    public function index(): void
    {
        $filters = [
            'search' => trim((string) (Flight::request()->query->search ?? '')),
            'status' => (string) (Flight::request()->query->statut ?? ''),
            'customer_id' => (int) (Flight::request()->query->client ?? 0),
            'date_from' => (string) (Flight::request()->query->du ?? ''),
            'date_to' => (string) (Flight::request()->query->au ?? ''),
            'late' => (int) (Flight::request()->query->retard ?? 0) === 1,
        ];
        $sort = (string) (Flight::request()->query->sort ?? 'created_at');
        $direction = strtolower((string) (Flight::request()->query->direction ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $page = max(1, (int) (Flight::request()->query->page ?? 1));
        $onlyUserId = is_manager() ? null : (int) current_user()['id'];

        $model = new OrderModel(Flight::db());
        $total = $model->count($filters, $onlyUserId);
        $pagination = paginate($total, $page, 8);
        $orders = $model->paginate(
            $filters,
            $onlyUserId,
            $sort,
            $direction,
            $pagination['per_page'],
            $pagination['offset']
        );
        $totals = $model->sum($filters, $onlyUserId);

        $customerModel = new CustomerModel(Flight::db());
        page('orders/list', [
            'page_title' => 'Commandes',
            'active' => 'orders',
            'breadcrumbs' => [['label' => 'Commandes']],
            'commandes' => $orders,
            'filters' => $filters,
            'sort' => $sort,
            'direction' => $direction,
            'pagination' => $pagination,
            'totaux' => $totals,
            'clients' => $customerModel->allActive(),
            'only_mine' => $onlyUserId !== null,
        ]);
    }

    public function create(): void
    {
        $customerId = (int) (Flight::request()->query->client ?? 0);
        $this->renderForm(null, [
            'values' => [
                'customer_id' => $customerId > 0 ? (string) $customerId : '',
                'lines' => [['product_id' => '', 'quantity' => '1']],
            ],
            'errors' => [],
        ]);
    }

    public function store(): void
    {
        csrf_check();
        $data = $this->validatedData();
        if ($data['errors'] !== []) {
            Flight::response()->status(422);
            $this->renderForm(null, $data);
            return;
        }

        try {
            $model = new OrderModel(Flight::db());
            $id = $model->create(
                (int) $data['values']['customer_id'],
                (int) current_user()['id'],
                $data['quantities']
            );
            audit('order_created', 'order', $id, 'Commande créée en brouillon.');
            flash('success', 'La commande #' . $id . ' a été créée en brouillon.');
            Flight::redirect('/admin/orders/' . $id);
        } catch (DomainException $exception) {
            Flight::response()->status(422);
            $data['errors']['global'] = $exception->getMessage();
            $this->renderForm(null, $data);
        }
    }

    public function show($id): void
    {
        $model = new OrderModel(Flight::db());
        $order = $model->getById((int) $id);
        if ($order === null) {
            $this->notFound();
            return;
        }
        require_order_access((int) $order['user_id']);

        page('orders/detail', [
            'page_title' => 'Commande #' . $order['id'],
            'active' => 'orders',
            'breadcrumbs' => [
                ['label' => 'Commandes', 'url' => '/admin/orders'],
                ['label' => 'Commande #' . $order['id']],
            ],
            'commande' => $order,
            'lignes' => $model->getLines((int) $order['id']),
            'historique' => $model->getHistory((int) $order['id']),
            'peut_modifier' => $order['status'] === 'draft'
                && (is_manager() || (int) $order['user_id'] === (int) current_user()['id']),
        ]);
    }

    public function edit($id): void
    {
        $model = new OrderModel(Flight::db());
        $order = $model->getById((int) $id);
        if ($order === null) {
            $this->notFound();
            return;
        }
        require_order_access((int) $order['user_id']);

        if ($order['status'] !== 'draft') {
            flash('error', 'Seule une commande en brouillon peut être modifiée.');
            Flight::redirect('/admin/orders/' . $id);
            return;
        }

        $lines = [];
        foreach ($model->getLines((int) $id) as $line) {
            $lines[] = [
                'product_id' => (string) $line['product_id'],
                'quantity' => (string) $line['quantity'],
            ];
        }
        if ($lines === []) {
            $lines[] = ['product_id' => '', 'quantity' => '1'];
        }

        $this->renderForm($order, [
            'values' => ['customer_id' => (string) $order['customer_id'], 'lines' => $lines],
            'errors' => [],
        ]);
    }

    public function update($id): void
    {
        csrf_check();
        $model = new OrderModel(Flight::db());
        $order = $model->getById((int) $id);
        if ($order === null) {
            $this->notFound();
            return;
        }
        require_order_access((int) $order['user_id']);

        if ($order['status'] !== 'draft') {
            flash('error', 'Seule une commande en brouillon peut être modifiée.');
            Flight::redirect('/admin/orders/' . $id);
            return;
        }

        $data = $this->validatedData();
        if ($data['errors'] !== []) {
            Flight::response()->status(422);
            $this->renderForm($order, $data);
            return;
        }

        try {
            $model->update((int) $id, (int) $data['values']['customer_id'], $data['quantities']);
            audit('order_updated', 'order', (int) $id, 'Commande brouillon modifiée.');
            flash('success', 'La commande #' . $id . ' a été mise à jour.');
            Flight::redirect('/admin/orders/' . $id);
        } catch (DomainException $exception) {
            Flight::response()->status(422);
            $data['errors']['global'] = $exception->getMessage();
            $this->renderForm($order, $data);
        }
    }

    public function status($id): void
    {
        require_manager();
        csrf_check();
        $model = new OrderModel(Flight::db());
        $order = $model->getById((int) $id);
        if ($order === null) {
            $this->notFound();
            return;
        }

        $target = post_string('status');
        if (!in_array($target, OrderModel::statuses(), true) || !OrderModel::canTransition($order['status'], $target)) {
            flash('error', 'Ce changement de statut n’est pas autorisé.');
            Flight::redirect('/admin/orders/' . $id);
            return;
        }

        $model->updateStatus((int) $id, $target, (int) current_user()['id']);
        audit('order_status_changed', 'order', (int) $id, 'Statut : ' . order_status_label($target) . '.');
        flash('success', 'La commande #' . $id . ' est maintenant : ' . order_status_label($target) . '.');
        Flight::redirect('/admin/orders/' . $id);
    }

    public function cancelConfirm($id): void
    {
        require_manager();
        $model = new OrderModel(Flight::db());
        $order = $model->getById((int) $id);
        if ($order === null) {
            $this->notFound();
            return;
        }
        if (!in_array($order['status'], ['draft', 'validated'], true)) {
            flash('error', 'Cette commande ne peut plus être annulée.');
            Flight::redirect('/admin/orders/' . $id);
            return;
        }

        page('confirm', [
            'page_title' => 'Annuler la commande #' . $order['id'],
            'active' => 'orders',
            'breadcrumbs' => [
                ['label' => 'Commandes', 'url' => '/admin/orders'],
                ['label' => 'Commande #' . $order['id'], 'url' => '/admin/orders/' . $order['id']],
                ['label' => 'Annuler'],
            ],
            'titre' => 'Annuler cette commande ?',
            'message' => 'La commande #' . $order['id'] . ' de ' . $order['customer_name']
                . ' (' . money($order['total']) . ') passera au statut « Annulée ». Cette action est définitive.',
            'action' => '/admin/orders/' . $order['id'] . '/cancel',
            'label_action' => 'Annuler la commande',
            'danger' => true,
            'retour' => '/admin/orders/' . $order['id'],
        ]);
    }

    public function cancel($id): void
    {
        require_manager();
        csrf_check();
        $model = new OrderModel(Flight::db());
        $order = $model->getById((int) $id);
        if ($order === null) {
            $this->notFound();
            return;
        }
        if (!in_array($order['status'], ['draft', 'validated'], true)) {
            flash('error', 'Cette commande ne peut plus être annulée.');
            Flight::redirect('/admin/orders/' . $id);
            return;
        }

        $model->cancel((int) $id, (int) current_user()['id']);
        audit('order_cancelled', 'order', (int) $id, 'Commande annulée.');
        flash('success', 'La commande #' . $id . ' a été annulée.');
        Flight::redirect('/admin/orders/' . $id);
    }

    private function renderForm(?array $order, array $data): void
    {
        $customerModel = new CustomerModel(Flight::db());
        $productModel = new ProductModel(Flight::db());
        page('orders/form', [
            'page_title' => $order === null ? 'Nouvelle commande' : 'Modifier la commande #' . $order['id'],
            'active' => 'orders',
            'breadcrumbs' => [
                ['label' => 'Commandes', 'url' => '/admin/orders'],
                ['label' => $order === null ? 'Nouvelle commande' : 'Commande #' . $order['id'], 'url' => $order === null ? '' : '/admin/orders/' . $order['id']],
                ['label' => $order === null ? 'Créer' : 'Modifier'],
            ],
            'commande' => $order,
            'clients' => $customerModel->allActive(),
            'produits' => $productModel->allActive(),
            'values' => $data['values'],
            'errors' => $data['errors'],
        ]);
    }

    private function validatedData(): array
    {
        $customerId = post_int('customer_id');
        $rawLines = $_POST['lines'] ?? [];
        $values = ['customer_id' => (string) $customerId, 'lines' => []];

        if (is_array($rawLines)) {
            foreach ($rawLines as $line) {
                if (is_array($line)) {
                    $values['lines'][] = [
                        'product_id' => (string) ($line['product_id'] ?? ''),
                        'quantity' => trim((string) ($line['quantity'] ?? '')),
                    ];
                }
            }
        }

        if ($values['lines'] === []) {
            $values['lines'][] = ['product_id' => '', 'quantity' => '1'];
        }

        $model = new OrderModel(Flight::db());
        $validation = $model->validateOrderInput($customerId, $rawLines);

        return [
            'values' => $values,
            'quantities' => $validation['quantities'],
            'errors' => $validation['errors'],
        ];
    }

    private function notFound(): void
    {
        Flight::response()->status(404);
        page('errors/404', [
            'page_title' => 'Commande introuvable',
            'message' => 'Cette commande n’existe pas.',
        ]);
    }
}
