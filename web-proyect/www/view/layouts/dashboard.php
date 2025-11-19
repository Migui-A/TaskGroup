<?php
/**
 * dashboard.php
 * 
 * Página principal del usuario mostrando sus proyectos
 */

session_start();
require_once __DIR__ . '/../messages/messages_es.php';
require_once __DIR__ . '/../../model/entity/User.php';
require_once __DIR__ . '/../model/entity/Project.php';

// Comprobar sesión
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user = User::getById($_SESSION['user_id']);
if (!$user) {
    header("Location: index.php");
    exit;
}

$projects = Project::getByUser($user->id);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TaskGroup - <?= $i18n_messages['my_projects'] ?></title>
    <link rel="stylesheet" href="../../css/dashboard.css">
</head>
<body>
    <header class="app-header">
        <h1>TaskGroup</h1>
    </header>

    <main class="main-content">
        <section class="projects-container">
            <div class="section-heading">
                <h1><?= $i18n_messages['your_projects'] ?></h1>
                <p><?= $i18n_messages['manage_projects_with_team'] ?></p>
                <button id="open-new-project-modal" class="new-project-button">
                    + <?= $i18n_messages['new_project'] ?>
                </button>
            </div>

            <div class="projects-grid">
                <?php foreach($projects as $project): ?>
                <article class="project-card">
                    <div class="card-title-row">
                        <a href="task.php?project_id=<?= $project->id ?>" class="project-title-link">
                            <h2 class="project-title"><?= htmlspecialchars($project->name) ?></h2>
                        </a>
                        <span class="task-summary"><?= $project->completedTasks ?>/<?= $project->totalTasks ?> <?= $i18n_messages['tasks'] ?></span>
                    </div>
                    <p class="project-description"><?= htmlspecialchars($project->description) ?></p>

                    <div class="progress-section">
                        <div class="progress-info">
                            <span class="progress-label"><?= $i18n_messages['progress'] ?></span>
                            <span class="progress-percentage"><?= $project->progress ?>%</span>
                        </div>
                        <div class="progress-bar-bg">
                            <div class="progress-bar" style="width: <?= $project->progress ?>%;"></div>
                        </div>
                    </div>

                    <div class="card-footer">
                        <span class="member-count"><?= count($project->members) ?> <?= $i18n_messages['members'] ?></span>
                        <div class="member-avatars-group">
                            <?php foreach($project->members as $member): ?>
                                <div class="user-avatar-sm"><?= strtoupper(substr($member->alias,0,2)) ?></div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="card-creation-date">
                        <?= $i18n_messages['created'] ?> <?= $project->createdAgo ?>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </section>
    </main>
    <script src="../../js/dashboard.js"></script>
</body>
</html>