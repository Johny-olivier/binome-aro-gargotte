<?php

namespace app\models;

use DomainException;

class OrderModel
{
    private $db;

    private const STATUSES = ['draft', 'validated', 'delivered', 'cancelled'];

    private const SORTS = [
        'created_at' => 'o.created_at',
        'total' => 'o.total',
        'status' => 'o.status',
        'customer' => 'c.name',
    ];

    public function __construct($db)
    {
        $this->db = $db;
    }

    public static function statuses(): array
    {
        return self::STATUSES;
    }

    public static function canTransition(string $from, string $to): bool
    {
        return ($from === 'draft' && $to === 'validated')
            || ($from === 'validated' && $to === 'delivered');
    }

    public function paginate(
        array $filters,
        ?int $onlyUserId,
        string $sort,
        string $direction,
        int $limit,
        int $offset
    ): array {
        [$where, $params] = $this->buildWhere($filters, $onlyUserId);
        $sortColumn = self::SORTS[$sort] ?? self::SORTS['created_at'];
        $direction = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';

        $sql = 'SELECT o.*, c.name AS customer_name, u.name AS user_name
                FROM orders o
                JOIN customers c ON c.id = o.customer_id
                JOIN users u ON u.id = o.user_id '
            . $where
            . ' ORDER BY ' . $sortColumn . ' ' . $direction . ', o.id DESC'
            . ' LIMIT ' . $limit . ' OFFSET ' . $offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function count(array $filters, ?int $onlyUserId): int
    {
        [$where, $params] = $this->buildWhere($filters, $onlyUserId);
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM orders o JOIN customers c ON c.id = o.customer_id ' . $where
        );
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function sum(array $filters, ?int $onlyUserId): array
    {
        [$where, $params] = $this->buildWhere($filters, $onlyUserId);
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(o.total), 0) AS total,
                    COALESCE(SUM(CASE WHEN o.status IN ('validated', 'delivered') THEN o.total ELSE 0 END), 0) AS revenue
             FROM orders o
             JOIN customers c ON c.id = o.customer_id "
            . $where
        );
        $stmt->execute($params);
        $row = $stmt->fetch() ?: [];
        return [
            'total' => (float) ($row['total'] ?? 0),
            'revenue' => (float) ($row['revenue'] ?? 0),
        ];
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT o.*, c.name AS customer_name, c.phone AS customer_phone,
                    c.email AS customer_email, c.deleted_at AS customer_deleted_at,
                    u.name AS user_name
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             JOIN users u ON u.id = o.user_id
             WHERE o.id = ?'
        );
        $stmt->execute([$id]);
        $order = $stmt->fetch();
        return $order ?: null;
    }

    public function getLines(int $orderId): array
    {
        $stmt = $this->db->prepare(
            'SELECT ol.*, p.name AS product_name, c.name AS category_name
             FROM order_lines ol
             JOIN products p ON p.id = ol.product_id
             JOIN categories c ON c.id = p.category_id
             WHERE ol.order_id = ?
             ORDER BY c.name ASC, p.name ASC'
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    /**
     * Valide les données d'une commande. Utilisé par les formulaires web et l'API.
     * Retourne les erreurs et les quantités regroupées par identifiant de produit.
     */
    public function validateOrderInput(int $customerId, $rawLines): array
    {
        $errors = [];
        $quantities = [];

        $customer = $this->db->prepare(
            'SELECT COUNT(*) FROM customers WHERE id = ? AND deleted_at IS NULL'
        );
        $customer->execute([$customerId]);
        if ($customerId <= 0 || (int) $customer->fetchColumn() === 0) {
            $errors['customer_id'] = 'Choisissez un client actif.';
        }

        if (!is_array($rawLines) || $rawLines === []) {
            $errors['lines'] = 'Ajoutez au moins une ligne de commande.';
            return ['errors' => $errors, 'quantities' => $quantities];
        }

        if (count($rawLines) > 30) {
            $errors['lines'] = 'Une commande ne peut pas dépasser 30 lignes.';
        }

        $productIds = [];
        foreach ($rawLines as $line) {
            if (!is_array($line)) {
                continue;
            }
            $productId = filter_var($line['product_id'] ?? null, FILTER_VALIDATE_INT);
            if ($productId !== false && $productId > 0) {
                $productIds[] = $productId;
            }
        }

        $available = [];
        if ($productIds !== []) {
            $placeholders = implode(', ', array_fill(0, count($productIds), '?'));
            $stmt = $this->db->prepare(
                'SELECT p.id FROM products p
                 JOIN categories c ON c.id = p.category_id
                 WHERE p.deleted_at IS NULL AND c.deleted_at IS NULL
                   AND p.id IN (' . $placeholders . ')'
            );
            $stmt->execute($productIds);
            foreach ($stmt->fetchAll() as $product) {
                $available[(int) $product['id']] = true;
            }
        }

        foreach ($rawLines as $index => $line) {
            if (!is_array($line)) {
                $errors['lines.' . $index] = 'Ligne de commande invalide.';
                continue;
            }

            $productId = filter_var($line['product_id'] ?? null, FILTER_VALIDATE_INT);
            $productId = $productId === false ? 0 : (int) $productId;
            $quantity = trim((string) ($line['quantity'] ?? ''));

            // Une ligne complètement vide du formulaire web est ignorée.
            if ($productId <= 0 && $quantity === '') {
                continue;
            }

            if ($productId <= 0) {
                $errors['lines.' . $index] = 'Choisissez un produit pour cette ligne.';
                continue;
            }

            if (!isset($available[$productId])) {
                $errors['lines.' . $index] = 'Ce produit n’est plus disponible.';
                continue;
            }

            if (!preg_match('/^\d+$/', $quantity) || (int) $quantity < 1 || (int) $quantity > 99) {
                $errors['lines.' . $index] = 'Indiquez une quantité entre 1 et 99.';
                continue;
            }

            $quantities[$productId] = ($quantities[$productId] ?? 0) + (int) $quantity;
            if ($quantities[$productId] > 99) {
                $errors['lines.' . $index] = 'La quantité totale d’un même produit ne peut pas dépasser 99.';
            }
        }

        if ($quantities === [] && !isset($errors['lines'])) {
            $errors['lines'] = 'Ajoutez au moins une ligne de commande.';
        }

        return ['errors' => $errors, 'quantities' => $quantities];
    }

    /**
     * Crée une commande brouillon. Les prix sont relus en base, jamais envoyés par le client.
     *
     * @param array<int,int> $quantities product_id => quantity
     */
    public function create(int $customerId, int $userId, array $quantities): int
    {
        $this->assertCustomerActive($customerId);
        $now = date('Y-m-d H:i:s');

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO orders (customer_id, user_id, status, total, created_at, updated_at)
                 VALUES (?, ?, ?, 0, ?, ?)'
            );
            $stmt->execute([$customerId, $userId, 'draft', $now, $now]);
            $orderId = (int) $this->db->lastInsertId();

            $this->writeLines($orderId, $quantities);
            $this->insertHistory($orderId, null, 'draft', $userId, $now);
            $this->db->commit();
            return $orderId;
        } catch (\Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    /**
     * Remplace les lignes d'une commande brouillon.
     *
     * @param array<int,int> $quantities product_id => quantity
     */
    public function update(int $orderId, int $customerId, array $quantities): void
    {
        $this->assertCustomerActive($customerId);
        $now = date('Y-m-d H:i:s');

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'UPDATE orders SET customer_id = ?, updated_at = ? WHERE id = ?'
            );
            $stmt->execute([$customerId, $now, $orderId]);

            $delete = $this->db->prepare('DELETE FROM order_lines WHERE order_id = ?');
            $delete->execute([$orderId]);

            $this->writeLines($orderId, $quantities);
            $this->db->commit();
        } catch (\Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    public function updateStatus(int $orderId, string $status, ?int $userId = null): bool
    {
        if (!in_array($status, self::STATUSES, true)) {
            return false;
        }
        $order = $this->getById($orderId);
        if ($order === null || !self::canTransition((string) $order['status'], $status)) {
            return false;
        }
        $old = (string) $order['status'];
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "UPDATE orders SET status = ?, updated_at = datetime('now', 'localtime') WHERE id = ?"
            );
            $stmt->execute([$status, $orderId]);
            $this->insertHistory($orderId, $old, $status, $userId, date('Y-m-d H:i:s'));
            $this->db->commit();
            return true;
        } catch (\Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    public function cancel(int $orderId, ?int $userId = null): bool
    {
        $order = $this->getById($orderId);
        if ($order === null || !in_array($order['status'], ['draft', 'validated'], true)) {
            return false;
        }
        $old = (string) $order['status'];
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "UPDATE orders SET status = 'cancelled', updated_at = datetime('now', 'localtime')
                 WHERE id = ? AND status IN ('draft', 'validated')"
            );
            $ok = $stmt->execute([$orderId]);
            if ($ok) {
                $this->insertHistory($orderId, $old, 'cancelled', $userId, date('Y-m-d H:i:s'));
            }
            $this->db->commit();
            return $ok;
        } catch (\Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    /** Supprime uniquement une commande encore au statut brouillon. */
    public function deleteDraft(int $orderId): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM orders WHERE id = ? AND status = 'draft'"
        );
        $stmt->execute([$orderId]);
        return $stmt->rowCount() > 0;
    }

    public function getHistory(int $orderId): array
    {
        $stmt = $this->db->prepare(
            'SELECT h.*, u.name AS changed_by_name
             FROM order_status_history h
             LEFT JOIN users u ON u.id = h.changed_by
             WHERE h.order_id = ?
             ORDER BY h.created_at ASC, h.id ASC'
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    private function insertHistory(int $orderId, ?string $oldStatus, string $newStatus, ?int $userId, string $now): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO order_status_history (order_id, old_status, new_status, changed_by, created_at) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$orderId, $oldStatus, $newStatus, $userId, $now]);
    }

    public function forCustomer(int $customerId, int $limit = 10, ?int $onlyUserId = null): array
    {
        $sql = 'SELECT o.*, (SELECT COUNT(*) FROM order_lines ol WHERE ol.order_id = o.id) AS line_count
                FROM orders o
                WHERE o.customer_id = ?';
        $params = [$customerId];
        if ($onlyUserId !== null) {
            $sql .= ' AND o.user_id = ?';
            $params[] = $onlyUserId;
        }
        $sql .= ' ORDER BY o.created_at DESC LIMIT ' . max(1, $limit);

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function customerStats(int $customerId, ?int $onlyUserId = null): array
    {
        $sql = "SELECT COUNT(*) AS orders_count,
                       COALESCE(SUM(CASE WHEN status IN ('validated', 'delivered') THEN total ELSE 0 END), 0) AS revenue,
                       MAX(created_at) AS last_order_at
                FROM orders
                WHERE customer_id = ?";
        $params = [$customerId];
        if ($onlyUserId !== null) {
            $sql .= ' AND user_id = ?';
            $params[] = $onlyUserId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch() ?: [];

        return [
            'orders_count' => (int) ($row['orders_count'] ?? 0),
            'revenue' => (float) ($row['revenue'] ?? 0),
            'last_order_at' => $row['last_order_at'] ?? null,
        ];
    }

    public function recentForProduct(int $productId, int $limit = 6, ?int $onlyUserId = null): array
    {
        $sql = 'SELECT o.id, o.status, o.created_at, ol.quantity, ol.unit_price,
                       c.name AS customer_name
                FROM order_lines ol
                JOIN orders o ON o.id = ol.order_id
                JOIN customers c ON c.id = o.customer_id
                WHERE ol.product_id = ?';
        $params = [$productId];
        if ($onlyUserId !== null) {
            $sql .= ' AND o.user_id = ?';
            $params[] = $onlyUserId;
        }
        $sql .= ' ORDER BY o.created_at DESC LIMIT ' . max(1, $limit);

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function summary(string $from, string $to): array
    {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(CASE WHEN status IN ('validated', 'delivered') THEN total ELSE 0 END), 0) AS revenue,
                    COUNT(*) AS orders_count,
                    COALESCE(SUM(CASE WHEN status IN ('draft', 'validated') THEN 1 ELSE 0 END), 0) AS pending_count,
                    COALESCE(SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END), 0) AS delivered_count,
                    COALESCE(SUM(CASE WHEN status IN ('validated', 'delivered') THEN 1 ELSE 0 END), 0) AS paid_orders
             FROM orders
             WHERE date(created_at) BETWEEN ? AND ?"
        );
        $stmt->execute([$from, $to]);
        $row = $stmt->fetch() ?: [];

        $revenue = (float) ($row['revenue'] ?? 0);
        $paidOrders = (int) ($row['paid_orders'] ?? 0);

        return [
            'revenue' => $revenue,
            'orders_count' => (int) ($row['orders_count'] ?? 0),
            'pending_count' => (int) ($row['pending_count'] ?? 0),
            'delivered_count' => (int) ($row['delivered_count'] ?? 0),
            'paid_orders' => $paidOrders,
            'average_ticket' => $paidOrders > 0 ? $revenue / $paidOrders : 0.0,
        ];
    }

    public function dailyRevenue(string $from, string $to): array
    {
        $stmt = $this->db->prepare(
            "SELECT date(created_at) AS day,
                    COALESCE(SUM(CASE WHEN status IN ('validated', 'delivered') THEN total ELSE 0 END), 0) AS revenue,
                    COUNT(*) AS orders_count
             FROM orders
             WHERE date(created_at) BETWEEN ? AND ?
             GROUP BY date(created_at)
             ORDER BY day ASC"
        );
        $stmt->execute([$from, $to]);
        return $stmt->fetchAll();
    }

    public function lateOrders(): array
    {
        return $this->db->query(
            "SELECT o.id, o.created_at, o.total, c.name AS customer_name
             FROM orders o JOIN customers c ON c.id = o.customer_id
             WHERE o.status = 'validated'
               AND datetime(o.created_at) <= datetime('now', 'localtime', '-2 hours')
             ORDER BY o.created_at ASC"
        )->fetchAll();
    }

    public function pending(int $limit = 6): array
    {
        $stmt = $this->db->prepare(
            'SELECT o.*, c.name AS customer_name
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             WHERE o.status IN (\'draft\', \'validated\')
             ORDER BY o.created_at ASC
             LIMIT ' . max(1, $limit)
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function pendingCount(): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(*) FROM orders WHERE status IN ('draft', 'validated')"
        )->fetchColumn();
    }

    private function writeLines(int $orderId, array $quantities): void
    {
        $quantities = array_filter($quantities, static function ($quantity, $productId) {
            return (int) $productId > 0 && (int) $quantity > 0;
        }, ARRAY_FILTER_USE_BOTH);

        if ($quantities === []) {
            throw new DomainException('Ajoutez au moins un produit à la commande.');
        }

        $ids = array_map('intval', array_keys($quantities));
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare(
            'SELECT id, price FROM products
             WHERE deleted_at IS NULL AND id IN (' . $placeholders . ')'
        );
        $stmt->execute($ids);

        $products = [];
        foreach ($stmt->fetchAll() as $product) {
            $products[(int) $product['id']] = (float) $product['price'];
        }

        $insert = $this->db->prepare(
            'INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)'
        );
        $total = 0.0;
        foreach ($quantities as $productId => $quantity) {
            $productId = (int) $productId;
            $quantity = (int) $quantity;
            if (!isset($products[$productId])) {
                throw new DomainException('Un produit sélectionné n’est plus disponible.');
            }
            if ($quantity < 1 || $quantity > 99) {
                throw new DomainException('Chaque quantité doit être comprise entre 1 et 99.');
            }
            $unitPrice = $products[$productId];
            $insert->execute([$orderId, $productId, $quantity, $unitPrice]);
            $total += $unitPrice * $quantity;
        }

        $update = $this->db->prepare('UPDATE orders SET total = ? WHERE id = ?');
        $update->execute([round($total, 2), $orderId]);
    }

    private function assertCustomerActive(int $customerId): void
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM customers WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$customerId]);
        if ((int) $stmt->fetchColumn() === 0) {
            throw new DomainException('Le client sélectionné n’existe plus.');
        }
    }

    private function buildWhere(array $filters, ?int $onlyUserId): array
    {
        $conditions = ['1 = 1'];
        $params = [];

        if ($onlyUserId !== null) {
            $conditions[] = 'o.user_id = ?';
            $params[] = $onlyUserId;
        }

        if (!empty($filters['late'])) {
            $conditions[] = "o.status = 'validated' AND datetime(o.created_at) <= datetime('now', 'localtime', '-2 hours')";
        }

        $status = (string) ($filters['status'] ?? '');
        if (in_array($status, self::STATUSES, true)) {
            $conditions[] = 'o.status = ?';
            $params[] = $status;
        }

        $customerId = (int) ($filters['customer_id'] ?? 0);
        if ($customerId > 0) {
            $conditions[] = 'o.customer_id = ?';
            $params[] = $customerId;
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $conditions[] = "(c.name LIKE ? ESCAPE '\\' OR c.phone LIKE ? ESCAPE '\\' OR CAST(o.id AS TEXT) LIKE ? ESCAPE '\\')";
            $term = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
            array_push($params, $term, $term, $term);
        }

        $dateFrom = (string) ($filters['date_from'] ?? '');
        if ($this->isValidDate($dateFrom)) {
            $conditions[] = 'date(o.created_at) >= ?';
            $params[] = $dateFrom;
        }

        $dateTo = (string) ($filters['date_to'] ?? '');
        if ($this->isValidDate($dateTo)) {
            $conditions[] = 'date(o.created_at) <= ?';
            $params[] = $dateTo;
        }

        return ['WHERE ' . implode(' AND ', $conditions), $params];
    }

    private function isValidDate(string $date): bool
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches)) {
            return false;
        }
        return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]);
    }
}
