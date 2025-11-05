<?php
session_start();
require_once 'model/db_connect.php';

// Asegurar que el usuario está logueado
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Obtener ID del proyecto desde la URL (?id=)
if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}
$project_id = intval($_GET['id']);

// Obtener datos del proyecto
$stmt = $conn->prepare("SELECT name, description FROM project WHERE id = ?");
$stmt->bind_param("i", $project_id);
$stmt->execute();
$project = $stmt->get_result()->fetch_assoc();

if (!$project) {
    echo "<h2>Proyecto no encontrado</h2>";
    exit();
}

// Obtener estadísticas del proyecto
$queryStats = "
    SELECT 
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) AS resolved
    FROM task
    WHERE project_id = ?";
$stmtStats = $conn->prepare($queryStats);
$stmtStats->bind_param("i", $project_id);
$stmtStats->execute();
$stats = $stmtStats->get_result()->fetch_assoc();

$total = $stats['total'] ?? 0;
$pending = $stats['pending'] ?? 0;
$resolved = $stats['resolved'] ?? 0;
$progress = $total > 0 ? round(($resolved / $total) * 100) : 0;

// Obtener las tareas del proyecto
$stmtTasks = $conn->prepare("
    SELECT t.id, t.name, t.status, t.created_at, u.username AS assigned_user, c.username AS created_by
    FROM task t
    JOIN usuario u ON t.assigned_user_id = u.id
    JOIN usuario c ON t.created_by = c.id
    WHERE t.project_id = ?
    ORDER BY t.created_at DESC
");
$stmtTasks->bind_param("i", $project_id);
$stmtTasks->execute();
$tasks = $stmtTasks->get_result();

// Obtener miembros del proyecto
$stmtMembers = $conn->prepare("
    SELECT u.id, u.username, u.email
    FROM usuario u
    JOIN PERTENECE_A p ON u.id = p.id_user
    WHERE p.id_project = ?
");
$stmtMembers->bind_param("i", $project_id);
$stmtMembers->execute();
$members = $stmtMembers->get_result();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($project['name']); ?> - TaskGroup</title>
    <link rel="stylesheet" href="css/task.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
</head>

<body>
    <header class="project-detail-header">
        <div class="header-content">
            <div class="project-info">
                <a href="dashboard.php" class="back-link">
                    <span class="material-symbols-outlined">arrow_back</span> Volver a Proyectos
                </a>
                <h1 class="project-name"><?= htmlspecialchars($project['name']); ?></h1>
                <p class="project-subtitle"><?= htmlspecialchars($project['description']); ?></p>
            </div>
            <div class="project-actions">
                <form action="controller/delete_project.php" method="POST" style="display:inline;">
                    <input type="hidden" name="project_id" value="<?= $project_id; ?>">
                    <button class="action-btn delete-btn" type="submit">
                        <span class="material-symbols-outlined">delete</span> Eliminar Proyecto
                    </button>
                </form>
                <button class="action-btn add-user-btn js-open-add-user-modal">
                    <span class="material-symbols-outlined">person_add</span> Añadir Usuario
                </button>
                <button class="action-btn new-task-btn js-open-create-task-modal">
                    <span class="material-symbols-outlined">add</span> Nueva Tarea
                </button>
            </div>
        </div>
    </header>

    <main class="main-layout">
        <div class="main-left-column">
            <section class="card summary-card">
                <h2>Resumen del Proyecto</h2>
                <div class="summary-stats">
                    <div class="stat-item"><span class="stat-label">Tareas Totales</span><span class="stat-value"><?= $total; ?></span></div>
                    <div class="stat-item"><span class="stat-label">Pendientes</span><span class="stat-value pending-value"><?= $pending; ?></span></div>
                    <div class="stat-item"><span class="stat-label">Resueltas</span><span class="stat-value resolved-value"><?= $resolved; ?></span></div>
                    <div class="stat-item"><span class="stat-label">Progreso</span><span class="stat-value"><?= $progress; ?>%</span></div>
                </div>
                <div class="progress-bar-bg-lg">
                    <div class="progress-bar-lg" style="width: <?= $progress; ?>%;"></div>
                </div>
            </section>

            <section class="task-list">
                <?php if ($tasks->num_rows > 0): ?>
                    <?php while ($task = $tasks->fetch_assoc()): ?>
                        <div class="task-item <?= $task['status'] === 'resolved' ? 'resolved-item' : ''; ?>">
                            <div class="task-left">
                                <input type="checkbox" class="task-checkbox"
                                    <?= $task['status'] === 'resolved' ? 'checked' : ''; ?>>
                                <div class="task-details">
                                    <span class="task-title"><?= htmlspecialchars($task['name']); ?></span>
                                    <span class="task-meta">
                                        <?= htmlspecialchars($task['assigned_user']); ?> - Creada por <?= htmlspecialchars($task['created_by']); ?>
                                    </span>
                                </div>
                            </div>
                            <div class="task-actions">
                                <a href="controller/edit_task.php?id=<?= $task['id']; ?>" class="material-symbols-outlined edit-icon">edit</a>
                                <a href="controller/delete_task.php?id=<?= $task['id']; ?>&project_id=<?= $project_id; ?>" class="material-symbols-outlined trash-icon">delete</a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p>No hay tareas todavía. Crea una nueva con el botón de arriba.</p>
                <?php endif; ?>
            </section>
        </div>

        <div class="main-right-column">
            <section class="card members-card">
                <h2>Miembros del Equipo</h2>
                <p class="member-count"><?= $members->num_rows; ?> miembros</p>
                <ul class="member-list">
                    <?php while ($m = $members->fetch_assoc()): ?>
                        <li class="member-item">
                            <span class="avatar-sm"><?= strtoupper(substr($m['username'], 0, 2)); ?></span>
                            <div class="member-details">
                                <span class="member-name"><?= htmlspecialchars($m['username']); ?></span>
                                <?php if ($m['id'] == $user_id): ?><span class="member-role">(Tú)</span><?php endif; ?>
                            </div>
                        </li>
                    <?php endwhile; ?>
                </ul>
                <button class="add-user-small-btn js-open-add-user-modal">
                    <span class="material-symbols-outlined">person_add</span> Añadir Usuario
                </button>
            </section>
        </div>
    </main>

    <script src="js/task.js"></script>
</body>
</html>
