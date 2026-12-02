<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/db.php';

$etiquetas = [
    'web'   => 'Sistema Web',
    'movil' => 'App Móvil',
    'nube'  => 'Nube & ERP',
];

try {
    $pdo = getDB();

    $categoria = isset($_GET['categoria']) ? trim($_GET['categoria']) : '';
    $permitidas = ['web', 'movil', 'nube'];

    if (in_array($categoria, $permitidas, true)) {
        $stmt = $pdo->prepare("
            SELECT p.id, p.titulo, p.descripcion, p.categoria, p.tecnologias,
                   p.imagen, p.demo_url, p.entrega, p.fecha_creacion, u.nombre AS autor
            FROM proyectos p
            LEFT JOIN usuario u ON u.id = p.usuario_id
            WHERE p.categoria = ?
            ORDER BY p.fecha_creacion DESC, p.id DESC
        ");
        $stmt->execute([$categoria]);
    } else {
        $stmt = $pdo->query("
            SELECT p.id, p.titulo, p.descripcion, p.categoria, p.tecnologias,
                   p.imagen, p.demo_url, p.entrega, p.fecha_creacion, u.nombre AS autor
            FROM proyectos p
            LEFT JOIN usuario u ON u.id = p.usuario_id
            ORDER BY p.fecha_creacion DESC, p.id DESC
        ");
    }

    $rows = $stmt->fetchAll();

    $proyectos = array_map(function ($r) use ($etiquetas) {
        return [
            'id'          => (int) $r['id'],
            'titulo'      => $r['titulo'],
            'descripcion' => $r['descripcion'],
            'categoria'   => $r['categoria'],
            'etiqueta'    => $etiquetas[$r['categoria']] ?? 'Proyecto',
            'tecnologias' => array_values(array_filter(array_map('trim', explode(',', $r['tecnologias'])))),
            'imagen'      => $r['imagen'],
            'demo_url'    => $r['demo_url'],
            'entrega'     => $r['entrega'],
            'autor'       => $r['autor'],
        ];
    }, $rows);

    echo json_encode($proyectos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'error'   => 'No se pudo cargar los proyectos desde la base de datos.',
        'detalle' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
