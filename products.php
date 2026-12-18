<?php
require_once 'db.php';
session_start();

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

switch ($action) {
    case 'list':
        $where = [];
        $params = [];

        foreach (['category' => 'p.category_id', 'brand' => 'p.brand_id'] as $key => $column) {
            $raw = is_string($_GET[$key] ?? null) ? $_GET[$key] : '';
            $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', $raw)), function ($id) {
                return $id > 0;
            })));
            $ids = array_slice($ids, 0, 100);
            if ($ids) {
                $where[] = $column . ' IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
                $params = array_merge($params, $ids);
            }
        }
        foreach (['min_price' => '>=', 'max_price' => '<='] as $key => $operator) {
            if (isset($_GET[$key]) && is_numeric($_GET[$key]) && (float)$_GET[$key] >= 0) {
                $where[] = 'p.price ' . $operator . ' ?';
                $params[] = (float)$_GET[$key];
            }
        }
        $search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
        if ($search !== '') {
            $where[] = '(p.name LIKE ? OR p.description LIKE ? OR b.name LIKE ?)';
            $term = '%' . $search . '%';
            array_push($params, $term, $term, $term);
        }
        if (($_GET['in_stock'] ?? '') === '1') {
            $where[] = 'p.stock > 0';
        }
        $orders = [
            'new' => 'p.created_at DESC, p.id DESC',
            'price_asc' => 'p.price ASC, p.id ASC',
            'price_desc' => 'p.price DESC, p.id DESC',
            'name' => 'p.name ASC, p.id ASC'
        ];
        $sort = is_string($_GET['sort'] ?? null) ? $_GET['sort'] : 'new';
        $order = $orders[$sort] ?? $orders['new'];
        $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $from = 'FROM products p LEFT JOIN categories c ON p.category_id = c.id LEFT JOIN brands b ON p.brand_id = b.id';
        $count = $pdo->prepare("SELECT COUNT(*) $from $whereClause");
        $count->execute($params);
        $total = (int)$count->fetchColumn();
        $limit = 12;
        $pages = max(1, (int)ceil($total / $limit));
        $page = min($pages, max(1, (int)($_GET['page'] ?? 1)));
        $offset = ($page - 1) * $limit;
        $stmt = $pdo->prepare("SELECT p.*, c.name AS category_name, b.name AS brand_name
            $from $whereClause ORDER BY $order LIMIT $limit OFFSET $offset");
        $stmt->execute($params);
        jsonResponse(['products' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages]);

    case 'get':
        $id = intval($_GET['id'] ?? 0);
        if (!$id) jsonResponse(['error' => 'ID товара не указан'], 400);

        $stmt = $pdo->prepare("
            SELECT p.*, c.name as category_name, b.name as brand_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN brands b ON p.brand_id = b.id
            WHERE p.id = ?
        ");
        $stmt->execute([$id]);
        $product = $stmt->fetch();

        if (!$product) jsonResponse(['error' => 'Товар не найден'], 404);
        jsonResponse(['product' => $product]);
        break;

    case 'categories':
        $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
        jsonResponse(['categories' => $stmt->fetchAll()]);
        break;

    case 'brands':
        $stmt = $pdo->query("SELECT * FROM brands ORDER BY name");
        jsonResponse(['brands' => $stmt->fetchAll()]);
        break;

    case 'featured':
        $stmt = $pdo->prepare("
            SELECT p.*, c.name as category_name, b.name as brand_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN brands b ON p.brand_id = b.id
            ORDER BY p.created_at DESC
            LIMIT 8
        ");
        $stmt->execute();
        jsonResponse(['products' => $stmt->fetchAll()]);
        break;

    case 'create':
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
            jsonResponse(['error' => 'Доступ запрещён'], 403);
        }

        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $brand_id = intval($_POST['brand_id'] ?? 0);
        $category_id = intval($_POST['category_id'] ?? 0);
        $stock = intval($_POST['stock'] ?? 0);
        $image = $_POST['image'] ?? '';

        if (empty($name) || $price <= 0) {
            jsonResponse(['error' => 'Заполните обязательные поля'], 400);
        }

        $stmt = $pdo->prepare("INSERT INTO products (name, description, price, brand_id, category_id, image, stock) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $description, $price, $brand_id ?: null, $category_id ?: null, $image, $stock]);

        jsonResponse(['success' => true, 'id' => $pdo->lastInsertId()]);
        break;

    case 'update':
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
            jsonResponse(['error' => 'Доступ запрещён'], 403);
        }

        $id = intval($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $brand_id = intval($_POST['brand_id'] ?? 0);
        $category_id = intval($_POST['category_id'] ?? 0);
        $stock = intval($_POST['stock'] ?? 0);
        $image = $_POST['image'] ?? '';

        $stmt = $pdo->prepare("UPDATE products SET name=?, description=?, price=?, brand_id=?, category_id=?, image=?, stock=? WHERE id=?");
        $stmt->execute([$name, $description, $price, $brand_id ?: null, $category_id ?: null, $image, $stock, $id]);

        jsonResponse(['success' => true]);
        break;

    case 'delete':
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
            jsonResponse(['error' => 'Доступ запрещён'], 403);
        }

        $id = intval($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$id]);

        jsonResponse(['success' => true]);
        break;

    default:
        jsonResponse(['error' => 'Неизвестное действие'], 400);
}
