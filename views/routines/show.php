<?php
/**
 * Vista: Detalle de Rutina
 *
 * CLIENTE: Muestra la rutina con sus ejercicios y permite agregarlos, editarlos o eliminarlos
 */

require_once __DIR__ . '/../layouts/header.php';

$isEditing = isset($exercise['id']);
?>

<h2><?php echo htmlspecialchars($routine['name']); ?></h2>

<p class="routine-summary">
    <strong>Miembro:</strong> <?php echo htmlspecialchars($routine['member_name']); ?> ·
    <strong>Objetivo:</strong> <?php echo htmlspecialchars(Routine::GOALS[$routine['goal']]); ?> ·
    <strong>Nivel:</strong> <?php echo htmlspecialchars(Routine::LEVELS[$routine['level']]); ?> ·
    <strong>Días:</strong> <?php echo htmlspecialchars($routine['training_days']); ?> ·
    <strong>Duración:</strong> <?php echo (int) $routine['duration_weeks']; ?> semanas
</p>
<?php if (!empty($routine['description'])) : ?>
    <p class="routine-summary"><?php echo nl2br(htmlspecialchars($routine['description'])); ?></p>
<?php endif; ?>

<div class="actions">
    <a href="/index.php?controller=routine&action=index" class="btn btn-secondary">← Volver a Rutinas</a>
    <a href="/index.php?controller=routine&action=edit&id=<?php echo (int) $routine['id']; ?>" class="btn btn-primary">Editar Rutina</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>Ejercicio</th>
            <th>Grupo Muscular</th>
            <th>Series</th>
            <th>Repeticiones</th>
            <th>Peso</th>
            <th>Descanso</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($exercises)) : ?>
            <tr>
                <td colspan="7" class="text-center">Esta rutina aún no tiene ejercicios</td>
            </tr>
        <?php else : ?>
            <?php foreach ($exercises as $item) : ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['name']); ?></td>
                    <td><?php echo htmlspecialchars(Routine::MUSCLE_GROUPS[$item['muscle_group']]); ?></td>
                    <td><?php echo (int) $item['sets']; ?></td>
                    <td><?php echo (int) $item['reps']; ?></td>
                    <td><?php echo $item['weight_kg'] === null ? '-' : htmlspecialchars($item['weight_kg']) . ' kg'; ?></td>
                    <td><?php echo (int) $item['rest_seconds']; ?> s</td>
                    <td class="actions-cell">
                        <a href="/index.php?controller=routine&action=editExercise&id=<?php echo (int) $item['id']; ?>#exercise-form" class="btn btn-sm btn-secondary">Editar</a>
                        <form method="POST" action="/index.php?controller=routine&action=deleteExercise" class="inline-form"
                              onsubmit="return confirm('¿Está seguro de eliminar este ejercicio?')">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                            <input type="hidden" name="id" value="<?php echo (int) $item['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<h3 class="section-title" id="exercise-form"><?php echo $isEditing ? 'Editar Ejercicio' : 'Agregar Ejercicio'; ?></h3>

<form method="POST" action="/index.php?controller=routine&action=<?php echo $isEditing ? 'updateExercise' : 'storeExercise'; ?>" class="form">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
    <?php if ($isEditing) : ?>
        <input type="hidden" name="id" value="<?php echo (int) $exercise['id']; ?>">
    <?php else : ?>
        <input type="hidden" name="routine_id" value="<?php echo (int) $routine['id']; ?>">
    <?php endif; ?>

    <div class="form-group">
        <label for="name">Ejercicio *</label>
        <input id="name" name="name" type="text" required maxlength="100" placeholder="Ej: Peso muerto"
               value="<?php echo htmlspecialchars($exercise['name'] ?? ''); ?>"
               class="<?php echo isset($errors['name']) ? 'error' : ''; ?>">
        <?php if (isset($errors['name'])) : ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['name']); ?></span>
        <?php endif; ?>
    </div>
    <div class="form-group">
        <label for="muscle_group">Grupo Muscular *</label>
        <select id="muscle_group" name="muscle_group" required class="<?php echo isset($errors['muscle_group']) ? 'error' : ''; ?>">
            <option value="">Seleccione...</option>
            <?php foreach (Routine::MUSCLE_GROUPS as $value => $label) : ?>
                <option value="<?php echo htmlspecialchars($value); ?>"
                    <?php echo $exercise['muscle_group'] === $value ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['muscle_group'])) : ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['muscle_group']); ?></span>
        <?php endif; ?>
    </div>
    <div class="form-row">
    <div class="form-group">
        <label for="sets">Series *</label>
        <input id="sets" name="sets" type="number" required min="1" max="20"
               value="<?php echo htmlspecialchars($exercise['sets'] ?? ''); ?>"
               class="<?php echo isset($errors['sets']) ? 'error' : ''; ?>">
        <?php if (isset($errors['sets'])) : ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['sets']); ?></span>
        <?php endif; ?>
    </div>
    <div class="form-group">
        <label for="reps">Repeticiones *</label>
        <input id="reps" name="reps" type="number" required min="1" max="100"
               value="<?php echo htmlspecialchars($exercise['reps'] ?? ''); ?>"
               class="<?php echo isset($errors['reps']) ? 'error' : ''; ?>">
        <?php if (isset($errors['reps'])) : ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['reps']); ?></span>
        <?php endif; ?>
    </div>
    <div class="form-group">
        <label for="weight_kg">Peso (kg)</label>
        <input id="weight_kg" name="weight_kg" type="number" min="0" max="500" step="0.01"
               value="<?php echo htmlspecialchars($exercise['weight_kg'] ?? ''); ?>"
               class="<?php echo isset($errors['weight_kg']) ? 'error' : ''; ?>">
        <?php if (isset($errors['weight_kg'])) : ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['weight_kg']); ?></span>
        <?php endif; ?>
    </div>
    <div class="form-group">
        <label for="rest_seconds">Descanso (s) *</label>
        <input id="rest_seconds" name="rest_seconds" type="number" required min="0" max="600"
               value="<?php echo htmlspecialchars($exercise['rest_seconds'] ?? ''); ?>"
               class="<?php echo isset($errors['rest_seconds']) ? 'error' : ''; ?>">
        <?php if (isset($errors['rest_seconds'])) : ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['rest_seconds']); ?></span>
        <?php endif; ?>
    </div>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?php echo $isEditing ? 'Actualizar' : 'Agregar'; ?></button>
        <?php if ($isEditing) : ?>
            <a href="/index.php?controller=routine&action=show&id=<?php echo (int) $routine['id']; ?>" class="btn btn-secondary">Cancelar</a>
        <?php endif; ?>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
