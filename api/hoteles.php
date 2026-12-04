<?php
/**
 * API de Hoteles — CRUD para calculadora de recogida
 */

session_start();
require_once '../config/db.php';
require_once '../config/session_helper.php';

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

if (!validateAndRefreshSession()) {
    http_response_code(401);
    echo json_encode(['error' => 'Sesión expirada']);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

// ═══════════════════════════════════════════════════
// GET — Listar hoteles
// ═══════════════════════════════════════════════════
if ($method === 'GET') {
    try {
        $stmt = $pdo->query("SELECT id, nombre, tiempo_minutos FROM hoteles ORDER BY nombre");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Error de base de datos: ' . $e->getMessage()]);
    }
    exit;
}

// ═══════════════════════════════════════════════════
// POST — Crear hotel
// ═══════════════════════════════════════════════════
if ($method === 'POST') {
    $input  = json_decode(file_get_contents('php://input'), true);
    $nombre = trim($input['nombre'] ?? '');
    $minutos = intval($input['tiempo_minutos'] ?? 0);

    if (!$nombre) {
        http_response_code(422);
        echo json_encode(['error' => 'El nombre es requerido']);
        exit;
    }
    if ($minutos <= 0) {
        http_response_code(422);
        echo json_encode(['error' => 'El tiempo de viaje debe ser mayor a 0']);
        exit;
    }

    try {
        $check = $pdo->prepare("SELECT id FROM hoteles WHERE nombre = ?");
        $check->execute([$nombre]);
        if ($check->fetch()) {
            http_response_code(422);
            echo json_encode(['error' => 'Ya existe un hotel con ese nombre']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO hoteles (nombre, tiempo_minutos) VALUES (?, ?)");
        $stmt->execute([$nombre, $minutos]);
        $newId = $pdo->lastInsertId();

        $row = $pdo->prepare("SELECT id, nombre, tiempo_minutos FROM hoteles WHERE id = ?");
        $row->execute([$newId]);
        echo json_encode($row->fetch(PDO::FETCH_ASSOC));
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Error al crear: ' . $e->getMessage()]);
    }
    exit;
}

// ═══════════════════════════════════════════════════
// PATCH — Actualizar hotel
// ═══════════════════════════════════════════════════
if ($method === 'PATCH') {
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['error' => 'ID requerido']);
        exit;
    }

    $input  = json_decode(file_get_contents('php://input'), true);
    $nombre = trim($input['nombre'] ?? '');
    $minutos = intval($input['tiempo_minutos'] ?? 0);

    if (!$nombre) {
        http_response_code(422);
        echo json_encode(['error' => 'El nombre es requerido']);
        exit;
    }
    if ($minutos <= 0) {
        http_response_code(422);
        echo json_encode(['error' => 'El tiempo de viaje debe ser mayor a 0']);
        exit;
    }

    try {
        $check = $pdo->prepare("SELECT id FROM hoteles WHERE nombre = ? AND id != ?");
        $check->execute([$nombre, $id]);
        if ($check->fetch()) {
            http_response_code(422);
            echo json_encode(['error' => 'Ya existe un hotel con ese nombre']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE hoteles SET nombre = ?, tiempo_minutos = ? WHERE id = ?");
        $stmt->execute([$nombre, $minutos, $id]);

        if ($stmt->rowCount() === 0) {
            http_response_code(404);
            echo json_encode(['error' => 'Hotel no encontrado']);
            exit;
        }

        $row = $pdo->prepare("SELECT id, nombre, tiempo_minutos FROM hoteles WHERE id = ?");
        $row->execute([$id]);
        echo json_encode($row->fetch(PDO::FETCH_ASSOC));
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Error al actualizar: ' . $e->getMessage()]);
    }
    exit;
}

// ═══════════════════════════════════════════════════
// DELETE — Eliminar hotel
// ═══════════════════════════════════════════════════
if ($method === 'DELETE') {
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['error' => 'ID requerido']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM hoteles WHERE id = ?");
        $stmt->execute([$id]);

        if ($stmt->rowCount() === 0) {
            http_response_code(404);
            echo json_encode(['error' => 'Hotel no encontrado']);
            exit;
        }

        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Error al eliminar: ' . $e->getMessage()]);
    }
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Método no permitido']);
