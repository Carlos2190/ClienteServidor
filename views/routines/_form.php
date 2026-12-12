<?php
/**
 * Vista parcial: campos del formulario de Rutina
 *
 * CLIENTE: Captura los datos que se envían al SERVIDOR por POST
 */
?>
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">

<div class="form-group">
    <label for="name">Nombre de la Rutina *</label>
    <input id="name" name="name" type="text" required maxlength="100" placeholder="Ej: Fuerza tren superior"
           value="<?php echo htmlspecialchars($routine['name'] ?? ''); ?>"
           class="<?php echo isset($errors['name']) ? 'error' : ''; ?>">
    <?php if (isset($errors['name'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['name']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="member_id">Miembro *</label>
    <select id="member_id" name="member_id" required class="<?php echo isset($errors['member_id']) ? 'error' : ''; ?>">
        <option value="">Seleccione...</option>
        <?php foreach ($members as $member) : ?>
            <option value="<?php echo (int) $member['id']; ?>"
                <?php echo (string) $member['id'] === (string) $routine['member_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($member['name']); ?></option>
        <?php endforeach; ?>
    </select>
    <?php if (isset($errors['member_id'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['member_id']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="goal">Objetivo *</label>
    <select id="goal" name="goal" required class="<?php echo isset($errors['goal']) ? 'error' : ''; ?>">
        <option value="">Seleccione...</option>
        <?php foreach (Routine::GOALS as $value => $label) : ?>
            <option value="<?php echo htmlspecialchars($value); ?>"
                <?php echo $routine['goal'] === $value ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
        <?php endforeach; ?>
    </select>
    <?php if (isset($errors['goal'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['goal']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="level">Nivel *</label>
    <select id="level" name="level" required class="<?php echo isset($errors['level']) ? 'error' : ''; ?>">
        <option value="">Seleccione...</option>
        <?php foreach (Routine::LEVELS as $value => $label) : ?>
            <option value="<?php echo htmlspecialchars($value); ?>"
                <?php echo $routine['level'] === $value ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
        <?php endforeach; ?>
    </select>
    <?php if (isset($errors['level'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['level']); ?></span>
    <?php endif; ?>
</div>

<fieldset class="form-group checkbox-group">
    <legend>Días de Entrenamiento *</legend>
    <?php foreach (Routine::DAYS as $day) : ?>
        <label>
            <input type="checkbox" name="training_days[]" value="<?php echo htmlspecialchars($day); ?>"
                <?php echo in_array($day, $routine['training_days'], true) ? 'checked' : ''; ?>>
            <?php echo htmlspecialchars($day); ?>
        </label>
    <?php endforeach; ?>
    <?php if (isset($errors['training_days'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['training_days']); ?></span>
    <?php endif; ?>
</fieldset>

<div class="form-group">
    <label for="duration_weeks">Duración (semanas) *</label>
    <input id="duration_weeks" name="duration_weeks" type="number" required min="1" max="52"
           value="<?php echo htmlspecialchars($routine['duration_weeks'] ?? ''); ?>"
           class="<?php echo isset($errors['duration_weeks']) ? 'error' : ''; ?>">
    <?php if (isset($errors['duration_weeks'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['duration_weeks']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="status">Estado *</label>
    <select id="status" name="status" required class="<?php echo isset($errors['status']) ? 'error' : ''; ?>">
        <?php foreach (Routine::STATUSES as $value => $label) : ?>
            <option value="<?php echo htmlspecialchars($value); ?>"
                <?php echo $routine['status'] === $value ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
        <?php endforeach; ?>
    </select>
    <?php if (isset($errors['status'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['status']); ?></span>
    <?php endif; ?>
</div>

<div class="form-group">
    <label for="description">Descripción</label>
    <textarea id="description" name="description" rows="3" maxlength="1000"
              class="<?php echo isset($errors['description']) ? 'error' : ''; ?>"><?php echo htmlspecialchars($routine['description'] ?? ''); ?></textarea>
    <?php if (isset($errors['description'])) : ?>
        <span class="error-message"><?php echo htmlspecialchars($errors['description']); ?></span>
    <?php endif; ?>
</div>
