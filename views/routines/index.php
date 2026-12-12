<?php
/**
 * Vista: Lista de Rutinas
 *
 * CLIENTE: Muestra las rutinas recibidas del SERVIDOR
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Gestión de Rutinas de Ejercicios</h2>

<div class="actions">
    <a href="/index.php?controller=routine&action=create" class="btn btn-primary">➕ Nueva Rutina</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Rutina</th>
            <th>Miembro</th>
            <th>Objetivo</th>
            <th>Nivel</th>
            <th>Días</th>
            <th>Ejercicios</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($routines)) : ?>
            <tr>
                <td colspan="9" class="text-center">No hay rutinas registradas</td>
            </tr>
        <?php else : ?>
            <?php foreach ($routines as $routine) : ?>
                <tr>
                    <td><?php echo (int) $routine['id']; ?></td>
                    <td><?php echo htmlspecialchars($routine['name']); ?></td>
                    <td><?php echo htmlspecialchars($routine['member_name']); ?></td>
                    <td><?php echo htmlspecialchars(Routine::GOALS[$routine['goal']]); ?></td>
                    <td><?php echo htmlspecialchars(Routine::LEVELS[$routine['level']]); ?></td>
                    <td><?php echo htmlspecialchars($routine['training_days']); ?></td>
                    <td><?php echo (int) $routine['exercise_count']; ?></td>
                    <td>
                        <span class="badge badge-<?php echo $routine['status'] === 'active' ? 'success' : 'warning'; ?>">
                            <?php echo htmlspecialchars(Routine::STATUSES[$routine['status']]); ?>
                        </span>
                    </td>
                    <td class="actions-cell">
                        <a href="/index.php?controller=routine&action=show&id=<?php echo (int) $routine['id']; ?>" class="btn btn-sm btn-primary">Ejercicios</a>
                        <a href="/index.php?controller=routine&action=edit&id=<?php echo (int) $routine['id']; ?>" class="btn btn-sm btn-secondary">Editar</a>
                        <form method="POST" action="/index.php?controller=routine&action=delete" class="inline-form"
                              onsubmit="return confirm('¿Está seguro de eliminar esta rutina y sus ejercicios?')">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                            <input type="hidden" name="id" value="<?php echo (int) $routine['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
