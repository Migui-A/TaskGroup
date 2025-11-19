<?php
/**
 * task.php
 * 
 * Página de detalle de un proyecto
 */

session_start();
require_once __DIR__ . '/../messages/messages_es.php';
require_once __DIR__ . '/../../model/entity/User.php';
require_once __DIR__ . '/../model/entity/Project.php';
require_once __DIR__ . '/../model/entity/Task.php';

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

$projectId = $_GET['project_id'] ?? null;
if (!$projectId) die("Proyecto no especificado");

$project = Project::getById($projectId);
if (!$project) die("Proyecto no encontrado");

$memberIds = array_map(fn($m) => $m->id, $project->members);
if (!in_array($user->id, $memberIds)) die("No tienes acceso a este proyecto");

$tasks = Task::getByProject($projectId);
$members = $project->members;
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($project->name) ?> - <?= $i18n_messages['project_detail'] ?></title>
    <link rel="stylesheet" href="../../css/task.css">
</head>
<body>
    <header class="project-detail-header">
        <a href="dashboard.php" class="back-link">&larr; <?= $i18n_messages['your_projects'] ?></a>
        <h1><?= htmlspecialchars($project->name) ?></h1>
        <p><?= htmlspecialchars($project->description) ?></p>
        <div class="project-actions">
            <button class="action-btn delete-btn" data-project-id="<?= $project->id ?>"><?= $i18n_messages['delete_project'] ?></button>
            <button class="action-btn add-user-btn" data-project-id="<?= $project->id ?>"><?= $i18n_messages['add_user'] ?></button>
            <button class="action-btn new-task-btn" data-project-id="<?= $project->id ?>"><?= $i18n_messages['new_task'] ?></button>
        </div>
    </header>

    <main class="main-layout">
        <div class="main-left-column">
            <section class="card summary-card">
                <h2><?= $i18n_messages['project_summary'] ?></h2>
                <div class="summary-stats">
                    <div class="stat-item"><span><?= $i18n_messages['total_tasks'] ?></span><span><?= count($tasks) ?></span></div>
                    <div class="stat-item"><span><?= $i18n_messages['pending'] ?></span><span><?= Task::countPending($tasks) ?></span></div>
                    <div class="stat-item"><span><?= $i18n_messages['resolved'] ?></span><span><?= Task::countResolved($tasks) ?></span></div>
                    <div class="stat-item"><span><?= $i18n_messages['progress'] ?></span><span><?= $project->progress ?>%</span></div>
                </div>
            </section>

            <section class="task-list">
                <?php foreach($tasks as $task): ?>
                <div class="task-item <?= $task->status == 'resolved' ? 'resolved-item' : '' ?>" data-task-id="<?= $task->id ?>">
                    <input type="checkbox" class="task-checkbox" <?= $task->status == 'resolved' ? 'checked' : '' ?>>
                    <div class="task-details">
                        <span class="task-title"><?= htmlspecialchars($task->name) ?></span>
                        <span class="task-meta"><?= htmlspecialchars($task->assignedUser->alias) ?> - <?= $i18n_messages['created_by'] ?> <?= htmlspecialchars($task->creator->alias) ?> - <?= $task->createdAgo ?></span>
                    </div>
                    <div class="task-actions">
                        <button class="edit-task-btn"><?= $i18n_messages['edit'] ?></button>
                        <button class="delete-task-btn"><?= $i18n_messages['delete'] ?></button>
                    </div>
                </div>
                <?php endforeach; ?>
            </section>
        </div>

        <div class="main-right-column">
            <section class="card members-card">
                <h2><?= $i18n_messages['team_members'] ?></h2>
                <p><?= count($members) ?> <?= $i18n_messages['members'] ?></p>
                <ul>
                    <?php foreach($members as $member): ?>
                        <li><?= htmlspecialchars($member->alias) ?></li>
                    <?php endforeach; ?>
                </ul>
            </section>
        </div>
    </main>
    <script src="../../js/task.js"></script>
</body>
</html>
