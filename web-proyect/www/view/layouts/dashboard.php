<?php
// file: view/layouts/dashboard.php

// 1. Aseguramos que $view esté disponible (Patrón del index.php)
if (!isset($view)) {
    require_once(__DIR__ . "/../../core/ViewManager.php");
    $view = ViewManager::getInstance();
}

// 2. Recuperamos los datos que nos envió el Controlador
$user = $view->getVariable("user");
$projects = $view->getVariable("projects");

// 3. Cargamos los mensajes de idioma
require_once __DIR__ . '/../messages/messages_es.php';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TaskGroup - <?= $i18n_messages['my_projects'] ?></title>
    
    <!-- RUTAS CORREGIDAS: css/dashboard.css (relativo a index.php) -->
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body>
    <header class="app-header">
        <h1>TaskGroup</h1>
        <!-- Añadido pequeño detalle de usuario -->
        <div class="user-info" style="position: absolute; right: 20px; top: 20px; color: white;">
             <?= htmlspecialchars($user->alias ?? '') ?> 
             <a href="index.php?controller=user&action=logout" style="color: #ddd; margin-left: 10px; font-size: 0.8em;">(Salir)</a>
        </div>
    </header>

    <main class="main-content">
        <section class="projects-container">
            <div class="section-heading">
                <h1><?= $i18n_messages['your_projects'] ?></h1>
                <p><?= $i18n_messages['manage_projects_with_team'] ?></p>
                
                <!-- Botón para añadir proyecto (Redirigido al controlador o JS) -->
                <button id="open-new-project-modal" class="new-project-button" onclick="window.location.href='index.php?controller=project&action=add'">
                    + <?= $i18n_messages['new_project'] ?>
                </button>
            </div>

            <div class="projects-grid">
                <!-- Comprobamos si hay proyectos -->
                <?php if (empty($projects)): ?>
                    <div class="no-projects">
                        <p>No tienes proyectos aún.</p>
                    </div>
                <?php else: ?>
                    <?php foreach($projects as $project): ?>
                    <article class="project-card">
                        <div class="card-title-row">
                            <!-- ENLACE CORREGIDO: Apunta al controlador, no a task.php directo -->
                            <a href="index.php?controller=project&action=task&project_id=<?= $project->id ?>" class="project-title-link">
                                <h2 class="project-title"><?= htmlspecialchars($project->name) ?></h2>
                            </a>
                            <span class="task-summary"><?= $project->completedTasks ?? 0 ?>/<?= $project->totalTasks ?? 0 ?> <?= $i18n_messages['tasks'] ?></span>
                        </div>
                        <p class="project-description"><?= htmlspecialchars($project->description) ?></p>

                        <div class="progress-section">
                            <div class="progress-info">
                                <span class="progress-label"><?= $i18n_messages['progress'] ?></span>
                                <span class="progress-percentage"><?= $project->progress ?? 0 ?>%</span>
                            </div>
                            <div class="progress-bar-bg">
                                <div class="progress-bar" style="width: <?= $project->progress ?? 0 ?>%;"></div>
                            </div>
                        </div>

                        <div class="card-footer">
                            <span class="member-count"><?= isset($project->members) ? count($project->members) : 0 ?> <?= $i18n_messages['members'] ?></span>
                            <div class="member-avatars-group">
                                <?php if(isset($project->members)): ?>
                                    <?php foreach($project->members as $member): ?>
                                        <div class="user-avatar-sm" title="<?= htmlspecialchars($member->alias) ?>">
                                            <?= strtoupper(substr($member->alias,0,2)) ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="card-creation-date">
                            <?= $i18n_messages['created'] ?> <?= $project->createdAgo ?? '' ?>
                        </div>
                    </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </main>
    
    <!-- RUTA CORREGIDA: js/dashboard.js -->
    <script src="js/dashboard.js"></script>
</body>
</html>