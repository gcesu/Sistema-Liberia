<?php
/**
 * Endpoint público — mapa link_param → nombre + flags
 * No requiere autenticación (los choferes acceden sin login)
 */
require_once '../config/db.php';

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');

try {
    $stmt = $pdo->query("SELECT link_param, nombre, mostrar_filtro_rol FROM choferes WHERE link_param IS NOT NULL AND link_param != '' ORDER BY nombre");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $map   = [];
    $flags = [];
    $names = [];
    foreach ($rows as $r) {
        $map[$r['link_param']]   = $r['nombre'];
        $flags[$r['link_param']] = intval($r['mostrar_filtro_rol']);
        $names[] = $r['nombre'];
    }
    // También incluir nombres de todos los choferes (para el dropdown de subchofer)
    $stmtAll = $pdo->query("SELECT nombre FROM choferes ORDER BY nombre");
    $names = array_column($stmtAll->fetchAll(PDO::FETCH_ASSOC), 'nombre');

    echo json_encode(['map' => $map, 'flags' => $flags, 'names' => $names]);
} catch (PDOException $e) {
    echo json_encode(['map' => [], 'flags' => [], 'names' => []]);
}
?>
