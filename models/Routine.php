<?php

/**
 * Modelo de Rutina de Ejercicios (Grupo #3)
 *
 * Capa de acceso a datos para las rutinas y sus ejercicios.
 * Se ejecuta en el SERVIDOR y es la única que se comunica con la base de datos.
 * Los valores que llegan del CLIENTE siempre viajan como parámetros
 * de sentencias preparadas.
 */

require_once __DIR__ . '/../config/database.php';

class Routine
{
    /** Valores permitidos (código guardado => texto mostrado al CLIENTE) */
    public const LEVELS = [
        'beginner' => 'Principiante',
        'intermediate' => 'Intermedio',
        'advanced' => 'Avanzado',
    ];

    public const GOALS = [
        'strength' => 'Fuerza',
        'hypertrophy' => 'Hipertrofia',
        'fat_loss' => 'Pérdida de grasa',
        'endurance' => 'Resistencia',
        'mobility' => 'Movilidad',
    ];

    public const STATUSES = [
        'active' => 'Activa',
        'inactive' => 'Inactiva',
    ];

    public const DAYS = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

    public const MUSCLE_GROUPS = [
        'chest' => 'Pecho',
        'back' => 'Espalda',
        'legs' => 'Piernas',
        'shoulders' => 'Hombros',
        'arms' => 'Brazos',
        'core' => 'Core',
        'cardio' => 'Cardio',
        'full_body' => 'Cuerpo completo',
    ];

    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Obtiene todas las rutinas con el nombre del miembro y su total de ejercicios
     *
     * @return array Lista de rutinas
     */
    public function getAll()
    {
        $stmt = $this->db->prepare(
            "SELECT r.*, m.name AS member_name, COUNT(e.id) AS exercise_count
             FROM routines r
             INNER JOIN members m ON r.member_id = m.id
             LEFT JOIN routine_exercises e ON e.routine_id = r.id
             GROUP BY r.id, m.name
             ORDER BY r.created_at DESC, r.id DESC"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Obtiene una rutina por ID
     *
     * @param int $id ID de la rutina
     * @return array|false Datos de la rutina o false si no existe
     */
    public function getById($id)
    {
        $stmt = $this->db->prepare(
            "SELECT r.*, m.name AS member_name
             FROM routines r
             INNER JOIN members m ON r.member_id = m.id
             WHERE r.id = :id"
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Crea una rutina
     *
     * @param array $data Datos ya validados por el controlador
     * @return int ID de la rutina creada
     */
    public function create($data)
    {
        $stmt = $this->db->prepare(
            "INSERT INTO routines
                (member_id, name, goal, level, training_days, duration_weeks, status, description)
             VALUES
                (:member_id, :name, :goal, :level, :training_days, :duration_weeks, :status, :description)
             RETURNING id"
        );
        $stmt->execute($this->routineParams($data));
        return (int) $stmt->fetchColumn();
    }

    /**
     * Actualiza una rutina existente
     *
     * @param int $id ID de la rutina
     * @param array $data Datos ya validados por el controlador
     * @return bool True si se actualizó correctamente
     */
    public function update($id, $data)
    {
        $stmt = $this->db->prepare(
            "UPDATE routines
             SET member_id = :member_id, name = :name, goal = :goal, level = :level,
                 training_days = :training_days, duration_weeks = :duration_weeks,
                 status = :status, description = :description
             WHERE id = :id"
        );
        return $stmt->execute($this->routineParams($data) + ['id' => $id]);
    }

    /**
     * Elimina una rutina (sus ejercicios se eliminan en cascada)
     *
     * @param int $id ID de la rutina
     * @return bool True si la rutina existía y se eliminó
     */
    public function delete($id)
    {
        $stmt = $this->db->prepare("DELETE FROM routines WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Obtiene los ejercicios de una rutina
     *
     * @param int $routineId ID de la rutina
     * @return array Lista de ejercicios en orden de registro
     */
    public function getExercises($routineId)
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM routine_exercises WHERE routine_id = :routine_id ORDER BY id ASC"
        );
        $stmt->execute(['routine_id' => $routineId]);
        return $stmt->fetchAll();
    }

    /**
     * Obtiene un ejercicio por ID
     *
     * @param int $id ID del ejercicio
     * @return array|false Datos del ejercicio o false si no existe
     */
    public function getExerciseById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM routine_exercises WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Agrega un ejercicio a una rutina
     *
     * @param int $routineId ID de la rutina
     * @param array $data Datos ya validados por el controlador
     * @return bool True si se guardó correctamente
     */
    public function addExercise($routineId, $data)
    {
        $stmt = $this->db->prepare(
            "INSERT INTO routine_exercises
                (routine_id, name, muscle_group, sets, reps, weight_kg, rest_seconds)
             VALUES
                (:routine_id, :name, :muscle_group, :sets, :reps, :weight_kg, :rest_seconds)"
        );
        return $stmt->execute($this->exerciseParams($data) + ['routine_id' => $routineId]);
    }

    /**
     * Actualiza un ejercicio
     *
     * @param int $id ID del ejercicio
     * @param array $data Datos ya validados por el controlador
     * @return bool True si se actualizó correctamente
     */
    public function updateExercise($id, $data)
    {
        $stmt = $this->db->prepare(
            "UPDATE routine_exercises
             SET name = :name, muscle_group = :muscle_group, sets = :sets, reps = :reps,
                 weight_kg = :weight_kg, rest_seconds = :rest_seconds
             WHERE id = :id"
        );
        return $stmt->execute($this->exerciseParams($data) + ['id' => $id]);
    }

    /**
     * Elimina un ejercicio
     *
     * @param int $id ID del ejercicio
     * @return bool True si se eliminó correctamente
     */
    public function deleteExercise($id)
    {
        $stmt = $this->db->prepare("DELETE FROM routine_exercises WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    private function routineParams($data)
    {
        return [
            'member_id' => $data['member_id'],
            'name' => $data['name'],
            'goal' => $data['goal'],
            'level' => $data['level'],
            'training_days' => implode(', ', $data['training_days']),
            'duration_weeks' => $data['duration_weeks'],
            'status' => $data['status'],
            'description' => $data['description'] !== '' ? $data['description'] : null,
        ];
    }

    private function exerciseParams($data)
    {
        return [
            'name' => $data['name'],
            'muscle_group' => $data['muscle_group'],
            'sets' => $data['sets'],
            'reps' => $data['reps'],
            'weight_kg' => $data['weight_kg'] !== '' ? $data['weight_kg'] : null,
            'rest_seconds' => $data['rest_seconds'],
        ];
    }
}
