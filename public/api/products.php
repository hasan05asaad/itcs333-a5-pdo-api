<?php
declare(strict_types=1);

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;

// Send JSON response
function respond(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

// Validate product input
function validateProduct($data): array
{
    $errors = [];

    if (!is_array($data)) {
        return [
            'name' => 'Name is required',
            'price' => 'Price is required'
        ];
    }

    // Validate name
    if (!isset($data['name']) || !is_string($data['name'])) {
        $errors['name'] = 'Name is required';
    } else {
        $name = trim($data['name']);

        $length = function_exists('mb_strlen')
            ? mb_strlen($name, 'UTF-8')
            : strlen($name);

        if ($length < 1 || $length > 100) {
            $errors['name'] = 'Name must be between 1 and 100 characters';
        }
    }

    // Validate price
    if (
        !isset($data['price']) ||
        (!is_int($data['price']) && !is_float($data['price'])) ||
        $data['price'] < 0
    ) {
        $errors['price'] = 'Price must be a number >= 0';
    }

    // Validate stock
    if (!isset($data['stock'])) {
        $data['stock'] = 0;
    } elseif (!is_int($data['stock']) || $data['stock'] < 0) {
        $errors['stock'] = 'Stock must be an integer >= 0';
    }

    return $errors;
}

// GET: List all products or get one product
if ($method === 'GET') {

    if ($id !== null) {
        $stmt = $pdo->prepare(
            "SELECT * FROM products WHERE id = ?"
        );

        $stmt->execute([$id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            respond(404, ['error' => 'not found']);
        }

        respond(200, $product);
    }

    $stmt = $pdo->prepare("SELECT * FROM products");
    $stmt->execute();

    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    respond(200, $products);
}

// POST: Create a new product
if ($method === 'POST') {

    $data = json_decode(file_get_contents('php://input'), true);

    $errors = validateProduct($data);

    if (!empty($errors)) {
        respond(422, [
            'error' => 'validation',
            'fields' => $errors
        ]);
    }

    $stmt = $pdo->prepare(
        "INSERT INTO products (name, price, stock)
         VALUES (?, ?, ?)"
    );

    $stmt->execute([
        trim($data['name']),
        $data['price'],
        $data['stock']
    ]);

    $newId = $pdo->lastInsertId();

    $stmt = $pdo->prepare(
        "SELECT * FROM products WHERE id = ?"
    );

    $stmt->execute([$newId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    respond(201, $product);
}

// PUT: Update an existing product
if ($method === 'PUT') {

    if ($id === null) {
        respond(400, ['error' => 'id required']);
    }

    $stmt = $pdo->prepare(
        "SELECT * FROM products WHERE id = ?"
    );

    $stmt->execute([$id]);
    $existingProduct = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$existingProduct) {
        respond(404, ['error' => 'not found']);
    }

    $data = json_decode(file_get_contents('php://input'), true);

    $errors = validateProduct($data);

    if (!empty($errors)) {
        respond(422, [
            'error' => 'validation',
            'fields' => $errors
        ]);
    }

    $stmt = $pdo->prepare(
        "UPDATE products
         SET name = ?, price = ?, stock = ?
         WHERE id = ?"
    );

    $stmt->execute([
        trim($data['name']),
        $data['price'],
        $data['stock'],
        $id
    ]);

    $stmt = $pdo->prepare(
        "SELECT * FROM products WHERE id = ?"
    );

    $stmt->execute([$id]);
    $updatedProduct = $stmt->fetch(PDO::FETCH_ASSOC);

    respond(200, $updatedProduct);
}

// DELETE: Delete a product
if ($method === 'DELETE') {

    if ($id === null) {
        respond(400, ['error' => 'id required']);
    }

    $stmt = $pdo->prepare(
        "DELETE FROM products WHERE id = ?"
    );

    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        respond(404, ['error' => 'not found']);
    }

    respond(200, ['deleted' => true]);
}

// Unsupported HTTP method
respond(405, ['error' => 'method not allowed']);
