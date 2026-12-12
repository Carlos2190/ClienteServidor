<?php
/**
 * Vista: Crear Rutina
 *
 * CLIENTE: Los campos del formulario están en _form.php (compartido entre crear y editar)
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Nueva Rutina</h2>

<form method="POST" action="/index.php?controller=routine&action=store" class="form">

    <?php require __DIR__ . '/_form.php'; ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="/index.php?controller=routine&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
