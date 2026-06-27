<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/config/crud.php';
$modules = require __DIR__ . '/config/modules.php';

$dashboardCards = [
    ['label' => 'Clients', 'key' => 'client', 'path' => 'client/liste.php'],
    ['label' => 'Produits', 'key' => 'produit', 'path' => 'produit/liste.php'],
    ['label' => 'Commandes', 'key' => 'commande', 'path' => 'commande/liste.php'],
    ['label' => 'Livreurs', 'key' => 'livreur', 'path' => 'livreur/liste.php'],
    ['label' => 'Factures', 'key' => 'facture', 'path' => 'facture/liste.php'],
    ['label' => 'Paiements', 'key' => 'paiement', 'path' => 'paiement/liste.php'],
];

gc_render_header('Tableau de bord', 'home', '');

echo '<section class="stats-grid">';
foreach ($dashboardCards as $card) {
    echo '<div class="stat-card">';
    echo '<h3>' . gc_escape($card['label']) . '</h3>';
    echo '<strong>' . gc_count_rows($modules[$card['key']]['table']) . '</strong>';
    echo '</div>';
}
echo '</section>';

echo '<section class="content-card">';
echo '<div class="section-head">';
echo '<h2>Acces rapide</h2>';
echo '<span class="hero-text">Tous les modules sont relies entre eux et prets a l emploi.</span>';
echo '</div>';
echo '<div class="quick-grid">';
foreach ($dashboardCards as $card) {
    echo '<a class="quick-card" href="' . gc_escape($card['path']) . '">';
    echo '<span>' . gc_escape($card['label']) . '</span>';
    echo '<strong>' . gc_count_rows($modules[$card['key']]['table']) . '</strong>';
    echo '<span>Ouvrir le module</span>';
    echo '</a>';
}
echo '</div>';
echo '</section>';

gc_render_footer();
