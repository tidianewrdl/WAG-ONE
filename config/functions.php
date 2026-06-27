<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function gc_db()
{
    global $conn;
    return $conn;
}

function gc_escape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function gc_redirect($path)
{
    header('Location: ' . $path);
    exit;
}

function gc_flash_set($type, $message)
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function gc_flash_get()
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }

    return null;
}

function gc_flash_class($type)
{
    if ($type === 'success') {
        return 'flash-success';
    }

    if ($type === 'warning') {
        return 'flash-warning';
    }

    return 'flash-error';
}

function gc_nav_url($basePath, $path)
{
    $basePath = rtrim($basePath, '/');

    if ($basePath === '') {
        return ltrim($path, '/');
    }

    return $basePath . '/' . ltrim($path, '/');
}

function gc_render_header($title, $active = 'home', $basePath = '')
{
    $flash = gc_flash_get();
    $navItems = [
        'home' => ['label' => 'Home', 'path' => 'index.php'],
        'client' => ['label' => 'Client', 'path' => 'client/liste.php'],
        'produit' => ['label' => 'Produit', 'path' => 'produit/liste.php'],
        'commande' => ['label' => 'Commande', 'path' => 'commande/liste.php'],
        'livreur' => ['label' => 'Livreur', 'path' => 'livreur/liste.php'],
        'facture' => ['label' => 'Facture', 'path' => 'facture/liste.php'],
        'paiement' => ['label' => 'Paiement', 'path' => 'paiement/liste.php'],
    ];

    echo '<!DOCTYPE html>';
    echo '<html lang="fr">';
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>' . gc_escape($title) . '</title>';
    echo '<link rel="stylesheet" href="' . gc_escape(gc_nav_url($basePath, 'assets/style.css')) . '">';
    echo '</head>';
    echo '<body>';
    echo '<header class="topbar">';
    echo '<div class="brand">Gestion Commerciale</div>';
    echo '<nav class="navbar">';

    foreach ($navItems as $key => $item) {
        $class = $active === $key ? 'nav-link active' : 'nav-link';
        echo '<a class="' . $class . '" href="' . gc_escape(gc_nav_url($basePath, $item['path'])) . '">' . gc_escape($item['label']) . '</a>';
    }

    echo '</nav>';
    echo '</header>';
    echo '<main class="page-shell">';
    echo '<section class="page-hero">';
    echo '<div>';
    echo '<p class="eyebrow">Application de gestion commerciale</p>';
    echo '<h1>' . gc_escape($title) . '</h1>';
    echo '<p class="hero-text">Une interface professionnelle pour gerer les clients, produits, commandes, livreurs, factures et paiements.</p>';
    echo '</div>';
    echo '</section>';

    if ($flash) {
        echo '<div class="flash ' . gc_flash_class($flash['type']) . '">' . gc_escape($flash['message']) . '</div>';
    }
}

function gc_render_footer()
{
    echo '</main>';
    echo '<footer class="site-footer">';
    echo '<p>Gestion Commerciale - PHP / MySQL - Pret pour XAMPP et WAMP</p>';
    echo '</footer>';
    echo '</body>';
    echo '</html>';
}

function gc_clean($value)
{
    return trim((string) $value);
}

function gc_count_rows($table)
{
    $conn = gc_db();
    $result = mysqli_query($conn, 'SELECT COUNT(*) AS total FROM `' . $table . '`');
    $row = $result ? mysqli_fetch_assoc($result) : ['total' => 0];
    return (int) ($row['total'] ?? 0);
}
