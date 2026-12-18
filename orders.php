<?php
session_start();
require_once 'db.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'create':
        if (empty($_SESSION['user_id'])) {
            jsonResponse(['error' => 'Необходима авторизация'], 401);
        }

        $itemsJson = $_POST['items'] ?? '';
        $items = is_string($itemsJson) ? json_decode($itemsJson, true) : null;
        $fullName = trim(is_string($_POST['full_name'] ?? null) ? $_POST['full_name'] : '');
        $phone = trim(is_string($_POST['phone'] ?? null) ? $_POST['phone'] : '');
        $address = trim(is_string($_POST['address'] ?? null) ? $_POST['address'] : '');
        $comment = trim(is_string($_POST['comment'] ?? null) ? $_POST['comment'] : '');

        if (!is_array($items) || !$items || !$fullName || !$phone || !$address) {
            jsonResponse(['error' => 'Заполните обязательные поля и проверьте состав заказа'], 400);
        }

        // Суммируем повторяющиеся позиции и не доверяем количеству из браузера.
        $quantities = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                jsonResponse(['error' => 'Некорректный состав заказа'], 400);
            }

            $productId = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
            if ($productId === false || $productId < 1 || $quantity === false || $quantity < 1 || $quantity > 9999) {
                jsonResponse(['error' => 'Некорректное количество товара'], 400);
            }

            $quantities[$productId] = ($quantities[$productId] ?? 0) + $quantity;
            if ($quantities[$productId] > 9999) {
                jsonResponse(['error' => 'Слишком большое количество товара'], 400);
            }
        }
        ksort($quantities, SORT_NUMERIC);

        try {
            $pdo->beginTransaction();
            $products = [];
            $total = 0;

            // Блокируем строки на время оформления заказа, чтобы параллельные
            // запросы не могли продать один и тот же остаток.
            $productQuery = $pdo->prepare(
                'SELECT id, name, price, stock FROM products WHERE id = ? FOR UPDATE'
            );

            foreach ($quantities as $productId => $quantity) {
                $productQuery->execute([$productId]);
                $product = $productQuery->fetch();
                if (!$product) {
                    $pdo->rollBack();
                    jsonResponse(['error' => 'Один из товаров больше не доступен'], 409);
                }

                $available = (int)$product['stock'];
                if ($available < $quantity) {
                    $pdo->rollBack();
                    jsonResponse([
                        'error' => sprintf(
                            'Недостаточно товара «%s»: в наличии %d, в заказе %d.',
                            $product['name'],
                            $available,
                            $quantity
                        ),
                        'product_id' => (int)$productId,
                        'available' => $available,
                        'requested' => $quantity
                    ], 409);
                }

                $products[$productId] = $product;
                $total += (float)$product['price'] * $quantity;
            }

            $orderQuery = $pdo->prepare(
                'INSERT INTO orders (user_id, total, full_name, phone, address, comment)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $orderQuery->execute([
                $_SESSION['user_id'], $total, $fullName, $phone, $address, $comment
            ]);
            $orderId = (int)$pdo->lastInsertId();

            $stockQuery = $pdo->prepare(
                'UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?'
            );
            $itemQuery = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)'
            );

            foreach ($quantities as $productId => $quantity) {
                $stockQuery->execute([$quantity, $productId, $quantity]);
                if ($stockQuery->rowCount() !== 1) {
                    throw new RuntimeException('Не удалось зарезервировать товар');
                }

                $itemQuery->execute([
                    $orderId, $productId, $quantity, $products[$productId]['price']
                ]);
            }

            $pdo->commit();
            jsonResponse(['success' => true, 'order_id' => $orderId]);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Order creation failed: ' . $e->getMessage());
            jsonResponse(['error' => 'Не удалось оформить заказ. Попробуйте ещё раз'], 500);
        }
        break;

    case 'list':
        if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
            jsonResponse(['error' => 'Доступ запрещён'], 403);
        }

        $stmt = $pdo->prepare("
            SELECT o.*, u.username, u.email,
            GROUP_CONCAT(CONCAT(p.name, ' x', oi.quantity) SEPARATOR ', ') as items
            FROM orders o
            LEFT JOIN users u ON o.user_id = u.id
            LEFT JOIN order_items oi ON o.id = oi.order_id
            LEFT JOIN products p ON oi.product_id = p.id
            GROUP BY o.id
            ORDER BY o.created_at DESC
        ");
        $stmt->execute();
        jsonResponse(['orders' => $stmt->fetchAll()]);
        break;

    case 'update_status':
        if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
            jsonResponse(['error' => 'Доступ запрещён'], 403);
        }

        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $status = $_POST['status'] ?? '';
        $validStatuses = ['new', 'processing', 'shipped', 'delivered', 'cancelled'];
        if ($id === false || $id < 1 || !in_array($status, $validStatuses, true)) {
            jsonResponse(['error' => 'Неверный заказ или статус'], 400);
        }

        try {
            $pdo->beginTransaction();
            $orderQuery = $pdo->prepare('SELECT status FROM orders WHERE id = ? FOR UPDATE');
            $orderQuery->execute([$id]);
            $order = $orderQuery->fetch();
            if (!$order) {
                $pdo->rollBack();
                jsonResponse(['error' => 'Заказ не найден'], 404);
            }

            $wasCancelled = $order['status'] === 'cancelled';
            $willBeCancelled = $status === 'cancelled';

            if ($wasCancelled !== $willBeCancelled) {
                $itemsQuery = $pdo->prepare(
                    'SELECT product_id, SUM(quantity) AS quantity
                     FROM order_items WHERE order_id = ? AND product_id IS NOT NULL
                     GROUP BY product_id ORDER BY product_id'
                );
                $itemsQuery->execute([$id]);
                $orderItems = $itemsQuery->fetchAll();

                if ($willBeCancelled) {
                    $restoreQuery = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
                    foreach ($orderItems as $item) {
                        $restoreQuery->execute([(int)$item['quantity'], (int)$item['product_id']]);
                    }
                } else {
                    $productQuery = $pdo->prepare(
                        'SELECT name, stock FROM products WHERE id = ? FOR UPDATE'
                    );
                    foreach ($orderItems as $item) {
                        $productId = (int)$item['product_id'];
                        $quantity = (int)$item['quantity'];
                        $productQuery->execute([$productId]);
                        $product = $productQuery->fetch();
                        if (!$product || (int)$product['stock'] < $quantity) {
                            $available = $product ? (int)$product['stock'] : 0;
                            $pdo->rollBack();
                            jsonResponse([
                                'error' => sprintf(
                                    'Нельзя возобновить заказ: товара «%s» осталось %d, требуется %d.',
                                    $product['name'] ?? 'удалённый товар',
                                    $available,
                                    $quantity
                                )
                            ], 409);
                        }
                    }

                    $reserveQuery = $pdo->prepare(
                        'UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?'
                    );
                    foreach ($orderItems as $item) {
                        $quantity = (int)$item['quantity'];
                        $reserveQuery->execute([$quantity, (int)$item['product_id'], $quantity]);
                        if ($reserveQuery->rowCount() !== 1) {
                            throw new RuntimeException('Не удалось зарезервировать товар');
                        }
                    }
                }
            }

            $updateQuery = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
            $updateQuery->execute([$status, $id]);
            $pdo->commit();
            jsonResponse(['success' => true]);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Order status update failed: ' . $e->getMessage());
            jsonResponse(['error' => 'Не удалось изменить статус заказа'], 500);
        }
        break;

    default:
        jsonResponse(['error' => 'Неизвестное действие'], 400);
}
