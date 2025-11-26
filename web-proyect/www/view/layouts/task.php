<?php

/**
 * task.php
 * 
 * Muestra un proyecto mas detalladamente, donde podemos observar las tareas, estadisticas y miembros del proyecto.
 * 
 * A mayores, ofrece una variedad de opciones, como añadir/editar/borrar tareas, al igual que 
 */

require_once(__DIR__ . "/../../core/ViewManager.php");
require_once(__DIR__ . "/../../core/I18n.php");

$view = ViewManager::getInstance();
$i18n = I18n::getInstance();
$i18n_messages = $i18n->getAllMessages();

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$currentLanguage = $_SESSION['__currentlang__'] ?? 'es';

// Obtenemos los datos necesarios a mostrar
$project = $view->getVariable('project', []);
$tasks = $view->getVariable('tasks', []);
$members = $view->getVariable('members', []);
$stats = $view->getVariable('stats', ['total_tasks' => 0, 'num_tasks_pending' => 0, 'num_tasks_completed' => 0, 'percent' => 0]);

// Datos del proyecto
$projName = $project['name'] ?? ($project->title ?? 'Proyecto');
$projDesc = $project['description'] ?? '';
$projId = $project['id'] ?? '';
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

    <!-- Cabecera -->
    <header class="project-detail-header">
        <div class="header-content">
            <div class="project-info">
                <a href="index.php?controller=project&action=leave" class="back-link"><span
                        class="material-symbols-outlined">arrow_back</span>
                    <?= htmlspecialchars($i18n_messages['your_projects'] ?? 'Volver a Proyectos') ?></a>
                <h1 class="project-name"><?= htmlspecialchars($projName) ?></h1>
                <p class="project-subtitle"><?= htmlspecialchars($projDesc) ?></p>
            </div>

            <!-- Botones de la cabecera-->

            <div class="project-actions">
                <div class="language-selector">
                    <button class="lang-btn-toggle" aria-label="<?= $i18n_messages['language'] ?>">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                            <path d="M2 12h20"></path>
                        </svg>
                        <span><?= $i18n_messages['spanish'] ?></span>
                    </button>
                    <div class="lang-dropdown">
                        <div class="lang-label"><?= $i18n_messages['language'] ?? 'LANGUAGE' ?></div>
                        <button type="button" class="lang-option" data-lang="es" <?= $currentLanguage === 'es' ? 'data-active="true"' : '' ?>>
                            <span class="lang-name"><?= $i18n_messages['spanish'] ?></span>
                            <span class="lang-native">Español</span>
                            <?= $currentLanguage === 'es' ? '<svg class="lang-checkmark" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>' : '' ?>
                        </button>
                        <button type="button" class="lang-option" data-lang="en" <?= $currentLanguage === 'en' ? 'data-active="true"' : '' ?>>
                            <span class="lang-name"><?= $i18n_messages['english'] ?></span>
                            <span class="lang-native">English</span>
                            <?= $currentLanguage === 'en' ? '<svg class="lang-checkmark" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>' : '' ?>
                        </button>
                        <button type="button" class="lang-option" data-lang="gl" <?= $currentLanguage === 'gl' ? 'data-active="true"' : '' ?>>
                            <span class="lang-name"><?= $i18n_messages['galician'] ?></span>
                            <span class="lang-native">Galego</span>
                            <?= $currentLanguage === 'gl' ? '<svg class="lang-checkmark" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>' : '' ?>
                        </button>
                    </div>
                </div>
                <button class="action-btn delete-btn js-open-delete-project-modal"
                    data-project-id="<?= htmlspecialchars($projId) ?>"><span
                        class="material-symbols-outlined">delete</span>
                    <?= htmlspecialchars($i18n_messages['delete_project'] ?? 'Eliminar Proyecto') ?></button>
                <button class="action-btn add-user-btn js-open-add-user-modal"
                    data-project-id="<?= htmlspecialchars($projId) ?>"><span
                        class="material-symbols-outlined">person_add</span>
                    <?= htmlspecialchars($i18n_messages['add_user'] ?? 'Añadir Usuario') ?></button>
                <button class="action-btn new-task-btn js-open-create-task-modal"
                    data-project-id="<?= htmlspecialchars($projId) ?>"><span
                        class="material-symbols-outlined">add</span>
                    <?= htmlspecialchars($i18n_messages['new_task'] ?? 'Nueva Tarea') ?></button>
            </div>
        </div>
    </header>

    <main class="main-layout">
        <div class="main-left-column">

            <!-- Sección de RESUMEN (tareas completadas, pendientes, progreso,...) -->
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

                        // Si tu base de datos usa BIT o TINYINT(1) para el estado, intval($task['state']) === 0 es más seguro.
                        if (intval($task['state'] ?? 0) === 0):
                            ?>
                            <div class="task-item" data-task-id="<?= htmlspecialchars($task['id']) ?>">
                                <div class="task-left">
                                    <input type="checkbox" class="task-checkbox"
                                        data-task-id="<?= htmlspecialchars($task['id']) ?>"
                                        aria-label="Marcar como resuelta: <?= htmlspecialchars($task['name']) ?>">
                                    <div class="task-details">
                                        <span class="task-title"><?= htmlspecialchars($task['name']) ?></span>
                                        <span class="task-meta">
                                            <span
                                                class="avatar-sm avatar-ju"><?= strtoupper(substr($task['assigned_alias'] ?? '??', 0, 2)) ?></span>
                                            <?= htmlspecialchars($task['assigned_alias'] ?? '') ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="task-actions">
                                    <span class="material-symbols-outlined edit-icon js-open-edit-task-modal">edit</span>
                                    <span class="material-symbols-outlined trash-icon js-open-delete-task-modal">delete</span>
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
                            ?>
                            <div class="task-item resolved-item" data-task-id="<?= htmlspecialchars($task['id']) ?>">
                                <div class="task-left">
                                    <input type="checkbox" class="task-checkbox"
                                        data-task-id="<?= htmlspecialchars($task['id']) ?>" checked
                                        aria-label="Marcar como pendiente: <?= htmlspecialchars($task['name']) ?>">
                                    <div class="task-details">
                                        <span class="task-title"><?= htmlspecialchars($task['name']) ?></span>
                                        <span class="task-meta">
                                            <span
                                                class="avatar-sm avatar-ju"><?= strtoupper(substr($task['assigned_alias'] ?? '??', 0, 2)) ?></span>
                                            <?= htmlspecialchars($task['assigned_alias'] ?? '') ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="task-actions">
                                    <span class="material-symbols-outlined edit-icon js-open-edit-task-modal">edit</span>
                                    <span class="material-symbols-outlined trash-icon js-open-delete-task-modal">delete</span>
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
                        <li class="member-item"><span
                                class="avatar-sm avatar-de"><?= htmlspecialchars(strtoupper(substr($m['alias'], 0, 2))) ?></span>
                            <div class="member-details"><span
                                    class="member-name"><?= htmlspecialchars($m['alias']) ?></span><?php if ((int) $m['id'] === ($_SESSION['currentuser'] ?? 0))
                                          echo '<span class="member-role">(Tú)</span>'; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <button class="add-user-small-btn js-open-add-user-modal"
                    data-project-id="<?= htmlspecialchars($projId) ?>"><span
                        class="material-symbols-outlined">person_add</span>
                    <?= htmlspecialchars($i18n_messages['add_user'] ?? 'Añadir Usuario') ?></button>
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

    <!-- EDITAR TAREA -->
    <div id="edit-task-modal" class="modal-overlay hidden">
        <div class="modal-content">
            <div class="modal-header">
                <h2><?= $i18n_messages['edit_task_title'] ?></h2><button id="edit-modal-close-btn" class="modal-close-btn"
                    aria-label="Cerrar">&times;</button>
            </div>
            <p class="modal-subtitle"><?= $i18n_messages['modify_task_fields'] ?></p>
            <form id="edit-task-form" action="index.php?controller=task&amp;action=edit" method="POST">

                <input type="hidden" id="edit-task-id" name="id_task" value="">

                <div class="form-group"><label for="edit-task-name"><?= $i18n_messages['task_name'] ?></label><input type="text"
                        id="edit-task-name" name="edit-task-name" required></div>
                <div class="form-group"><label for="edit-task-user"><?= $i18n_messages['task_user'] ?></label>
                    <select id="edit-task-user" name="edit-task-user">
                        <?php foreach ($members as $m): ?>
                            <option value="<?= htmlspecialchars($m['id']) ?>"> <?= htmlspecialchars($m['alias']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label for="edit-task-status"><?= $i18n_messages['task_status'] ?></label><select id="edit-task-status"
                        name="edit-task-status">
                        <option value="0"><?= $i18n_messages['pending_status'] ?></option>
                        <option value="1"><?= $i18n_messages['resolved_status'] ?></option>
                    </select></div>
                <div class="modal-actions"><button type="button" id="edit-modal-cancel-btn"
                        class="modal-btn btn-secondary"><?= $i18n_messages['cancel'] ?></button><button type="submit"
                        class="modal-btn btn-primary"><?= $i18n_messages['save_changes'] ?></button></div>
            </form>
        </div>
    </div>

    <!-- CREAR TAREA -->
    <div id="create-task-modal" class="modal-overlay hidden">
        <div class="modal-content">
            <div class="modal-header">
                <h2><?= $i18n_messages['create_new_task_title'] ?></h2><button id="modal-close-btn" class="modal-close-btn"
                    aria-label="Cerrar">&times;</button>
            </div>
            <p class="modal-subtitle"><?= $i18n_messages['add_new_task'] ?></p>
            <form id="create-task-form" method="POST" action="index.php?controller=task&amp;action=add">
                <input type="hidden" name="project_id" value="<?= htmlspecialchars($projId) ?>">
                <div class="form-group"><label for="task-name"><?= $i18n_messages['task_name'] ?></label><input type="text"
                        id="task-name" name="task-name" placeholder="<?= $i18n_messages['task_placeholder'] ?>" required></div>
                <div class="form-group"><label for="task-user"><?= $i18n_messages['task_user'] ?></label>
                    <select id="task-user" name="task-user">
                        <?php foreach ($members as $m): ?>
                            <option name="task-user" value="<?= htmlspecialchars($m['alias']) ?>">
                                <?= htmlspecialchars($m['alias']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="modal-actions"><button type="button" id="modal-cancel-btn"
                        class="modal-btn btn-secondary"><?= $i18n_messages['cancel'] ?></button><button type="submit"
                        class="modal-btn btn-primary"><?= $i18n_messages['new_task'] ?></button></div>
            </form>
        </div>
    </div>

    <!-- AÑADIR USUARIO AL PROYECTO -->
    <div id="add-user-modal" class="modal-overlay hidden">
        <div class="modal-content">
            <div class="modal-header">
                <h2><?= $i18n_messages['add_user_project'] ?></h2><button id="user-modal-close-btn" class="modal-close-btn"
                    aria-label="Cerrar">&times;</button>
            </div>
            <p class="modal-subtitle"><?= $i18n_messages['introduce_user_email'] ?></p>
            <form id="add-user-form" method="POST" action="index.php?controller=membership&action=add">
                <input type="hidden" name="project_id" value="<?= htmlspecialchars($projId) ?>">
                <div class="form-group"><label for="user-email"><?= $i18n_messages['user_email'] ?></label><input type="email"
                        id="user-email" name="email" placeholder="<?= $i18n_messages['user_email_placeholder'] ?>" required></div>

                <!-- Mostrar error de correo no existente-->
                <?php if (isset($errors["email"])): ?>
                    <p class="errorRegister"><?= $errors["current_password_incorrect"] ?></p>
                <?php endif; ?>

                <div class="modal-actions"><button type="button" id="user-modal-cancel-btn"
                        class="modal-btn btn-secondary"><?= $i18n_messages['cancel'] ?></button><button type="submit"
                        class="modal-btn btn-primary"><span class="material-symbols-outlined">person_add</span> <?= $i18n_messages['add_user_btn'] ?></button></div>
            </form>
        </div>
    </div>

    <!-- ELIMINAR PROYECTO-->
    <div id="delete-project-modal" class="modal-overlay hidden">
        <div class="modal-content">
            <div class="modal-header">
                <h2><?= $i18n_messages['delete_project'] ?></h2><button id="delete-modal-close-btn" class="modal-close-btn"
                    aria-label="Cerrar">&times;</button>
            </div>
            <p class="modal-subtitle"><?= $i18n_messages['delete_project_warning'] ?></p>
            <form method="POST" action="index.php?controller=project&action=remove">
                <input type="hidden" name="project_id" value="<?= htmlspecialchars($projId) ?>">
                <div class="modal-actions" style="margin-top: 24px;"><button type="button" id="delete-modal-cancel-btn"
                        class="modal-btn btn-secondary"><?= $i18n_messages['cancel'] ?></button><button type="submit" name="delete_project"
                        id="confirm-delete-btn" class="modal-btn delete-confirm-btn"><?= $i18n_messages['delete_project'] ?></button></div>
            </form>
        </div>
    </div>

    <!-- ELIMINAR TAREA-->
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
                    <button type="button" id="confirm-task-delete-btn" class="modal-btn delete-confirm-btn"><?= $i18n_messages['delete_task'] ?></button>
                </div>
            </form>
        </div>
    </div>
    <script src="js/task.js"></script>
    <script>
        function changeLanguage(lang) {
            window.location.href = 'index.php?controller=language&action=change&lang=' + lang;
        }

        document.addEventListener('DOMContentLoaded', () => {
            const langSelectors = document.querySelectorAll('.language-selector');
            
            langSelectors.forEach(langSelector => {
                const langBtnToggle = langSelector.querySelector('.lang-btn-toggle');
                const langOptions = langSelector.querySelectorAll('.lang-option');

                if (langBtnToggle) {
                    langBtnToggle.addEventListener('click', () => {
                        langSelector.classList.toggle('active');
                    });
                }

                langOptions.forEach(option => {
                    option.addEventListener('click', () => {
                        const lang = option.getAttribute('data-lang');
                        changeLanguage(lang);
                    });
                });
            });

            document.addEventListener('click', (e) => {
                langSelectors.forEach(langSelector => {
                    if (!langSelector.contains(e.target)) {
                        langSelector.classList.remove('active');
                    }
                });
            });
        });
    </script>
</body>

</html>