<?php

/**
 * task.php
 * * Muestra un proyecto mas detalladamente, donde podemos observar las tareas, estadisticas y miembros del proyecto.
 * * A mayores, ofrece una variedad de opciones, como añadir/editar/borrar tareas, al igual que 
 */

require_once(__DIR__ . "/../../core/ViewManager.php");
require_once(__DIR__ . "/../../core/I18n.php");

$view = ViewManager::getInstance();
$i18n = I18n::getInstance();
$i18n_messages = $i18n->getAllMessages();


if (!function_exists('i18n')) {
    function i18n($key)
    {
        global $i18n_messages;
        return $i18n_messages[$key] ?? $key;
    }
}

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$currentLanguage = $_SESSION['__currentlang__'] ?? 'es';

// Obtenemos los datos necesarios a mostrar
$project = $view->getVariable('project', []);
$tasks = $view->getVariable('tasks', []);
$members = $view->getVariable('members', []);
$stats = $view->getVariable('stats', ['total_tasks' => 0, 'num_tasks_pending' => 0, 'num_tasks_completed' => 0, 'percent' => 0]);
$errors = $view->getVariable("errors", []);
$openModal = $view->getVariable("open_modal", null);
$old = $view->getVariable("old", []);
$userRole = $view->getVariable('userRole', 3); // Por defecto Lector (3) si no se puede obtener
// Datos del proyecto
$projName = $project['name'] ?? ($project->title ?? 'Proyecto');
$projDesc = $project['description'] ?? '';
$projId = $project['id'] ?? '';
$projCreator = $project['creator'] ?? null;
$isProjectCreator = (int)$projCreator === (int)($_SESSION['currentuser'] ?? 0);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($projName) ?> - <?= $i18n_messages['project_detail'] ?? 'Detalle del Proyecto' ?>
    </title>
    <link rel="stylesheet" href="css/task.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
</head>

<body>

    <header class="project-detail-header">
        <div class="header-content">
            <div class="project-info">
                <a href="index.php?controller=project&action=leave" class="back-link"><span
                        class="material-symbols-outlined">arrow_back</span>
                    <?= htmlspecialchars($i18n_messages['back_projects'] ?? 'Volver a Proyectos') ?></a>
                <h1 class="project-name"><?= htmlspecialchars($projName) ?></h1>
                <p class="project-subtitle"><?= htmlspecialchars($projDesc) ?></p>
            </div>

            <div class="project-actions">
                <?php if ($userRole === 1) { // Solo Admin ?>
                <button class="action-btn delete-btn js-open-delete-project-modal"
                    data-project-id="<?= htmlspecialchars($projId) ?>">
                    <span class="material-symbols-outlined">delete</span>
                    <span
                        class="btn-text"><?= htmlspecialchars($i18n_messages['delete_project'] ?? 'Eliminar Proyecto') ?></span>
                </button>

                <button class="action-btn add-user-btn js-open-add-user-modal"
                    data-project-id="<?= htmlspecialchars($projId) ?>">
                    <span class="material-symbols-outlined">person_add</span>
                    <span
                        class="btn-text"><?= htmlspecialchars($i18n_messages['add_user'] ?? 'Añadir Usuario') ?></span>
                </button>
                <?php } // Fin Admin ?>

                <?php if ($userRole === 1 || $userRole === 2) { // Admin o Creator ?>
                <button class="action-btn new-task-btn js-open-create-task-modal"
                    data-project-id="<?= htmlspecialchars($projId) ?>">
                    <span class="material-symbols-outlined">add</span>
                    <span class="btn-text"><?= htmlspecialchars($i18n_messages['new_task'] ?? 'Nueva Tarea') ?></span>
                </button>
                <?php } // Fin Admin o Creator ?>
            </div>

        </div>
    </header>

    <main class="main-layout">
        <div class="main-left-column">

            <section class="card summary-card">
                <h2><?= htmlspecialchars($i18n_messages['project_summary'] ?? 'Resumen del Proyecto') ?></h2>
                <div class="summary-stats">
                    <div class="stat-item"><span
                            class="stat-label"><?= htmlspecialchars($i18n_messages['total_tasks'] ?? 'Tareas Totales') ?></span><span
                            class="stat-value"><?= (int) $stats['total_tasks'] ?></span></div>
                    <div class="stat-item"><span
                            class="stat-label"><?= htmlspecialchars($i18n_messages['pending'] ?? 'Pendientes') ?></span><span
                            class="stat-value pending-value"><?= (int) $stats['num_tasks_pending'] ?></span></div>
                    <div class="stat-item"><span
                            class="stat-label"><?= htmlspecialchars($i18n_messages['resolved'] ?? 'Resueltas') ?></span><span
                            class="stat-value resolved-value"><?= (int) $stats['num_tasks_completed'] ?></span></div>
                    <div class="stat-item"><span
                            class="stat-label"><?= htmlspecialchars($i18n_messages['progress'] ?? 'Progreso') ?></span><span
                            class="stat-value"><?= (int) $stats['percent'] ?>%</span></div>
                </div>
                <div class="progress-bar-bg-lg">
                    <div class="progress-bar-lg" style="width: <?= (int) $stats['percent'] ?>%;"></div>
                </div>
            </section>

            <div class="task-filters">
                <button id="btn-filter-pending" class="filter-btn active">
                    <?= htmlspecialchars($i18n_messages['pending'] ?? 'Pendientes') ?>
                    (<?= (int) $stats['num_tasks_pending'] ?>)
                </button>
                <button id="btn-filter-resolved" class="filter-btn">
                    <?= htmlspecialchars($i18n_messages['resolved'] ?? 'Resueltas') ?>
                    (<?= (int) $stats['num_tasks_completed'] ?>)
                </button>
            </div>

            <section class="task-lists-container">

                <div id="pending-tasks-list" class="task-list-group">
                    <?php
                    // Itera sobre todas las tareas y muestra SOLO las PENDIENTES (state 0 o no 'resolved')
                    foreach ($tasks as $task):
                        // Comprobamos si el estado NO es 'resolved' (asumiendo que si no es 'resolved', es pendiente o 0)
                        $isPending = (isset($task['state']) && ($task['state'] === 0 || $task['state'] === '0' || $task['state'] !== 'resolved'));

                        // Obtener prioridad seguro (acepta 'priority' o 'prioridad'), por defecto 2 (media)
                        $taskPriority = isset($task['priority']) ? (int) $task['priority'] : 2;

                        $priorityLabel = $taskPriority === 3 ? ($i18n_messages['priority_high'] ?? 'Alta') :
                            ($taskPriority === 2 ? ($i18n_messages['priority_medium'] ?? 'Media') :
                                ($i18n_messages['priority_low'] ?? 'Baja'));


                        // Comprobamos si el estado es 0 (Pendiente)
                        if (intval($task['state'] ?? 0) === 0):
                            ?>
                            <div class="task-item" data-task-id="<?= htmlspecialchars($task['id']) ?>"
                                data-priority="<?= htmlspecialchars($taskPriority) ?>">
                                <div class="task-left">
                                    <input type="checkbox" class="task-checkbox"
                                        data-task-id="<?= htmlspecialchars($task['id']) ?>"
                                        aria-label="Marcar como resuelta: <?= htmlspecialchars($task['name']) ?>">
                                    <div class="task-details">
                                        <span class="task-title"><?= htmlspecialchars($task['name']) ?></span>
                                        <span class="task-priority"><?= htmlspecialchars($priorityLabel) ?></span>
                                        <span class="task-meta">
                                            <span
                                                class="avatar-sm avatar-ju"><?= strtoupper(substr($task['assigned_alias'] ?? '??', 0, 2)) ?></span>
                                            <?= htmlspecialchars($task['assigned_alias'] ?? '') ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="task-actions">
                                    <span class="material-symbols-outlined comment-icon js-open-comments-modal"
                                        data-task-id="<?= htmlspecialchars($task['id']) ?>"
                                        data-task-name="<?= htmlspecialchars($task['name']) ?>">comment</span>

                                    <?php if ($userRole === 1 || $userRole === 2) { // Admin o Creator ?>
                                    <span class="material-symbols-outlined edit-icon js-open-edit-task-modal"
                                        data-task-id="<?= htmlspecialchars($task['id']) ?>"
                                        data-task-name="<?= htmlspecialchars($task['name']) ?>"
                                        data-task-user="<?= htmlspecialchars($task['id_user'] ?? $task['user_id'] ?? '') ?>"
                                        data-task-state="<?= htmlspecialchars($task['state']) ?>"
                                        data-task-priority="<?= htmlspecialchars($taskPriority) ?>">edit</span>

                                    <span class="material-symbols-outlined trash-icon js-open-delete-task-modal"
                                        data-task-id="<?= htmlspecialchars($task['id']) ?>">delete</span>
                                    <?php } // Fin Admin o Creator ?>
                                </div>
                            </div>
                            <?php
                        endif;
                    endforeach;
                    ?>
                </div>

                <div id="resolved-tasks-list" class="task-list-group hidden">
                    <?php
                    // Itera sobre todas las tareas y muestra SOLO las RESUELTAS (state 1 o 'resolved')
                    foreach ($tasks as $task):
                        if (intval($task['state'] ?? 0) === 1): // Si es 1 (Resuelta)
                            // **SOLUCIÓN APLICADA:** Se asegura el valor y la conversión a entero para evitar el valor por defecto.
                            $taskPriority = (int) ($task['priority'] ?? $task['prioridad'] ?? 2);

                            $priorityLabel = $taskPriority === 3 ? ($i18n_messages['priority_high'] ?? 'Alta') :
                                ($taskPriority === 2 ? ($i18n_messages['priority_medium'] ?? 'Media') :
                                    ($i18n_messages['priority_low'] ?? 'Baja'));
                            ?>
                            <div class="task-item resolved-item" data-task-id="<?= htmlspecialchars($task['id']) ?>"
                                data-priority="<?= htmlspecialchars($taskPriority) ?>">
                                <div class="task-left">
                                    <input type="checkbox" class="task-checkbox"
                                        data-task-id="<?= htmlspecialchars($task['id']) ?>" checked
                                        aria-label="Marcar como pendiente: <?= htmlspecialchars($task['name']) ?>">
                                    <div class="task-details">
                                        <span class="task-title"><?= htmlspecialchars($task['name']) ?></span>
                                        <span class="task-priority"><?= htmlspecialchars($priorityLabel) ?></span>
                                        <span class="task-meta">
                                            <span
                                                class="avatar-sm avatar-ju"><?= strtoupper(substr($task['assigned_alias'] ?? '??', 0, 2)) ?></span>
                                            <?= htmlspecialchars($task['assigned_alias'] ?? '') ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="task-actions">
                                    <span class="material-symbols-outlined comment-icon js-open-comments-modal"
                                        data-task-id="<?= htmlspecialchars($task['id']) ?>"
                                        data-task-name="<?= htmlspecialchars($task['name']) ?>">comment</span>

                                    <?php if ($userRole === 1 || $userRole === 2) { // Admin o Creator ?>
                                    <span class="material-symbols-outlined edit-icon js-open-edit-task-modal"
                                        data-task-id="<?= htmlspecialchars($task['id']) ?>"
                                        data-task-name="<?= htmlspecialchars($task['name']) ?>"
                                        data-task-user="<?= htmlspecialchars($task['id_user'] ?? $task['user_id'] ?? '') ?>"
                                        data-task-state="<?= htmlspecialchars($task['state']) ?>"
                                        data-task-priority="<?= htmlspecialchars($taskPriority) ?>">edit</span>
                                    <span class="material-symbols-outlined trash-icon js-open-delete-task-modal"
                                        data-task-id="<?= htmlspecialchars($task['id']) ?>">delete</span>
                                    <?php } // Fin Admin o Creator ?>
                                </div>
                            </div>
                            <?php
                        endif;
                    endforeach;
                    ?>
                </div>
            </section>
        </div>

        <div class="main-right-column">
            <section class="card members-card">
                <h2><?= htmlspecialchars($i18n_messages['team_members'] ?? 'Miembros del Equipo') ?></h2>
                <p class="member-count"><?= count($members) ?>
                    <?= htmlspecialchars($i18n_messages['members'] ?? 'miembros') ?>
                </p>
                <ul class="member-list">
                    <?php foreach ($members as $m): ?>
                        <li class="member-item" style="display: flex; justify-content: space-between; align-items: center; padding: 10px;">
                            <div style="display: flex; align-items: center; flex: 1;">
                                <span class="avatar-sm avatar-de"><?= htmlspecialchars(strtoupper(substr($m['alias'], 0, 2))) ?></span>
                                <div class="member-details">
                                    <span class="member-name"><?= htmlspecialchars($m['alias']) ?></span>
                                    <?php if ((int) $m['id'] === ($_SESSION['currentuser'] ?? 0)): ?>
                                        <span class="member-role">(<strong><?= i18n("you") ?></strong>)</span>
                                    <?php else: ?>
                                        <span class="member-role" style="font-size: 12px; color: #666;">
                                            (<?php 
                                                $roleLabels = [1 => $i18n_messages['role_admin'] ?? 'Admin', 
                                                               2 => $i18n_messages['role_creator'] ?? 'Creator', 
                                                               3 => $i18n_messages['role_viewer'] ?? 'Viewer'];
                                                echo $roleLabels[$m['role']] ?? 'Unknown';
                                            ?>)
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if ($isProjectCreator && (int) $m['id'] !== ($_SESSION['currentuser'] ?? 0)): // Solo Creador puede editar otros usuarios ?>
                            <button class="js-open-edit-role-modal" 
                                    data-user-alias="<?= htmlspecialchars($m['alias']) ?>"
                                    data-user-role="<?= htmlspecialchars($m['role']) ?>"
                                    style="background: none; border: none; cursor: pointer; padding: 5px;">
                                <span class="material-symbols-outlined" style="color: #00bfa5; font-size: 20px;">edit</span>
                            </button>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if ($isProjectCreator) { // Solo Creador del Proyecto ?>
                <button class="add-user-small-btn js-open-remove-user-modal"
                    data-project-id="<?= htmlspecialchars($projId) ?>" style="background-color: #ff6b6b; border-color: #ff6b6b; color: white; width: 100%;"><span
                        class="material-symbols-outlined">person_remove</span>
                    <?= htmlspecialchars($i18n_messages['remove_users'] ?? 'Eliminar Usuarios') ?></button>
                <?php } else { // No es creador, mostrar botón salir del proyecto ?>
                <button class="add-user-small-btn js-open-leave-project-modal"
                    data-project-id="<?= htmlspecialchars($projId) ?>" style="background-color: #ff6b6b; border-color: #ff6b6b; color: white; width: 100%;"><span
                        class="material-symbols-outlined">logout</span>
                    <?= htmlspecialchars($i18n_messages['leave_project'] ?? 'Salir del Proyecto') ?></button>
                <?php } ?>
            </section>

            <section class="card stats-card">
                <h2><?= htmlspecialchars($i18n_messages['statistics_per_member'] ?? 'Estadísticas por Miembro') ?></h2>
                <?php foreach ($members as $m): ?>
                    <?php $memberPercent = htmlspecialchars($m['percent']) ?>
                    <div class="member-stats-item"><span class="member-name"><?= htmlspecialchars($m['alias']) ?></span>
                        <div class="progress-bar-small-container">
                            <div class="progress-bar-small" style="width: <?= $memberPercent ?>%;"></div>
                        </div><span
                            class="stats-count"><?= htmlspecialchars($m['tasks_completed']) ?>/<?= htmlspecialchars($m['total_tasks']) ?></span>
                    </div>
                <?php endforeach; ?>
            </section>
        </div>


    </main>

    <div id="edit-task-modal" class="modal-overlay hidden">
        <div class="modal-content">
            <div class="modal-header">
                <h2><?= $i18n_messages['edit_task_title'] ?></h2><button id="edit-modal-close-btn"
                    class="modal-close-btn" aria-label="Cerrar">&times;</button>
            </div>
            <p class="modal-subtitle"><?= $i18n_messages['modify_task_fields'] ?></p>
            <div id="edit-task-alert" class="alert-message"></div>
            <form id="edit-task-form" action="index.php?controller=task&amp;action=edit" method="POST">

                <input type="hidden" id="edit-task-id" name="id_task"
                    value="<?= htmlspecialchars($old['id_task'] ?? '') ?>">

                <div class="form-group"><label for="edit-task-name"><?= $i18n_messages['task_name'] ?></label><input
                        type="text" id="edit-task-name" name="edit-task-name" required
                        value="<?= htmlspecialchars($old['edit-task-name'] ?? '') ?>"></div>

                <?php if (isset($errors["name"])): ?>
                    <p class="errorRegister"><?= $errors["name"] ?></p>
                <?php endif; ?>

                <div class="form-group"><label for="edit-task-user"><?= $i18n_messages['task_user'] ?></label>
                    <select id="edit-task-user" name="edit-task-user">
                        <?php foreach ($members as $m): ?>
                            <option value="<?= htmlspecialchars($m['id']) ?>" <?= (isset($old['edit-task-user']) && ((string) $old['edit-task-user'] === (string) $m['id'])) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($m['alias']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label
                        for="edit-task-status"><?= $i18n_messages['task_status'] ?></label><select id="edit-task-status"
                        name="edit-task-status">
                        <option value="0" <?= (isset($old['edit-task-status']) && ((string) $old['edit-task-status'] === '0')) ? 'selected' : '' ?>>
                            <?= $i18n_messages['pending_status'] ?></option>
                        <option value="1" <?= (isset($old['edit-task-status']) && ((string) $old['edit-task-status'] === '1')) ? 'selected' : '' ?>>
                            <?= $i18n_messages['resolved_status'] ?></option>
                    </select>
                </div>

                <div class="form-group"><label
                        for="edit-task-priority"><?= $i18n_messages['task_priority'] ?? 'Prioridad' ?></label>
                    <select id="edit-task-priority" name="edit-task-priority">
                        <option value="1" <?= (isset($old['edit-task-priority']) && ((string) $old['edit-task-priority'] === '1')) ? 'selected' : '' ?>>
                            <?= $i18n_messages['priority_low'] ?? 'Baja' ?></option>
                        <option value="2" <?= (isset($old['edit-task-priority']) && ((string) $old['edit-task-priority'] === '2')) ? 'selected' : '' ?>>
                            <?= $i18n_messages['priority_medium'] ?? 'Media' ?></option>
                        <option value="3" <?= (isset($old['edit-task-priority']) && ((string) $old['edit-task-priority'] === '3')) ? 'selected' : '' ?>>
                            <?= $i18n_messages['priority_high'] ?? 'Alta' ?></option>
                    </select>
                </div>

                <div class="modal-actions"><button type="button" id="edit-modal-cancel-btn"
                        class="modal-btn btn-secondary"><?= $i18n_messages['cancel'] ?></button><button type="submit"
                        class="modal-btn btn-primary"><?= $i18n_messages['save_changes'] ?></button></div>
            </form>
        </div>
    </div>

    <div id="create-task-modal" class="modal-overlay hidden">
        <div class="modal-content">
            <div class="modal-header">
                <h2><?= $i18n_messages['create_new_task_title'] ?></h2><button id="modal-close-btn"
                    class="modal-close-btn" aria-label="Cerrar">&times;</button>
            </div>
            <p class="modal-subtitle"><?= $i18n_messages['add_new_task'] ?></p>
            <div id="create-task-alert" class="alert-message"></div>
            <form id="create-task-form" method="POST" action="index.php?controller=task&amp;action=add">
                <input type="hidden" name="project_id" value="<?= htmlspecialchars($projId) ?>">
                <div class="form-group"><label for="task-name"><?= $i18n_messages['task_name'] ?></label><input
                        type="text" id="task-name" name="task-name"
                        placeholder="<?= $i18n_messages['task_placeholder'] ?>" required
                        value="<?= htmlspecialchars($old['task-name'] ?? '') ?>"></div>

                <?php if (isset($errors["name"])): ?>
                    <p class="errorRegister"><?= $errors["name"] ?></p>
                <?php endif; ?>

                <div class="form-group"><label for="task-user"><?= $i18n_messages['task_user'] ?></label>
                    <select id="task-user" name="task-user">
                        <?php foreach ($members as $m): ?>
                            <option name="task-user" value="<?= htmlspecialchars($m['alias']) ?>"
                                <?= (isset($old['task-user']) && $old['task-user'] === $m['alias']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($m['alias']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group"><label
                        for="task-priority"><?= $i18n_messages['task_priority'] ?? 'Prioridad' ?></label>
                    <select id="task-priority" name="task-priority">
                        <option value="1" <?= (isset($old['task-priority']) && ((string) $old['task-priority'] === '1')) ? 'selected' : '' ?>><?= $i18n_messages['priority_low'] ?? 'Baja' ?></option>
                        <option value="2" <?= (isset($old['task-priority']) && ((string) $old['task-priority'] === '2')) ? 'selected' : '' ?>><?= $i18n_messages['priority_medium'] ?? 'Media' ?></option>
                        <option value="3" <?= (isset($old['task-priority']) && ((string) $old['task-priority'] === '3')) ? 'selected' : '' ?>><?= $i18n_messages['priority_high'] ?? 'Alta' ?></option>
                    </select>
                </div>

                <div class="modal-actions"><button type="button" id="modal-cancel-btn"
                        class="modal-btn btn-secondary"><?= $i18n_messages['cancel'] ?></button><button type="submit"
                        class="modal-btn btn-primary"><?= $i18n_messages['new_task'] ?></button></div>
            </form>
        </div>
    </div>

    <div id="add-user-modal" class="modal-overlay hidden">
        <div class="modal-content">
            <div class="modal-header">
                <h2><?= $i18n_messages['add_user_project'] ?></h2><button id="user-modal-close-btn"
                    class="modal-close-btn" aria-label="Cerrar">&times;</button>
            </div>
            <p class="modal-subtitle"><?= $i18n_messages['introduce_user_email'] ?></p>
            <div id="add-user-alert" class="alert-message"></div>
            <form id="add-user-form" method="POST" action="index.php?controller=membership&action=add">
                <input type="hidden" name="project_id" value="<?= htmlspecialchars($projId) ?>">
                <div class="form-group"><label for="user-email"><?= $i18n_messages['user_email'] ?></label><input
                        type="email" id="user-email" name="email"
                        placeholder="<?= $i18n_messages['user_email_placeholder'] ?>" required
                        value="<?= htmlspecialchars($old['email'] ?? '') ?>"></div>

                <div class="form-group"><label for="user-role"><?= $i18n_messages['role'] ?></label>
                    <select id="user-role" name="role" required>
                        <option value="1"><?= $i18n_messages['role_admin'] ?> (<?= $i18n_messages['role_admin_description'] ?>)</option>
                        <option value="2"><?= $i18n_messages['role_creator'] ?> (<?= $i18n_messages['role_creator_description'] ?>)</option>
                        <option value="3"><?= $i18n_messages['role_viewer'] ?> (<?= $i18n_messages['role_viewer_description'] ?>)</option>
                    </select>
                </div>

                <?php if (isset($errors["user_already_project"])): ?>
                    <p class="errorRegister"><?= $errors["user_already_project"] ?></p>
                <?php elseif (isset($errors["user_not_found"])): ?>
                    <p class="errorRegister"><?= $errors["user_not_found"] ?></p>
                <?php endif; ?>

                <div class="modal-actions"><button type="button" id="user-modal-cancel-btn"
                        class="modal-btn btn-secondary"><?= $i18n_messages['cancel'] ?></button><button type="submit"
                        class="modal-btn btn-primary"><span class="material-symbols-outlined">person_add</span>
                        <?= $i18n_messages['add_user_btn'] ?></button></div>
            </form>
        </div>
    </div>

    <div id="remove-users-modal" class="modal-overlay hidden">
        <div class="modal-content">
            <div class="modal-header">
                <h2><?= $i18n_messages['remove_users_from_project'] ?></h2><button id="remove-users-modal-close-btn"
                    class="modal-close-btn" aria-label="Cerrar">&times;</button>
            </div>
            <p class="modal-subtitle"><?= $i18n_messages['select_users_to_remove'] ?></p>
            <div id="remove-users-alert" class="alert-message"></div>
            <form id="remove-users-form" method="POST" action="index.php?controller=membership&action=deleteUsersFromProject">
                <input type="hidden" name="project_id" value="<?= htmlspecialchars($projId) ?>">
                <div style="max-height: 300px; overflow-y: auto; border: 1px solid #ddd; border-radius: 4px; padding: 10px;">
                    <?php foreach ($members as $m): ?>
                        <?php if ((int) $m['id'] !== ($_SESSION['currentuser'] ?? 0)): // No mostrar el usuario actual ?>
                        <div style="display: flex; align-items: center; margin-bottom: 10px;">
                            <input type="checkbox" id="user-<?= htmlspecialchars($m['id']) ?>" 
                                   name="users_to_delete[]" 
                                   value="<?= htmlspecialchars($m['alias']) ?>"
                                   style="margin-right: 10px;">
                            <label for="user-<?= htmlspecialchars($m['id']) ?>" style="margin: 0; cursor: pointer;">
                                <?= htmlspecialchars($m['alias']) ?>
                            </label>
                        </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <div class="modal-actions" style="margin-top: 20px;"><button type="button" id="remove-users-modal-cancel-btn"
                        class="modal-btn btn-secondary"><?= $i18n_messages['cancel'] ?></button><button type="submit"
                        class="modal-btn delete-confirm-btn"><span class="material-symbols-outlined">person_remove</span>
                        <?= $i18n_messages['remove_users'] ?></button></div>
            </form>
        </div>
    </div>

    <!-- Modal para salir del proyecto -->
    <div id="leave-project-modal" class="modal-overlay hidden">
        <div class="modal-content">
            <div class="modal-header">
                <h2><?= $i18n_messages['leave_project_title'] ?? 'Salir del Proyecto' ?></h2>
                <button id="leave-project-modal-close-btn" class="modal-close-btn" aria-label="Cerrar">&times;</button>
            </div>
            <p class="modal-subtitle"><?= $i18n_messages['leave_project_warning'] ?? '¿Estás seguro de que quieres salir de este proyecto? Esta acción no se puede deshacer.' ?></p>
            <form method="POST" action="index.php?controller=membership&action=exitProject">
                <input type="hidden" name="project_id" value="<?= htmlspecialchars($projId) ?>">
                <input type="hidden" name="user_id" value="<?= htmlspecialchars($_SESSION['currentuser'] ?? '') ?>">
                <div class="modal-actions" style="margin-top: 24px;">
                    <button type="button" id="leave-project-modal-cancel-btn" class="modal-btn btn-secondary">
                        <?= $i18n_messages['cancel'] ?>
                    </button>
                    <button type="submit" name="leave_project" id="confirm-leave-btn" class="modal-btn delete-confirm-btn">
                        <span class="material-symbols-outlined">logout</span>
                        <?= $i18n_messages['leave_project'] ?? 'Salir del Proyecto' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="edit-role-modal" class="modal-overlay hidden">
        <div class="modal-content">
            <div class="modal-header">
                <h2><?= $i18n_messages['role'] ?? 'Editar Rol' ?></h2><button id="edit-role-modal-close-btn"
                    class="modal-close-btn" aria-label="Cerrar">&times;</button>
            </div>
            <p class="modal-subtitle" id="edit-role-subtitle"></p>
            <div id="edit-role-alert" class="alert-message"></div>
            <form id="edit-role-form" method="POST" action="index.php?controller=membership&action=editRoleUser">
                <input type="hidden" name="project_id" value="<?= htmlspecialchars($projId) ?>">
                <input type="hidden" name="username_user" id="edit-role-username" value="">
                
                <div class="form-group"><label for="edit-role-select"><?= $i18n_messages['role'] ?></label>
                    <select id="edit-role-select" name="rol_user" required>
                        <option value="admin"><?= $i18n_messages['role_admin'] ?> (<?= $i18n_messages['role_admin_description'] ?>)</option>
                        <option value="creator"><?= $i18n_messages['role_creator'] ?> (<?= $i18n_messages['role_creator_description'] ?>)</option>
                        <option value="lector"><?= $i18n_messages['role_viewer'] ?> (<?= $i18n_messages['role_viewer_description'] ?>)</option>
                    </select>
                </div>

                <div class="modal-actions"><button type="button" id="edit-role-modal-cancel-btn"
                        class="modal-btn btn-secondary"><?= $i18n_messages['cancel'] ?></button><button type="submit"
                        class="modal-btn btn-primary"><span class="material-symbols-outlined">save</span>
                        <?= $i18n_messages['save_changes'] ?></button></div>
            </form>
        </div>
    </div>

    <div id="delete-project-modal" class="modal-overlay hidden">
        <div class="modal-content">
            <div class="modal-header">
                <h2><?= $i18n_messages['delete_project'] ?></h2><button id="delete-modal-close-btn"
                    class="modal-close-btn" aria-label="Cerrar">&times;</button>
            </div>
            <p class="modal-subtitle"><?= $i18n_messages['delete_project_warning'] ?></p>
            <form method="POST" action="index.php?controller=project&action=remove">
                <input type="hidden" name="project_id" value="<?= htmlspecialchars($projId) ?>">
                <div class="modal-actions" style="margin-top: 24px;"><button type="button" id="delete-modal-cancel-btn"
                        class="modal-btn btn-secondary"><?= $i18n_messages['cancel'] ?></button><button type="submit"
                        name="delete_project" id="confirm-delete-btn"
                        class="modal-btn delete-confirm-btn"><?= $i18n_messages['delete_project'] ?></button></div>
            </form>
        </div>
    </div>

    <div id="delete-task-modal" class="modal-overlay hidden">
        <div class="modal-content">
            <div class="modal-header">
                <h2><?= $i18n_messages['delete_task'] ?></h2>
                <button id="delete-task-modal-close-btn" class="modal-close-btn" aria-label="Cerrar">&times;</button>
            </div>
            <p class="modal-subtitle"><?= $i18n_messages['delete_task_warning'] ?></p>

            <form id="delete-task-form">

                <input type="hidden" name="id_task" id="delete-task-id-input" value="">

                <input type="hidden" name="delete_task" value="1">

                <div class="modal-actions" style="margin-top: 24px;">
                    <button type="button" id="delete-task-modal-cancel-btn"
                        class="modal-btn btn-secondary"><?= $i18n_messages['cancel'] ?></button>
                    <button type="button" id="confirm-task-delete-btn"
                        class="modal-btn delete-confirm-btn"><?= $i18n_messages['delete_task'] ?></button>
                </div>
            </form>
        </div>
    </div>

    <div id="comments-modal" class="modal-overlay hidden">
        <div class="modal-content comments-content">
            <div class="modal-header">
                <h2 id="comments-task-name"></h2>
                <button id="close-comments-modal-btn" class="modal-close-btn" aria-label="Cerrar">&times;</button>
            </div>
            
            <div class="comments-list-container">
                <div id="comments-list" class="comments-list">
                    <p id="comments-loading" class="text-info"><?= i18n('loading_comments') ?? 'Cargando comentarios...' ?></p>
                </div>
            </div>

            <div class="new-comment-form-container">
                <form id="new-comment-form" class="new-comment-form">
                    <input type="hidden" name="task_id" id="comment-task-id">
                    <textarea name="content" id="comment-content" placeholder="<?= i18n('add_comment_placeholder') ?>" rows="4" required></textarea>
                    <p id="comment-error" class="errorRegister" style="display:none;width:100%;margin-top:6px;"></p>

                    <div class="new-comment-actions">
                        <button type="submit" class="modal-btn btn-primary full-submit">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;margin-right:8px;">
                                <line x1="22" y1="2" x2="11" y2="13"></line>
                                <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                            </svg>
                            <?= i18n('add_comment') ?>
                        </button>
                        <small class="hint"><?= $i18n_messages['ctrl_enter_to_send'] ?? 'Ctrl + Enter para enviar' ?></small>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal para editar comentario -->
    <div id="edit-comment-modal" class="modal-overlay hidden" style="z-index: 2000 !important;">
        <div class="modal-content">
            <div class="modal-header">
                <h2><?= i18n('edit_comment') ?></h2>
                <button id="close-edit-comment-modal-btn" class="modal-close-btn" aria-label="Cerrar">&times;</button>
            </div>
            <div class="modal-body">
                <textarea id="edit-comment-content" placeholder="<?= i18n('edit_comment_placeholder') ?>" rows="4"></textarea>
                <p id="edit-comment-error" class="errorRegister" style="display:none;width:100%;margin-top:6px;"></p>
            </div>
            <div class="modal-footer">
                <button id="cancel-edit-comment-btn" class="modal-btn btn-secondary"><?= i18n('cancel') ?></button>
                <button id="save-edit-comment-btn" class="modal-btn btn-primary"><?= i18n('save') ?></button>
            </div>
        </div>
    </div>

    <!-- Modal para confirmar borrado de comentario -->
    <div id="delete-comment-modal" class="modal-overlay hidden" style="z-index: 2000 !important;">
        <div class="modal-content">
            <div class="modal-header">
                <h2><?= i18n('confirm_delete') ?? 'Confirmar eliminación' ?></h2>
                <button id="close-delete-comment-modal-btn" class="modal-close-btn" aria-label="Cerrar">&times;</button>
            </div>
            <div class="modal-body">
                <p><?= i18n('delete_comment_confirm') ?? '¿Estás seguro de que quieres eliminar este comentario? Esta acción no se puede deshacer.' ?></p>
            </div>
            <div class="modal-footer">
                <button id="cancel-delete-comment-btn" class="modal-btn btn-secondary"><?= i18n('cancel') ?? 'Cancelar' ?></button>
                <button id="confirm-delete-comment-btn" class="modal-btn delete-confirm-btn"><?= i18n('delete') ?? 'Eliminar' ?></button>
            </div>
        </div>
    </div>

    <button class="theme-toggle-btn" aria-label="Cambiar tema" title="Cambiar tema">
        <svg width="20" height="20" class="theme-icon sun-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
            stroke-width="2">
            <circle cx="12" cy="12" r="5"></circle>
            <line x1="12" y1="1" x2="12" y2="3"></line>
            <line x1="12" y1="21" x2="12" y2="23"></line>
            <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
            <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
            <line x1="1" y1="12" x2="3" y2="12"></line>
            <line x1="21" y1="12" x2="23" y2="12"></line>
            <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
            <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
        </svg>

        <svg class="theme-icon moon-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
            stroke-width="2">
            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
        </svg>
    </button>

    <?php include(__DIR__ . "/i18n-alerts.php"); ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const commentsModal = document.getElementById('comments-modal');
            const commentsList = document.getElementById('comments-list');
            const commentsLoading = document.getElementById('comments-loading');
            const commentForm = document.getElementById('new-comment-form');
            const commentTaskIdInput = document.getElementById('comment-task-id');
            const commentContentInput = document.getElementById('comment-content');
            const commentError = document.getElementById('comment-error');
            const commentsTaskName = document.getElementById('comments-task-name');

            // ID del usuario actual de PHP (necesario para marcar comentarios propios)
            const currentUserId = <?= $_SESSION["currentuser"] ?? 'null' ?>; 
            
            // Mensajes i18n
            const i18n_no_comments = '<?= $i18n_messages['no_comments_yet'] ?? 'Aún no hay comentarios. Sé el primero.' ?>';
            const i18n_connection_error = '<?= $i18n_messages['connection_error'] ?? 'Error de conexión.' ?>';
            const i18n_loading_comments = '<?= $i18n_messages['loading_comments'] ?? 'Cargando comentarios...' ?>';


            // Función para formatear la fecha/hora
            const formatDate = (dateString) => {
                try {
                    const options = { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' };
                    return new Date(dateString).toLocaleDateString(navigator.language, options);
                } catch(e) {
                    return dateString; // Fallback
                }
            };

            // Función para renderizar un solo comentario o un array (y limpiar si es el primero)
            const renderComments = (comments, append = false) => {
                if (!append) {
                    commentsList.innerHTML = '';
                }

                if (comments.length === 0 && !append) {
                    commentsList.innerHTML = `<p class="no-comments">${i18n_no_comments}</p>`;
                    return;
                }

                // Si se va a añadir, y el mensaje de "no hay comentarios" está, lo quitamos
                if (append && commentsList.querySelector('.no-comments')) {
                    commentsList.innerHTML = '';
                }

                comments.forEach(comment => {
                    const commentElement = document.createElement('div');
                    commentElement.classList.add('comment-item');
                    commentElement.setAttribute('data-comment-id', comment.id);

                    const isCurrentUser = Number(currentUserId) === Number(comment.id_user);
                    if (isCurrentUser) {
                        commentElement.classList.add('is-mine');
                    }

                    // Avatar (inicial del usuario)
                    const avatar = document.createElement('div');
                    avatar.classList.add('comment-avatar');
                    avatar.textContent = (comment.user_alias || '?').charAt(0).toUpperCase();

                    // Contenido principal (autor, fecha, texto)
                    const body = document.createElement('div');
                    body.classList.add('comment-body');
                    const header = document.createElement('div');
                    header.classList.add('comment-header');

                    const author = document.createElement('div');
                    author.classList.add('comment-author');
                    author.textContent = comment.user_alias || 'Usuario';

                    // Badge "(Tú)" si es tu comentario
                    if (isCurrentUser) {
                        const youBadge = document.createElement('span');
                        youBadge.classList.add('you-badge');
                        youBadge.textContent = ' (Tú)';
                        youBadge.style.fontWeight = 600;
                        youBadge.style.color = 'var(--color-primary-turquoise)';
                        youBadge.style.fontSize = '12px';
                        author.appendChild(youBadge);
                    }

                    const date = document.createElement('div');
                    date.classList.add('comment-date');
                    date.textContent = formatDate(comment.created_at);

                    header.appendChild(author);
                    header.appendChild(date);

                    const contentP = document.createElement('p');
                    contentP.classList.add('comment-content');
                    contentP.textContent = comment.content || '';

                    body.appendChild(header);
                    body.appendChild(contentP);

                    // Acciones (editar / borrar) solo para tu comentario
                    if (isCurrentUser) {
                        const actions = document.createElement('div');
                        actions.classList.add('comment-actions');

                        const editBtn = document.createElement('button');
                        editBtn.type = 'button';
                        editBtn.classList.add('comment-edit');
                        editBtn.title = 'Editar';
                        editBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>';

                        const delBtn = document.createElement('button');
                        delBtn.type = 'button';
                        delBtn.classList.add('comment-delete');
                        delBtn.title = 'Borrar';
                        delBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6m5 0V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"></path></svg>';

                        // Event listeners para editar (inline)
                        editBtn.addEventListener('click', (e) => {
                            e.preventDefault();

                            // Evitar abrir múltiples editores inline
                            if (commentElement.querySelector('.inline-edit-textarea')) return;

                            const contentP = commentElement.querySelector('.comment-content');
                            const originalText = contentP.textContent || '';

                            // Crear textarea inline
                            const textarea = document.createElement('textarea');
                            textarea.classList.add('inline-edit-textarea');
                            textarea.rows = 3;
                            textarea.value = originalText;

                            // Crear contenedor de acciones Guardar/Cancelar
                            const inlineActions = document.createElement('div');
                            inlineActions.classList.add('inline-edit-actions');

                            const saveBtnInline = document.createElement('button');
                            saveBtnInline.type = 'button';
                            saveBtnInline.classList.add('inline-save-btn', 'modal-btn', 'btn-primary');
                            saveBtnInline.textContent = '<?= i18n("save") ?? 'Guardar' ?>';

                            const cancelBtnInline = document.createElement('button');
                            cancelBtnInline.type = 'button';
                            cancelBtnInline.classList.add('inline-cancel-btn', 'modal-btn', 'btn-secondary');
                            cancelBtnInline.textContent = '<?= i18n("cancel") ?? 'Cancelar' ?>';

                            const inlineError = document.createElement('p');
                            inlineError.classList.add('errorRegister');
                            inlineError.style.display = 'none';
                            inlineError.style.marginTop = '6px';

                            inlineActions.appendChild(saveBtnInline);
                            inlineActions.appendChild(cancelBtnInline);

                            // Ocultar el párrafo y añadir editor
                            contentP.style.display = 'none';
                            body.appendChild(textarea);
                            body.appendChild(inlineActions);
                            body.appendChild(inlineError);
                            textarea.focus();

                            // Cancelar edición
                            cancelBtnInline.addEventListener('click', () => {
                                textarea.remove();
                                inlineActions.remove();
                                inlineError.remove();
                                contentP.style.display = 'block';
                            });

                            // Guardar edición (AJAX)
                            saveBtnInline.addEventListener('click', async () => {
                                const newContent = textarea.value.trim();
                                inlineError.style.display = 'none';

                                if (newContent === '') {
                                    inlineError.textContent = '<?= i18n("comment_cannot_be_empty") ?? 'El comentario no puede estar vacío.' ?>';
                                    inlineError.style.display = 'block';
                                    return;
                                }
                                if (newContent.length > 500) {
                                    inlineError.textContent = '<?= i18n("comment_too_long") ?? 'El comentario es demasiado largo (máx. 500).' ?>';
                                    inlineError.style.display = 'block';
                                    return;
                                }

                                try {
                                    saveBtnInline.disabled = true;
                                    const formData = new FormData();
                                    formData.append('comment_id', comment.id);
                                    formData.append('content', newContent);

                                    const response = await fetch('index.php?controller=comments&action=edit_comment', {
                                        method: 'POST',
                                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                                        body: formData
                                    });

                                    const text = await response.text();
                                    let data;
                                    try { data = JSON.parse(text); } catch (e) { throw new Error('Invalid JSON response'); }

                                    if (response.ok && data.success) {
                                        // Actualizar DOM
                                        contentP.textContent = newContent;
                                        // Limpiar editor
                                        textarea.remove();
                                        inlineActions.remove();
                                        inlineError.remove();
                                        contentP.style.display = 'block';
                                    } else {
                                        inlineError.textContent = data.message || '<?= i18n("error_editing_comment") ?? 'Error al editar el comentario.' ?>';
                                        inlineError.style.display = 'block';
                                    }
                                } catch (err) {
                                    console.error('Error editing comment inline:', err);
                                    inlineError.textContent = '<?= i18n("error_editing_comment") ?? 'Error al editar el comentario.' ?>';
                                    inlineError.style.display = 'block';
                                } finally {
                                    saveBtnInline.disabled = false;
                                }
                            });
                        });

                        // Event listeners para borrar
                        delBtn.addEventListener('click', async (e) => {
                            e.preventDefault();
                            const deleteCommentModal = document.getElementById('delete-comment-modal');
                            deleteCommentModal.classList.remove('hidden');
                            
                            // Variable para almacenar el ID del comentario a borrar
                            window.currentDeleteCommentId = comment.id;
                        });

                        actions.appendChild(editBtn);
                        actions.appendChild(delBtn);
                        header.appendChild(actions);
                    }

                    commentElement.appendChild(avatar);
                    commentElement.appendChild(body);

                    commentsList.appendChild(commentElement);
                });

                // Desplazar al último comentario solo si se están añadiendo
                if (comments.length > 0) {
                    commentsList.scrollTop = commentsList.scrollHeight;
                }
            };


            // 1. Abrir Modal y Cargar Comentarios
            document.querySelectorAll('.js-open-comments-modal').forEach(button => {
                button.addEventListener('click', function() {
                    const taskId = this.getAttribute('data-task-id');
                    const taskName = this.getAttribute('data-task-name');

                    // Configurar el modal
                    commentsTaskName.textContent = `<?= $i18n_messages['comments_for'] ?? 'Comentarios para' ?>: ${taskName}`;
                    commentTaskIdInput.value = taskId;
                    commentsModal.classList.remove('hidden'); // Mostrar modal
                    commentsList.innerHTML = '';
                    commentsLoading.textContent = i18n_loading_comments;
                    commentsLoading.style.display = 'block';
                    commentError.style.display = 'none';

                    // Petición AJAX para obtener comentarios (añadir cabecera X-Requested-With)
                    const getCommentsUrl = `index.php?controller=comments&action=get_comments&task_id=${taskId}`;
                    console.debug('Fetching comments URL:', getCommentsUrl);
                    fetch(getCommentsUrl, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                        .then(response => {
                            console.debug('get_comments response status:', response.status, response.statusText);
                            return response.text().then(text => {
                                try {
                                    const data = JSON.parse(text);
                                    return { response, data };
                                } catch (e) {
                                    console.error('get_comments: invalid JSON response', text);
                                    throw new Error('Invalid JSON from server');
                                }
                            });
                        })
                        .then(({ response, data }) => {
                            commentsLoading.style.display = 'none';
                            if (!response.ok) {
                                console.error('get_comments server error', response.status, data);
                                commentsList.innerHTML = `<p class="errorRegister">${data.message || 'Error'} </p>`;
                                return;
                            }
                            if (data.success) {
                                renderComments(data.data.comments, false);
                            } else {
                                commentsList.innerHTML = `<p class="errorRegister">${data.message}</p>`;
                            }
                        })
                        .catch(err => {
                            console.error('get_comments fetch error', err);
                            commentsLoading.style.display = 'none';
                            commentsList.innerHTML = `<p class="errorRegister">${i18n_connection_error} al obtener comentarios.</p>`;
                        });
                });
            });

            // 2. Cerrar Modal
            document.getElementById('close-comments-modal-btn').addEventListener('click', () => {
                commentsModal.classList.add('hidden');
            });

            // 3. Enviar Nuevo Comentario
            commentForm.addEventListener('submit', function(e) {
                e.preventDefault();

                const content = commentContentInput.value.trim();
                if (content === '') return;

                commentError.style.display = 'none';
                
                // Deshabilitar botón para evitar doble click
                const submitBtn = this.querySelector('button[type="submit"]');
                submitBtn.disabled = true;

                const formData = new FormData();
                formData.append('task_id', commentTaskIdInput.value);
                formData.append('content', content);

                const addCommentUrl = 'index.php?controller=comments&action=add_comment';
                console.debug('Posting comment to:', addCommentUrl, 'task_id=', commentTaskIdInput.value);
                fetch(addCommentUrl, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                })
                .then(response => {
                    console.debug('add_comment response status:', response.status, response.statusText);
                    return response.text().then(text => {
                        try {
                            const data = JSON.parse(text);
                            return { response, data };
                        } catch (e) {
                            console.error('add_comment: invalid JSON response', text);
                            throw new Error('Invalid JSON from server');
                        }
                    });
                })
                .then(({ response, data }) => {
                    submitBtn.disabled = false; // Habilitar botón
                    if (!response.ok) {
                        console.error('add_comment server error', response.status, data);
                        commentError.textContent = data.message || `${i18n_connection_error} al enviar el comentario.`;
                        commentError.style.display = 'block';
                        return;
                    }
                    if (data.success) {
                        commentContentInput.value = ''; // Limpiar el textarea
                        // Añadir el nuevo comentario a la lista
                        renderComments([data.data.comment], true);
                    } else {
                        commentError.textContent = data.message;
                        commentError.style.display = 'block';
                    }
                })
                .catch(err => {
                    console.error('add_comment fetch error', err);
                    submitBtn.disabled = false; // Habilitar botón
                    commentError.textContent = `${i18n_connection_error} al enviar el comentario.`;
                    commentError.style.display = 'block';
                });
            });

            // Atajo: Ctrl+Enter para enviar comentario
            commentContentInput.addEventListener('keydown', function(e) {
                if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                    e.preventDefault();
                    if (commentContentInput.value.trim() !== '') {
                        commentForm.requestSubmit();
                    }
                }
            });

            // ===== MODAL DE EDITAR COMENTARIO =====
            const editCommentModal = document.getElementById('edit-comment-modal');
            const editCommentContent = document.getElementById('edit-comment-content');
            const editCommentError = document.getElementById('edit-comment-error');
            const closeEditCommentBtn = document.getElementById('close-edit-comment-modal-btn');
            const cancelEditCommentBtn = document.getElementById('cancel-edit-comment-btn');
            const saveEditCommentBtn = document.getElementById('save-edit-comment-btn');

            closeEditCommentBtn.addEventListener('click', () => {
                editCommentModal.classList.add('hidden');
            });

            cancelEditCommentBtn.addEventListener('click', () => {
                editCommentModal.classList.add('hidden');
            });

            editCommentModal.addEventListener('click', (e) => {
                if (e.target === editCommentModal) {
                    editCommentModal.classList.add('hidden');
                }
            });

            saveEditCommentBtn.addEventListener('click', async () => {
                const editCommentContent = document.getElementById('edit-comment-content');
                const editCommentError = document.getElementById('edit-comment-error');
                
                const newContent = editCommentContent.value.trim();
                console.log('Save button clicked. currentEditCommentId:', window.currentEditCommentId, 'newContent:', newContent);
                
                if (newContent === '') {
                    editCommentError.textContent = '<?= i18n('comment_cannot_be_empty') ?? 'El comentario no puede estar vacío.' ?>';
                    editCommentError.style.display = 'block';
                    return;
                }

                if (newContent.length > 500) {
                    editCommentError.textContent = '<?= i18n('comment_too_long') ?? 'El comentario es demasiado largo (máx. 500).' ?>';
                    editCommentError.style.display = 'block';
                    return;
                }

                try {
                    saveEditCommentBtn.disabled = true;
                    const formData = new FormData();
                    formData.append('comment_id', window.currentEditCommentId);
                    formData.append('content', newContent);

                    console.log('Sending edit request with formData:', {
                        comment_id: window.currentEditCommentId,
                        content: newContent
                    });

                    const response = await fetch('index.php?controller=comments&action=edit_comment', {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: formData
                    });

                    console.log('Edit response status:', response.status, response.statusText);
                    const text = await response.text();
                    console.log('Edit raw response:', text);
                    
                    let data;
                    try {
                        data = JSON.parse(text);
                    } catch (e) {
                        console.error('Failed to parse JSON:', e);
                        throw new Error('Invalid JSON response: ' + text.substring(0, 100));
                    }
                    
                    console.log('Edit response:', data);
                    
                    if (data.success) {
                        // Actualizar el comentario en el DOM
                        const commentElement = document.querySelector(`[data-comment-id="${window.currentEditCommentId}"]`);
                        if (commentElement) {
                            const contentP = commentElement.querySelector('.comment-content');
                            if (contentP) {
                                contentP.textContent = newContent;
                            }
                        }
                        editCommentModal.classList.add('hidden');
                        commentError.textContent = '';
                        commentError.style.display = 'none';
                    } else {
                        editCommentError.textContent = data.message || '<?= i18n('error_editing_comment') ?? 'Error al editar el comentario.' ?>';
                        editCommentError.style.display = 'block';
                    }
                } catch (err) {
                    console.error('Error editing comment:', err);
                    editCommentError.textContent = '<?= i18n('error_editing_comment') ?? 'Error al editar el comentario.' ?>';
                    editCommentError.style.display = 'block';
                } finally {
                    saveEditCommentBtn.disabled = false;
                }
            });

            // ===== MODAL DE BORRAR COMENTARIO =====
            const deleteCommentModal = document.getElementById('delete-comment-modal');
            const closeDeleteCommentBtn = document.getElementById('close-delete-comment-modal-btn');
            const cancelDeleteCommentBtn = document.getElementById('cancel-delete-comment-btn');
            const confirmDeleteCommentBtn = document.getElementById('confirm-delete-comment-btn');

            closeDeleteCommentBtn.addEventListener('click', () => {
                deleteCommentModal.classList.add('hidden');
            });

            cancelDeleteCommentBtn.addEventListener('click', () => {
                deleteCommentModal.classList.add('hidden');
            });

            deleteCommentModal.addEventListener('click', (e) => {
                if (e.target === deleteCommentModal) {
                    deleteCommentModal.classList.add('hidden');
                }
            });

            confirmDeleteCommentBtn.addEventListener('click', async () => {
                try {
                    confirmDeleteCommentBtn.disabled = true;
                    const formData = new FormData();
                    formData.append('comment_id', window.currentDeleteCommentId);

                    const response = await fetch('index.php?controller=comments&action=delete_comment', {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: formData
                    });

                    const data = await response.json();
                    if (data.success) {
                        // Eliminar el comentario del DOM
                        const commentElement = document.querySelector(`[data-comment-id="${window.currentDeleteCommentId}"]`);
                        if (commentElement) {
                            commentElement.remove();
                        }

                        // Si no hay más comentarios, mostrar mensaje
                        if (commentsList.children.length === 0) {
                            commentsList.innerHTML = `<p class="no-comments">${i18n_no_comments}</p>`;
                        }

                        deleteCommentModal.classList.add('hidden');
                        commentError.textContent = '';
                        commentError.style.display = 'none';
                    } else {
                        commentError.textContent = data.message || '<?= i18n('error_deleting_comment') ?? 'Error al eliminar el comentario.' ?>';
                        commentError.style.display = 'block';
                        deleteCommentModal.classList.add('hidden');
                    }
                } catch (err) {
                    console.error('Error deleting comment:', err);
                    commentError.textContent = '<?= i18n('error_deleting_comment') ?? 'Error al eliminar el comentario.' ?>';
                    commentError.style.display = 'block';
                    deleteCommentModal.classList.add('hidden');
                } finally {
                    confirmDeleteCommentBtn.disabled = false;
                }
            });

        });
    </script>
    <script src="js/mvc/modal-handler.js"></script>
    <script src="js/mvc/task.js"></script>
    <script src="js/theme-toggle.js"></script>

</body>

</html>