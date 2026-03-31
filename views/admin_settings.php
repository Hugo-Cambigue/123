<?php
$pageTitle = 'Parametres - KanbanFlow';
require __DIR__ . '/layout/header.php';
?>

<div class="page-header">
    <h1>Parametres du site</h1>
</div>

<section class="card">
    <h2 class="card-title">Configuration</h2>
    <p class="text-muted">
        Cette page constitue la base du futur module d'administration du site
        (couleurs, nom du site, options globales, etc.).
    </p>

    <form method="POST" action="index.php?action=update_settings">
        <button type="submit" class="btn btn-primary">Valider</button>
    </form>
</section>

<?php require __DIR__ . '/layout/footer.php'; ?>