<?php

/**
 * Controlador de Rutinas de Ejercicios (Grupo #3)
 *
 * Recibe las peticiones HTTP del CLIENTE, valida los datos en el SERVIDOR
 * y coordina el MODELO con la VISTA.
 *
 * Toda operación que modifica datos exige método POST y un token CSRF.
 */

require_once __DIR__ . '/../models/Routine.php';
require_once __DIR__ . '/../models/Member.php';

class RoutineController
{
    private $routineModel;
    private $memberModel;

    public function __construct()
    {
        $this->routineModel = new Routine();
        $this->memberModel = new Member();

        if (session_status() === PHP_SESSION_NONE) {
            session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    /**
     * GET: lista las rutinas
     */
    public function index()
    {
        $routines = $this->routineModel->getAll();
        $csrfToken = $_SESSION['csrf_token'];
        require_once __DIR__ . '/../views/routines/index.php';
    }

    /**
     * GET: muestra una rutina con sus ejercicios
     */
    public function show()
    {
        $routine = $this->findRoutine($_GET['id'] ?? null);
        $this->renderShow($routine, $this->emptyExercise(), []);
    }

    /**
     * GET: muestra el formulario de creación
     */
    public function create()
    {
        $this->renderForm('create', [
            'member_id' => '',
            'name' => '',
            'goal' => '',
            'level' => '',
            'training_days' => [],
            'duration_weeks' => '4',
            'status' => 'active',
            'description' => '',
        ], []);
    }

    /**
     * POST: guarda una nueva rutina
     */
    public function store()
    {
        $this->requireValidPost();
        $routine = $this->readRoutine();
        $errors = $this->validateRoutine($routine);

        if (empty($errors)) {
            $id = $this->routineModel->create($routine);
            $this->redirect('show', ['id' => $id, 'success' => 'created']);
        }

        $this->renderForm('create', $routine, $errors);
    }

    /**
     * GET: muestra el formulario de edición
     */
    public function edit()
    {
        $routine = $this->findRoutine($_GET['id'] ?? null);
        $routine['training_days'] = explode(', ', $routine['training_days']);
        $this->renderForm('edit', $routine, []);
    }

    /**
     * POST: actualiza una rutina
     */
    public function update()
    {
        $this->requireValidPost();
        $id = $this->findRoutine($_POST['id'] ?? null)['id'];
        $routine = $this->readRoutine();
        $errors = $this->validateRoutine($routine);

        if (empty($errors)) {
            $this->routineModel->update($id, $routine);
            $this->redirect('show', ['id' => $id, 'success' => 'updated']);
        }

        $this->renderForm('edit', $routine + ['id' => $id], $errors);
    }

    /**
     * POST: elimina una rutina y sus ejercicios
     */
    public function delete()
    {
        $this->requireValidPost();
        $routine = $this->findRoutine($_POST['id'] ?? null);
        $this->routineModel->delete($routine['id']);
        $this->redirect('index', ['success' => 'deleted']);
    }

    /**
     * POST: agrega un ejercicio a la rutina
     */
    public function storeExercise()
    {
        $this->requireValidPost();
        $routine = $this->findRoutine($_POST['routine_id'] ?? null);
        $exercise = $this->readExercise();
        $errors = $this->validateExercise($exercise);

        if (empty($errors)) {
            $this->routineModel->addExercise($routine['id'], $exercise);
            $this->redirect('show', ['id' => $routine['id'], 'success' => 'created']);
        }

        $this->renderShow($routine, $exercise, $errors);
    }

    /**
     * GET: muestra la rutina con un ejercicio cargado para editar
     */
    public function editExercise()
    {
        $exercise = $this->findExercise($_GET['id'] ?? null);
        $this->renderShow($this->findRoutine($exercise['routine_id']), $exercise, []);
    }

    /**
     * POST: actualiza un ejercicio
     */
    public function updateExercise()
    {
        $this->requireValidPost();
        $current = $this->findExercise($_POST['id'] ?? null);
        $exercise = $this->readExercise();
        $errors = $this->validateExercise($exercise);

        if (empty($errors)) {
            $this->routineModel->updateExercise($current['id'], $exercise);
            $this->redirect('show', ['id' => $current['routine_id'], 'success' => 'updated']);
        }

        $this->renderShow(
            $this->findRoutine($current['routine_id']),
            $exercise + ['id' => $current['id']],
            $errors
        );
    }

    /**
     * POST: elimina un ejercicio
     */
    public function deleteExercise()
    {
        $this->requireValidPost();
        $exercise = $this->findExercise($_POST['id'] ?? null);
        $this->routineModel->deleteExercise($exercise['id']);
        $this->redirect('show', ['id' => $exercise['routine_id'], 'success' => 'deleted']);
    }

    // ---------------------------------------------------------------
    // Respuestas al CLIENTE
    // ---------------------------------------------------------------

    private function renderForm($view, $routine, $errors)
    {
        $members = $this->memberModel->getAll();
        $csrfToken = $_SESSION['csrf_token'];
        require __DIR__ . '/../views/routines/' . ($view === 'edit' ? 'edit' : 'create') . '.php';
    }

    private function renderShow($routine, $exercise, $errors)
    {
        $exercises = $this->routineModel->getExercises($routine['id']);
        $csrfToken = $_SESSION['csrf_token'];
        require __DIR__ . '/../views/routines/show.php';
    }

    /**
     * @return never
     */
    private function redirect($action, $params = [])
    {
        $query = http_build_query(['controller' => 'routine', 'action' => $action] + $params);
        header('Location: /index.php?' . $query);
        exit;
    }

    // ---------------------------------------------------------------
    // Seguridad y validación en el SERVIDOR
    // ---------------------------------------------------------------

    /**
     * Rechaza peticiones que no sean POST o que no traigan el token CSRF correcto
     */
    private function requireValidPost()
    {
        $token = $_POST['csrf_token'] ?? '';
        if (
            $_SERVER['REQUEST_METHOD'] !== 'POST'
            || !is_string($token)
            || !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            $this->redirect('index', ['error' => 'invalid_request']);
        }
    }

    private function findRoutine($id)
    {
        $id = $this->parseId($id);
        $routine = $id ? $this->routineModel->getById($id) : false;
        if (!$routine) {
            $this->redirect('index', ['error' => 'not_found']);
        }
        return $routine;
    }

    private function findExercise($id)
    {
        $id = $this->parseId($id);
        $exercise = $id ? $this->routineModel->getExerciseById($id) : false;
        if (!$exercise) {
            $this->redirect('index', ['error' => 'not_found']);
        }
        return $exercise;
    }

    /**
     * Convierte un ID recibido del CLIENTE en entero (rango INTEGER de PostgreSQL)
     *
     * @return int|false
     */
    private function parseId($id)
    {
        return filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
    }

    /**
     * Lee un campo de texto del formulario, ignorando valores que no sean texto
     */
    private function postText($field)
    {
        $value = $_POST[$field] ?? '';
        return is_string($value) && mb_check_encoding($value, 'UTF-8') ? trim($value) : '';
    }

    private function readRoutine()
    {
        $days = $_POST['training_days'] ?? [];
        return [
            'member_id' => $this->postText('member_id'),
            'name' => $this->postText('name'),
            'goal' => $this->postText('goal'),
            'level' => $this->postText('level'),
            // Solo se conservan días conocidos y en el orden de la semana
            'training_days' => is_array($days)
                ? array_values(array_filter(Routine::DAYS, function ($day) use ($days) {
                    return in_array($day, $days, true);
                }))
                : [],
            'duration_weeks' => $this->postText('duration_weeks'),
            'status' => $this->postText('status'),
            'description' => $this->postText('description'),
        ];
    }

    private function validateRoutine($data)
    {
        $errors = [];
        $memberId = $this->parseId($data['member_id']);

        if (!$memberId || !$this->memberModel->getById($memberId)) {
            $errors['member_id'] = 'Debe seleccionar un miembro válido';
        }
        if ($data['name'] === '' || mb_strlen($data['name']) > 100) {
            $errors['name'] = 'El nombre es requerido (máximo 100 caracteres)';
        }
        if (!isset(Routine::GOALS[$data['goal']])) {
            $errors['goal'] = 'Debe seleccionar un objetivo';
        }
        if (!isset(Routine::LEVELS[$data['level']])) {
            $errors['level'] = 'Debe seleccionar un nivel';
        }
        if (empty($data['training_days'])) {
            $errors['training_days'] = 'Debe seleccionar al menos un día';
        }
        if (!$this->isIntBetween($data['duration_weeks'], 1, 52)) {
            $errors['duration_weeks'] = 'La duración debe estar entre 1 y 52 semanas';
        }
        if (!isset(Routine::STATUSES[$data['status']])) {
            $errors['status'] = 'Debe seleccionar un estado';
        }
        if (mb_strlen($data['description']) > 1000) {
            $errors['description'] = 'La descripción admite máximo 1000 caracteres';
        }

        return $errors;
    }

    private function emptyExercise()
    {
        return [
            'name' => '',
            'muscle_group' => '',
            'sets' => '3',
            'reps' => '10',
            'weight_kg' => '',
            'rest_seconds' => '60',
        ];
    }

    private function readExercise()
    {
        $exercise = [];
        foreach (array_keys($this->emptyExercise()) as $field) {
            $exercise[$field] = $this->postText($field);
        }
        return $exercise;
    }

    private function validateExercise($data)
    {
        $errors = [];

        if ($data['name'] === '' || mb_strlen($data['name']) > 100) {
            $errors['name'] = 'El ejercicio es requerido (máximo 100 caracteres)';
        }
        if (!isset(Routine::MUSCLE_GROUPS[$data['muscle_group']])) {
            $errors['muscle_group'] = 'Debe seleccionar un grupo muscular';
        }
        if (!$this->isIntBetween($data['sets'], 1, 20)) {
            $errors['sets'] = 'Las series deben estar entre 1 y 20';
        }
        if (!$this->isIntBetween($data['reps'], 1, 100)) {
            $errors['reps'] = 'Las repeticiones deben estar entre 1 y 100';
        }
        if (
            $data['weight_kg'] !== ''
            && (!preg_match('/^\d{1,3}(\.\d{1,2})?$/', $data['weight_kg']) || (float) $data['weight_kg'] > 500)
        ) {
            $errors['weight_kg'] = 'El peso debe estar entre 0 y 500 kg (máximo 2 decimales)';
        }
        if (!$this->isIntBetween($data['rest_seconds'], 0, 600)) {
            $errors['rest_seconds'] = 'El descanso debe estar entre 0 y 600 segundos';
        }

        return $errors;
    }

    private function isIntBetween($value, $min, $max)
    {
        $options = ['options' => ['min_range' => $min, 'max_range' => $max]];
        return filter_var($value, FILTER_VALIDATE_INT, $options) !== false;
    }
}
