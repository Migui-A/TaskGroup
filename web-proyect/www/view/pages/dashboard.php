<?php
session_start();
require_once 'model/db_connect.php'; // conexión a la BD

// Comprobar si el usuario ha iniciado sesión
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Obtener información del usuario
$stmtUser = $conn->prepare("SELECT username, email FROM usuario WHERE id = ?");
$stmtUser->bind_param("i", $user_id);
$stmtUser->execute();
$user = $stmtUser->get_result()->fetch_assoc();

// Obtener los proyectos del usuario
$queryProjects = "
    SELECT p.id, p.name, p.description,
           s.num_tasks_completed, s.num_tasks_pending
    FROM project p
    INNER JOIN PERTENECE_A pa ON p.id = pa.id_project
    LEFT JOIN stats s ON s.id_project = p.id
    WHERE pa.id_user = ?";
$stmtProjects = $conn->prepare($queryProjects);
$stmtProjects->bind_param("i", $user_id);
$stmtProjects->execute();
$projects = $stmtProjects->get_result();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TaskGroup - Mis Proyectos</title>
    <link rel="stylesheet" href="css/dashboard.css">
</head>

<body>

    <!-- SVG reutilizables -->
    <svg style="display: none;">
        <symbol id="icon-calendar" viewBox="0 0 24 24" fill="none">
            <path d="M8 2V5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                stroke-linejoin="round" />
            <path d="M16 2V5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                stroke-linejoin="round" />
            <path d="M3.5 9.08984H20.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                stroke-linejoin="round" />
            <path
                d="M21 8.5V17C21 20 19.5 22 16 22H8C4.5 22 3 20 3 17V8.5C3 5.5 4.5 3.5 8 3.5H16C19.5 3.5 21 5.5 21 8.5Z"
                stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M12 13.7H12.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round" />
            <path d="M8.3 13.7H8.31" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round" />
            <path d="M8.3 16.7H8.31" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round" />
        </symbol>

        <symbol id="icon-members" viewBox="0 0 24 24" fill="none">
            <path d="M22 21V19C22 17.1 20.7 15.6 19 15.1
                     M15.5 3.3C17 3.9 18 5.3 18 7
                     C18 8.7 17 10.1 15.5 10.7
                     M17 21C17 19.1 17 18.2 16.7 17.5
                     C16.3 16.5 15.5 15.7 14.5 15.3
                     C13.8 15 12.9 15 11 15H8
                     C6.1 15 5.2 15 4.5 15.3
                     C3.5 15.7 2.7 16.5 2.3 17.5
                     C2 18.2 2 19.1 2 21
                     M13.5 7C13.5 9.2 11.7 11 9.5 11
                     C7.3 11 5.5 9.2 5.5 7
                     C5.5 4.8 7.3 3 9.5 3
                     C11.7 3 13.5 4.8 13.5 7Z"
                stroke="currentColor" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round" />
        </symbol>
    </svg>

    <header class="app-header">
        <div class="header-group left-group">
            <div class="app-logo-and-text-group">
                <span class="logo-icon-dashboard" aria-hidden="true"></span>
                <div class="app-title-stacked-group">
                    <span class="app-name-main">TaskGroup</span>
                    <span class="app-subtitle">Mis Proyectos</span>
                </div>
            </div>
        </div>

        <div class="header-group right-group">
            <div class="user-profile js-open-profile-modal">
                <div class="user-avatar-lg avatar-de">
                    <?= strtoupper(substr($user['username'], 0, 2)); ?>
                </div>
                <div class="user-details">
                    <span class="user-name"><?= htmlspecialchars($user['username']); ?></span>
                    <span class="user-email"><?= htmlspecialchars($user['email']); ?></span>
                </div>
            </div>

            <form action="logout.php" method="post">
                <button class="logout-btn" aria-label="Cerrar sesión" type="submit">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                        <path
                            d="M17 16L21 12M21 12L17 8M21 12H9M13 16V17C13 19.2 11.2 21 9 21H5C2.8 21 1 19.2 1 17V7C1 4.8 2.8 3 5 3H9C11.2 3 13 4.8 13 7V8"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>
            </form>
        </div>
    </header>

    <main class="main-content">
        <section class="projects-container">
            <div class="section-heading">
                <div class="text-group">
                    <h1>Tus Proyectos</h1>
                    <p>Gestiona y colabora en proyectos con tu equipo</p>
                </div>
                <button id="open-new-project-modal" class="new-project-button">
                    <span aria-hidden="true">+</span> Nuevo Proyecto
                </button>
            </div>

            <div class="projects-grid">
                <?php if ($projects->num_rows > 0): ?>
                    <?php while ($project = $projects->fetch_assoc()): 
                        $total = $project['num_tasks_completed'] + $project['num_tasks_pending'];
                        $progress = $total > 0 ? round(($project['num_tasks_completed'] / $total) * 100) : 0;
                    ?>
                    <article class="project-card">
                        <div class="card-title-row">
                            <h2 class="project-title"><?= htmlspecialchars($project['name']); ?></h2>
                            <span class="task-summary">
                                <?= $project['num_tasks_completed'] ?>/<?= $total ?> tareas
                            </span>
                        </div>
                        <p class="project-description"><?= htmlspecialchars($project['description']); ?></p>

                        <div class="progress-section">
                            <div class="progress-info">
                                <span class="progress-label">Progreso</span>
                                <span class="progress-percentage"><?= $progress ?>%</span>
                            </div>
                            <div class="progress-bar-bg">
                                <div class="progress-bar" style="width: <?= $progress ?>%;"></div>
                            </div>
                        </div>
                    </article>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p>No tienes proyectos todavía. ¡Crea uno nuevo!</p>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <div id="modal-overlay" class="modal-overlay">
        <div class="modal-content">
            <button id="close-modal-btn" class="close-button">&times;</button>

            <h2>Crear Nuevo Proyecto</h2>
            <p>Crea un proyecto para colaborar con tu equipo</p>

            <form action="controller/crear_proyecto.php" method="POST">
                <label for="project-name">Nombre del Proyecto</label>
                <input type="text" id="project-name" name="project_name" required>

                <label for="project-description">Descripción</label>
                <textarea id="project-description" name="project_description" rows="10"></textarea>

                <div class="modal-actions">
                    <button type="button" id="cancel-btn" class="btn btn-secondary">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Crear Proyecto</button>
                </div>
            </form>
        </div>
    </div>

    <script src="js/dashboard.js"></script>
</body>
</html>
