<?php
require_once __DIR__ . '/api/auth.php';
require_once __DIR__ . '/api/db.php';

if (estaLogueado()) {
    header('Location: panel.php');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Ingresa tu correo y contraseña.';
    } else {
        try {
            $pdo = getDB();
            $stmt = $pdo->prepare("SELECT id, nombre, email, password_hash, rol FROM usuario WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $u = $stmt->fetch();

            if ($u && $u['password_hash'] && password_verify($password, $u['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['usuario'] = [
                    'id'     => (int) $u['id'],
                    'nombre' => $u['nombre'],
                    'email'  => $u['email'],
                    'rol'    => $u['rol'],
                ];
                header('Location: panel.php');
                exit;
            }
            $error = 'Correo o contraseña incorrectos.';
        } catch (Throwable $e) {
            $error = 'Error al conectar con la base de datos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión | Desarrolladores HASSAN</title>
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
                    boxShadow: {
                        'glow': '0 10px 25px -5px rgba(255, 107, 0, 0.3)',
                    }
                }
            }
        }
    </script>
    <style>
        .gradient-bg { background: linear-gradient(135deg, #FF6B00 0%, #E05D00 100%); }
        .hero-pattern {
            background-color: #0B192C;
            background-image: radial-gradient(rgba(255, 107, 0, 0.12) 1px, transparent 1px),
                              radial-gradient(rgba(255, 255, 255, 0.05) 1px, #0B192C 1px);
            background-size: 40px 40px;
            background-position: 0 0, 20px 20px;
        }
        .glass-dark {
            background: rgba(15, 33, 55, 0.75);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
    </style>
</head>
<body class="hero-pattern min-h-screen flex items-center justify-center p-4 font-sans text-slate-200 antialiased">

    <div class="w-full max-w-md">
        <!-- Logo -->
        <a href="index.html" class="flex items-center justify-center gap-3 mb-8 group">
            <div class="bg-white rounded-xl p-1.5 shadow-md border border-white/20">
                <img src="img/image_8ad419.jpg" alt="Logo Desarrolladores HASSAN" class="h-11 w-auto object-contain rounded-lg">
            </div>
            <div class="flex flex-col">
                <span class="text-[10px] font-semibold tracking-widest text-slate-300 uppercase">DESARROLLADORES</span>
                <span class="font-display text-xl font-extrabold tracking-tight text-white leading-none">HASSAN<span class="text-brand-orange">.</span></span>
            </div>
        </a>

        <div class="glass-dark rounded-3xl p-8 shadow-2xl">
            <div class="text-center mb-8">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 text-brand-orange text-xs font-bold uppercase tracking-wider mb-4 border border-white/10">
                    <i data-lucide="lock" class="w-4 h-4"></i>
                    Acceso Privado
                </div>
                <h1 class="font-display text-2xl font-extrabold text-white">Iniciar Sesión</h1>
                <p class="text-slate-400 text-sm mt-2">Administra los proyectos del portafolio.</p>
            </div>

            <?php if ($error !== ''): ?>
                <div class="mb-5 p-3.5 rounded-xl bg-red-500/15 border border-red-500/40 text-red-300 text-sm flex items-center gap-3">
                    <i data-lucide="alert-circle" class="w-5 h-5 shrink-0"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="post" class="space-y-5">
                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-2">Correo Electrónico</label>
                    <div class="relative">
                        <i data-lucide="mail" class="w-5 h-5 text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                        <input type="email" name="email" required autofocus value="<?= htmlspecialchars($email) ?>"
                               class="w-full pl-11 pr-4 py-3 rounded-xl bg-brand-navy/70 border border-white/15 text-white placeholder-slate-500 focus:ring-2 focus:ring-brand-orange focus:border-transparent outline-none text-sm"
                               placeholder="tucorreo@empresa.com">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-300 uppercase mb-2">Contraseña</label>
                    <div class="relative">
                        <i data-lucide="key-round" class="w-5 h-5 text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                        <input type="password" name="password" required
                               class="w-full pl-11 pr-4 py-3 rounded-xl bg-brand-navy/70 border border-white/15 text-white placeholder-slate-500 focus:ring-2 focus:ring-brand-orange focus:border-transparent outline-none text-sm"
                               placeholder="••••••••">
                    </div>
                </div>

                <button type="submit"
                        class="w-full py-3.5 bg-brand-orange hover:bg-brand-orangeHover text-white font-bold rounded-xl shadow-glow transition-all transform hover:-translate-y-0.5 flex items-center justify-center">
                    <i data-lucide="log-in" class="w-5 h-5 mr-2"></i>
                    Ingresar
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-white/10 text-center">
                <a href="index.html" class="text-sm text-slate-400 hover:text-brand-orange transition-colors inline-flex items-center gap-1.5">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    Volver al inicio
                </a>
            </div>
        </div>

        <p class="text-center text-xs text-slate-500 mt-6">
            Usuario demo: <span class="text-slate-300 font-mono">tusolucion@hassan1088.com</span> / <span class="text-slate-300 font-mono">admin123</span>
        </p>
    </div>

    <script>lucide.createIcons();</script>
</body>
</html>
