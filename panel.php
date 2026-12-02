<?php
require_once __DIR__ . '/api/auth.php';
require_once __DIR__ . '/api/db.php';

requiereLogin();

$usuario = usuarioActual();
$categorias = [
    'web'   => 'Sistema Web',
    'movil' => 'App Móvil',
    'nube'  => 'Nube & ERP',
];

$errores = [];
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$pdo = getDB();

/**
 * Guarda una imagen subida en /uploads.
 * Devuelve ['ok' => bool, 'path' => string|null, 'error' => string|null]
 */
function guardarImagenSubida(array $file): array {
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'path' => null, 'error' => 'Archivo no válido.'];
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null, 'error' => null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => null, 'error' => 'Error al subir la imagen (código ' . $file['error'] . ').'];
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['ok' => false, 'path' => null, 'error' => 'La imagen supera el límite de 5 MB.'];
    }
    if (@getimagesize($file['tmp_name']) === false) {
        return ['ok' => false, 'path' => null, 'error' => 'El archivo no es una imagen válida.'];
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
        return ['ok' => false, 'path' => null, 'error' => 'Formato no permitido (usa JPG, PNG, GIF o WEBP).'];
    }
    $dir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    $nombre  = 'proyecto_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destino = $dir . DIRECTORY_SEPARATOR . $nombre;
    if (!move_uploaded_file($file['tmp_name'], $destino)) {
        return ['ok' => false, 'path' => null, 'error' => 'No se pudo guardar la imagen en el servidor.'];
    }
    return ['ok' => true, 'path' => 'uploads/' . $nombre, 'error' => null];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValido($_POST['csrf'] ?? null)) {
        $errores[] = 'Sesión inválida. Recarga la página e inténtalo de nuevo.';
    } else {
        $accion = $_POST['accion'] ?? '';

        if ($accion === 'crear') {
            $titulo      = trim($_POST['titulo'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $categoria   = $_POST['categoria'] ?? 'web';
            $tecnologias = trim($_POST['tecnologias'] ?? '');
            $imagen      = trim($_POST['imagen'] ?? '');
            $demo_url    = trim($_POST['demo_url'] ?? '');
            $entrega     = trim($_POST['entrega'] ?? '');

            if ($titulo === '')      $errores[] = 'El título es obligatorio.';
            if ($descripcion === '') $errores[] = 'La descripción es obligatoria.';
            if (!array_key_exists($categoria, $categorias)) $errores[] = 'Categoría no válida.';
            if ($tecnologias === '') $errores[] = 'Ingresa al menos una tecnología.';

            // Imagen: archivo adjunto tiene prioridad sobre la URL
            $imagenSubida = ['ok' => true, 'path' => null, 'error' => null];
            if (!empty($_FILES['imagen_file']['name'])) {
                $imagenSubida = guardarImagenSubida($_FILES['imagen_file']);
                if (!$imagenSubida['ok']) {
                    $errores[] = $imagenSubida['error'];
                }
            }
            $imagenFinal = $imagenSubida['path'] ?: ($imagen !== '' ? $imagen : null);

            if (!$errores) {
                $stmt = $pdo->prepare("
                    INSERT INTO proyectos (titulo, descripcion, categoria, tecnologias, imagen, demo_url, entrega, usuario_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $titulo, $descripcion, $categoria, $tecnologias,
                    $imagenFinal,
                    $demo_url !== '' ? $demo_url : null,
                    $entrega !== '' ? $entrega : null,
                    $usuario['id'],
                ]);
                $_SESSION['flash'] = ['tipo' => 'ok', 'texto' => 'Proyecto agregado correctamente.'];
                header('Location: panel.php');
                exit;
            }
        } elseif ($accion === 'eliminar') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                $stmt = $pdo->prepare("DELETE FROM proyectos WHERE id = ?");
                $stmt->execute([$id]);
                $_SESSION['flash'] = ['tipo' => 'ok', 'texto' => 'Proyecto eliminado.'];
            }
            header('Location: panel.php');
            exit;
        }
    }
}

$proyectos = $pdo->query("
    SELECT p.id, p.titulo, p.descripcion, p.categoria, p.tecnologias, p.imagen, p.demo_url, p.entrega, p.fecha_creacion, u.nombre AS autor
    FROM proyectos p
    LEFT JOIN usuario u ON u.id = p.usuario_id
    ORDER BY p.fecha_creacion DESC, p.id DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Proyectos | Desarrolladores HASSAN</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <script src="lib/tailwind.min.js"></script>
    <script src="lib/lucide.min.js"></script>
    <link rel="stylesheet" href="lib/fonts.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            navy: '#0B192C', dark: '#0F2137', slate: '#1E293B',
                            orange: '#FF6B00', orangeHover: '#E05D00', orangeLight: '#FF8833',
                            grayBg: '#F8FAFC',
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        display: ['Outfit', 'sans-serif'],
                    },
                    boxShadow: { 'glow': '0 10px 25px -5px rgba(255, 107, 0, 0.3)' }
                }
            }
        }
    </script>
    <style>
        .glass-dark { background: rgba(15, 33, 55, 0.75); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.1); }
        .badge-web   { background: rgba(255, 107, 0, 0.15); color: #FF8833; border: 1px solid rgba(255, 107, 0, 0.4); }
        .badge-movil { background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.4); }
        .badge-nube  { background: rgba(59, 130, 246, 0.15); color: #60a5fa; border: 1px solid rgba(59, 130, 246, 0.4); }
    </style>
</head>
<body class="bg-brand-navy min-h-screen font-sans text-slate-200 antialiased">

    <!-- Barra superior -->
    <header class="sticky top-0 z-40 bg-brand-navy/95 backdrop-blur-md border-b border-white/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 flex items-center justify-between">
            <a href="index.html" class="flex items-center gap-3">
                <div class="bg-white rounded-xl p-1.5 shadow-md border border-white/20">
                    <img src="img/image_8ad419.jpg" alt="Logo" class="h-9 w-auto object-contain rounded-lg">
                </div>
                <div class="flex flex-col">
                    <span class="text-[10px] font-semibold tracking-widest text-slate-300 uppercase">DESARROLLADORES</span>
                    <span class="font-display text-lg font-extrabold tracking-tight text-white leading-none">HASSAN<span class="text-brand-orange">.</span></span>
                </div>
            </a>

            <div class="flex items-center gap-4">
                <div class="hidden sm:flex items-center gap-3">
                    <div class="w-9 h-9 rounded-full gradient-bg flex items-center justify-center text-white text-sm font-bold">
                        <?= htmlspecialchars(mb_strtoupper(mb_substr($usuario['nombre'], 0, 1))) ?>
                    </div>
                    <div class="leading-tight">
                        <div class="text-sm font-semibold text-white"><?= htmlspecialchars($usuario['nombre']) ?></div>
                        <div class="text-[11px] text-brand-orange uppercase tracking-wider"><?= htmlspecialchars($usuario['rol']) ?></div>
                    </div>
                </div>
                <a href="index.html" class="text-sm text-slate-300 hover:text-white px-3 py-2 rounded-lg transition-colors">Sitio</a>
                <a href="logout.php" class="inline-flex items-center gap-2 text-sm font-semibold text-white bg-white/10 hover:bg-white/20 border border-white/15 px-4 py-2 rounded-xl transition-colors">
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                    Salir
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

        <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="font-display text-3xl font-extrabold text-white">Panel de Proyectos</h1>
                <p class="text-slate-400 mt-1">Agrega y administra los proyectos que se muestran en el portafolio público.</p>
            </div>
            <button type="button" onclick="abrirModalProyecto()" class="inline-flex items-center justify-center gap-2 px-5 py-3 bg-brand-orange hover:bg-brand-orangeHover text-white font-bold rounded-xl shadow-glow transition-all transform hover:-translate-y-0.5 shrink-0">
                <i data-lucide="plus" class="w-5 h-5"></i>
                Nuevo Proyecto
            </button>
        </div>

        <?php if ($flash): ?>
            <div class="mb-6 p-4 rounded-xl <?= $flash['tipo'] === 'ok' ? 'bg-emerald-500/15 border border-emerald-500/40 text-emerald-300' : 'bg-red-500/15 border border-red-500/40 text-red-300' ?> text-sm flex items-center gap-3">
                <i data-lucide="<?= $flash['tipo'] === 'ok' ? 'check-circle' : 'alert-circle' ?>" class="w-5 h-5 shrink-0"></i>
                <span><?= htmlspecialchars($flash['texto']) ?></span>
            </div>
        <?php endif; ?>

        <!-- Listado de proyectos (ancho completo) -->
        <div class="glass-dark rounded-3xl p-6 sm:p-8">
            <div class="flex items-center justify-between mb-6">
                <h2 class="font-display text-xl font-bold text-white flex items-center gap-2">
                    <i data-lucide="layers" class="w-5 h-5 text-brand-orange"></i>
                    Proyectos publicados
                </h2>
                <span class="text-xs font-semibold px-3 py-1 rounded-full bg-white/10 text-slate-300"><?= count($proyectos) ?> total</span>
            </div>

            <?php if (!$proyectos): ?>
                <p class="text-slate-400 text-sm py-10 text-center">Aún no hay proyectos. Agrega el primero con el botón "Nuevo Proyecto".</p>
            <?php else: ?>
                <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-5">
                    <?php foreach ($proyectos as $p): ?>
                        <div class="rounded-2xl bg-brand-navy/60 border border-white/10 overflow-hidden flex flex-col">
                            <div class="relative h-40 bg-brand-dark">
                                <?php if (!empty($p['imagen'])): ?>
                                    <img src="<?= htmlspecialchars($p['imagen']) ?>" alt="" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <div class="w-full h-full flex items-center justify-center text-slate-600"><i data-lucide="image" class="w-8 h-8"></i></div>
                                <?php endif; ?>
                                <span class="absolute top-3 right-3 text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full badge-<?= htmlspecialchars($p['categoria']) ?>"><?= htmlspecialchars($categorias[$p['categoria']] ?? $p['categoria']) ?></span>
                            </div>
                            <div class="p-5 flex flex-col flex-1">
                                <h3 class="font-bold text-white truncate"><?= htmlspecialchars($p['titulo']) ?></h3>
                                <p class="text-sm text-slate-400 line-clamp-3 mt-1 flex-1"><?= htmlspecialchars($p['descripcion']) ?></p>
                                <div class="flex items-center gap-3 mt-3 text-[11px] text-slate-500">
                                    <span class="flex items-center gap-1"><i data-lucide="calendar" class="w-3.5 h-3.5"></i><?= htmlspecialchars($p['entrega'] ?: '—') ?></span>
                                    <span class="flex items-center gap-1 truncate"><i data-lucide="user" class="w-3.5 h-3.5"></i><?= htmlspecialchars($p['autor'] ?: '—') ?></span>
                                </div>
                                <div class="flex items-center justify-between mt-4 pt-4 border-t border-white/10">
                                    <?php if (!empty($p['demo_url'])): ?>
                                        <a href="<?= htmlspecialchars($p['demo_url']) ?>" target="_blank" rel="noopener noreferrer" class="flex items-center gap-1 text-sm font-semibold text-emerald-400 hover:underline"><i data-lucide="play-circle" class="w-4 h-4"></i>Ver Demo</a>
                                    <?php else: ?>
                                        <span class="text-xs text-slate-600">Sin demo</span>
                                    <?php endif; ?>
                                    <form method="post" onsubmit="return confirm('¿Eliminar este proyecto?');">
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">
                                        <button type="submit" class="p-2 rounded-lg text-slate-400 hover:text-red-400 hover:bg-red-500/10 transition-colors" title="Eliminar">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Modal: Nuevo Proyecto -->
    <div id="proyecto-modal" class="fixed inset-0 z-50 hidden bg-brand-navy/80 backdrop-blur-md items-start sm:items-center justify-center p-4 overflow-y-auto">
        <div class="glass-dark rounded-3xl max-w-lg w-full p-6 sm:p-8 relative my-8 shadow-2xl">
            <button type="button" onclick="cerrarModalProyecto()" class="absolute top-4 right-4 text-slate-400 hover:text-white p-2 rounded-lg hover:bg-white/10 transition-colors" aria-label="Cerrar">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
            <h2 class="font-display text-xl font-bold text-white mb-1 flex items-center gap-2">
                <i data-lucide="folder-plus" class="w-5 h-5 text-brand-orange"></i>
                Nuevo Proyecto
            </h2>
            <p class="text-sm text-slate-400 mb-6">Completa los datos y se publicará en el portafolio.</p>

            <?php if ($errores): ?>
                <div class="mb-5 p-4 rounded-xl bg-red-500/15 border border-red-500/40 text-red-300 text-sm">
                    <div class="flex items-center gap-2 font-semibold mb-1"><i data-lucide="alert-circle" class="w-5 h-5"></i> Revisa el formulario</div>
                    <ul class="list-disc list-inside space-y-0.5">
                        <?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="accion" value="crear">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">

                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1.5">Título *</label>
                    <input type="text" name="titulo" required
                           class="w-full px-4 py-3 rounded-xl bg-brand-navy/70 border border-white/15 text-white placeholder-slate-500 focus:ring-2 focus:ring-brand-orange focus:border-transparent outline-none text-sm"
                           placeholder="Ej. Sistema de Inventarios">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1.5">Descripción *</label>
                    <textarea name="descripcion" rows="3" required
                              class="w-full px-4 py-3 rounded-xl bg-brand-navy/70 border border-white/15 text-white placeholder-slate-500 focus:ring-2 focus:ring-brand-orange focus:border-transparent outline-none text-sm"
                              placeholder="Describe brevemente el proyecto..."></textarea>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-300 uppercase mb-1.5">Categoría *</label>
                        <select name="categoria" required class="w-full px-4 py-3 rounded-xl bg-brand-navy/70 border border-white/15 text-white focus:ring-2 focus:ring-brand-orange focus:border-transparent outline-none text-sm">
                            <?php foreach ($categorias as $val => $lbl): ?>
                                <option value="<?= $val ?>" class="bg-brand-navy"><?= htmlspecialchars($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-300 uppercase mb-1.5">Año</label>
                        <input type="text" name="entrega" maxlength="10"
                               class="w-full px-4 py-3 rounded-xl bg-brand-navy/70 border border-white/15 text-white placeholder-slate-500 focus:ring-2 focus:ring-brand-orange focus:border-transparent outline-none text-sm"
                               placeholder="2026">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1.5">Tecnologías * <span class="text-slate-500 normal-case font-normal">(separadas por coma)</span></label>
                    <input type="text" name="tecnologias" required
                           class="w-full px-4 py-3 rounded-xl bg-brand-navy/70 border border-white/15 text-white placeholder-slate-500 focus:ring-2 focus:ring-brand-orange focus:border-transparent outline-none text-sm"
                           placeholder="React, Node.js, MySQL">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1.5">Imagen del Proyecto</label>
                    <label for="imagen_file" class="flex items-center justify-center gap-2 w-full px-4 py-3 rounded-xl bg-brand-navy/70 border border-dashed border-white/25 text-slate-300 hover:border-brand-orange hover:text-white cursor-pointer transition-colors text-sm">
                        <i data-lucide="image-plus" class="w-5 h-5"></i>
                        <span id="imagen_file_nombre">Adjuntar imagen</span>
                    </label>
                    <input id="imagen_file" type="file" name="imagen_file" accept="image/*" class="hidden" onchange="previewImagen(this)">
                    <p class="text-[11px] text-slate-500 mt-1.5">JPG, PNG, GIF o WEBP — máx. 5 MB.</p>
                    <img id="imagen_preview" alt="" class="hidden mt-3 w-full h-32 object-cover rounded-xl border border-white/15">
                    <details class="mt-2">
                        <summary class="text-xs text-slate-400 cursor-pointer hover:text-brand-orange select-none">… o usar una URL de imagen</summary>
                        <input type="url" name="imagen"
                               class="mt-2 w-full px-4 py-3 rounded-xl bg-brand-navy/70 border border-white/15 text-white placeholder-slate-500 focus:ring-2 focus:ring-brand-orange focus:border-transparent outline-none text-sm"
                               placeholder="https://...">
                    </details>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-1.5">URL de la Demo <span class="text-slate-500 normal-case font-normal">(enlace "Ver Demo")</span></label>
                    <input type="url" name="demo_url"
                           class="w-full px-4 py-3 rounded-xl bg-brand-navy/70 border border-white/15 text-white placeholder-slate-500 focus:ring-2 focus:ring-brand-orange focus:border-transparent outline-none text-sm"
                           placeholder="https://demo.misitio.com">
                </div>

                <button type="submit"
                        class="w-full py-3.5 bg-brand-orange hover:bg-brand-orangeHover text-white font-bold rounded-xl shadow-glow transition-all transform hover:-translate-y-0.5 flex items-center justify-center">
                    <i data-lucide="plus" class="w-5 h-5 mr-2"></i>
                    Agregar Proyecto
                </button>
            </form>
        </div>
    </div>


    <script>
        lucide.createIcons();

        const modalProyecto = document.getElementById('proyecto-modal');

        function abrirModalProyecto() {
            modalProyecto.classList.remove('hidden');
            modalProyecto.classList.add('flex');
        }

        function cerrarModalProyecto() {
            modalProyecto.classList.add('hidden');
            modalProyecto.classList.remove('flex');
        }

        modalProyecto.addEventListener('click', (e) => {
            if (e.target === modalProyecto) cerrarModalProyecto();
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !modalProyecto.classList.contains('hidden')) {
                cerrarModalProyecto();
            }
        });

        <?php if ($errores): ?>
        abrirModalProyecto();
        <?php endif; ?>

        function previewImagen(input) {
            const nombre = document.getElementById('imagen_file_nombre');
            const preview = document.getElementById('imagen_preview');
            const archivo = input.files && input.files[0];

            if (!archivo) {
                nombre.textContent = 'Adjuntar imagen';
                preview.classList.add('hidden');
                preview.removeAttribute('src');
                return;
            }

            nombre.textContent = archivo.name;

            if (archivo.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = e => {
                    preview.src = e.target.result;
                    preview.classList.remove('hidden');
                };
                reader.readAsDataURL(archivo);
            }
        }
    </script>
</body>
</html>
