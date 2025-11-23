<?php

/**
 * dashboard.php
 * 
 * Panel de control a mostrar una vez se ha iniciado sesión. Se mostrará información sobre el usuario registrado, puediendo
 * editar dicha informacion. Además, se hará un recuento de los proyectos que colabora, al mismo tiempo que podrá iniciar
 * nuevos proyectos. Dispondrá también del cierre o logaot.
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */

require_once(__DIR__ . "/../../core/ViewManager.php");
require_once __DIR__ . '/../messages/messages_es.php';

$view = ViewManager::getInstance();

// Obtenemos: lista de proyectos del usuario y sus datos
$user = $view->getVariable("user", []);
$projects = $view->getVariable("projects", []);

$userName = $user['name'] ?? '';
$userEmail = $user['email'] ?? '';

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TaskGroup - <?= $i18n_messages['my_projects'] ?></title>

    <!-- css -->
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body>
    <svg style="display: none;">
        <symbol id="icon-calendar" viewBox="0 0 24 24" fill="none">
            <path d="M8 2V5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M16 2V5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M3.5 9.08984H20.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M21 8.5V17C21 20 19.5 22 16 22H8C4.5 22 3 20 3 17V8.5C3 5.5 4.5 3.5 8 3.5H16C19.5 3.5 21 5.5 21 8.5Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M11.9961 13.7002H12.0051" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M8.29587 13.7002H8.30485" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M8.29587 16.7002H8.30485" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
        </symbol>
        <symbol id="icon-members" viewBox="0 0 24 24" fill="none">
            <path d="M22 21V19C22 17.1362 20.7252 15.5701 19 15.126 M15.5 3.29076C16.9659 3.88415 18 5.32131 18 7 C18 8.67869 16.9659 10.1159 15.5 10.7092 M17 21C17 19.1362 17 18.2044 16.6955 17.4693 C16.2895 16.4892 15.5108 15.7105 14.5307 15.3045 C13.7956 15 12.8638 15 11 15H8 C6.13623 15 5.20435 15 4.46927 15.3045 C3.48915 15.7105 2.71046 16.4892 2.30448 17.4693 C2 18.2044 2 19.1362 2 21 M13.5 7C13.5 9.20914 11.7091 11 9.5 11 C7.29086 11 5.5 9.20914 5.5 7 C5.5 4.79086 7.29086 3 9.5 3 C11.7091 3 13.5 4.79086 13.5 7Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
        </symbol>
    </svg>

    <!-- Cabezera de app (parte superior) -->
    <header class="app-header">
        
        <!-- Icono TaskGroup-->
        <div class="header-group left-group">
            <div class="app-logo-and-text-group">
                <span class="logo-icon-dashboard" aria-hidden="true"></span>
                <div class="app-title-stacked-group">
                    <span class="app-name-main">TaskGroup</span>
                    <span class="app-subtitle"><?= htmlspecialchars($i18n_messages['my_projects'] ?? 'Mis Proyectos') ?></span>
                </div>
            </div>
        </div>

        <!-- Información usuario -->
        <div class="header-group right-group">
            <div class="user-profile js-open-profile-modal">
                <div class="user-avatar-lg avatar-de"><?= $userName ? strtoupper(substr($userName,0,2)) : '??' ?></div>
                <div class="user-details">
                    <span class="user-name"><?= htmlspecialchars($userName) ?></span>
                    <span class="user-email"><?= htmlspecialchars($userEmail) ?></span>
                </div>
            </div>

            <!-- Botón de deslogueo -->
            <button class="logout-btn" aria-label="Cerrar sesión" onclick="window.location.href='index.php?controller=user&action=logout'">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M17 16L21 12M21 12L17 8M21 12H9M13 16V17C13 19.2091 11.2091 21 9 21H5C2.79086 21 1 19.2091 1 17V7C1 4.79086 2.79086 3 5 3H9C11.2091 3 13 4.79086 13 7V8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </button>
        </div>
    </header>

    <main class="main-content">
        
        <section class="projects-container">
            <div class="section-heading">
                <div class="text-group">
                    <h1><?= htmlspecialchars($i18n_messages['your_projects'] ?? 'Tus Proyectos') ?></h1>
                    <p><?= htmlspecialchars($i18n_messages['manage_projects_with_team'] ?? 'Gestiona y colabora en proyectos con tu equipo') ?></p>
                </div>
                
                <!-- Boton para añadir nuevos proyectos -->
                <button id="open-new-project-modal" class="new-project-button open-new-project">
                    <span aria-hidden="true">+</span> <?= htmlspecialchars($i18n_messages['new_project'] ?? 'Nuevo Proyecto') ?>
                </button>
            </div>

            <!-- Obtener proyectos recibidos y mostralos -->
            <div class="projects-grid">
                <?php if (empty($projects)): ?>     <!-- Si no hay proyectos -->
                    <div class="no-projects">
                        <h2>No tienes proyectos aún</h2>
                        <p>Crea tu primer proyecto para empezar a colaborar con tu equipo.</p>
                        <button class="btn btn-primary open-new-project">Crear Proyecto</button>
                    </div>
                <?php else: ?>          <!-- Si tenemos proyectos -->
                    <?php foreach ($projects as $project):      // Para cada proyecto que haya
                        $projId = isset($project['ID']) ? $project['ID'] : ($project['id'] ?? '');
                        $projName = $project['name'] ?? ($project['title'] ?? 'Proyecto');
                        $projDesc = $project['description'] ?? '';
                        $completed = isset($project['num_tasks_completed']) ? (int)$project['num_tasks_completed'] : (int)($project['completedTasks'] ?? 0);
                        $total = isset($project['totalTasks']) ? (int)$project['totalTasks'] : (int)($project['total_tasks'] ?? 0);
                        $percent = isset($project['percent']) ? round($project['percent']) : ( $total>0 ? round(($completed*100)/$total) : 0 );
                        $memberCount = isset($project['numUsers']) ? (int)$project['numUsers'] : (isset($project['members']) ? count($project['members']) : 0);
                    ?>

                    <!-- Vista de proyecto -->
                    <article class="project-card">
                        <div class="card-title-row">

                            <!-- Link para redirigir a un proyecto especifico - Nombre proyecto -->

                            <a href="index.php?controller=project&action=task&currentproject=<?= htmlspecialchars($projId) ?>" class="project-title-link">
                                <h2 class="project-title"><?= htmlspecialchars($projName) ?></h2>
                            </a>
                            <span class="task-summary"><?= $completed ?>/<?= $total ?> <?= htmlspecialchars($i18n_messages['tasks'] ?? 'tareas') ?></span>
                        </div>

                        <!-- Descripción del proyecto -->
                        <p class="project-description"><?= htmlspecialchars($projDesc) ?></p>

                        <!-- Progreso del proyecto -->
                        <div class="progress-section">
                            <div class="progress-info">
                                <span class="progress-label"><?= htmlspecialchars($i18n_messages['progress'] ?? 'Progreso') ?></span>
                                <span class="progress-percentage"><?= $percent ?>%</span>
                            </div>
                            <div class="progress-bar-bg">
                                <div class="progress-bar" style="width: <?= $percent ?>%;"></div>
                            </div>
                        </div>

                        <!-- Participantes -->
                        <div class="card-footer">
                            <span class="member-count">
                                <svg class="icon-members" width="18" height="18"><use href="#icon-members"></use></svg>
                                <?= $memberCount ?> <?= htmlspecialchars($i18n_messages['members'] ?? 'miembros') ?>
                            </span>

                        </div>
                    </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <!-- CREACIÓN DE PROYECTO -->
    <div id="modal-overlay" class="modal-overlay hidden">
        <div class="modal-content">
            <button id="close-modal-btn" class="close-button">&times;</button>

            <h2>Crear Nuevo Proyecto</h2>
            <p>Crea un proyecto para colaborar con tu equipo</p>

            <form action="index.php?controller=project&amp;action=add" method="POST">
                <label for="project-name">Nombre del Proyecto</label>
                <input type="text" id="project-name" name="project_name" placeholder="Ej: Proyecto de TSW" required>

                <!-- Error con el nombre del proyecto -->
                <?php if (isset($errors["name"])): ?>
                    <p class="error"><?= $errors["name"] ?></p>
                <?php endif; ?>

                <label for="project-description">Descripción</label>
                <textarea id="project-description" name="project_description" placeholder="Describe el objetivo del proyecto..." rows="10"></textarea>

                <!-- Error con la descripción del proyecto -->
                <?php if (isset($errors["description"])): ?>
                    <p class="error"><?= $errors["description"] ?></p>
                <?php endif; ?>

                <div class="modal-actions">
                    <button type="button" id="cancel-btn" class="btn btn-secondary">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Crear Proyecto</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ACTUALIAR PERFIL -->
    <div id="profile-modal" class="modal-overlay hidden profile-modal-overlay">
        <div class="modal-content profile-content">
            <button id="close-profile-modal-btn" class="close-button" aria-label="Cerrar">&times;</button>

            <h2 class="profile-title">Mi Perfil</h2>
            <p class="profile-subtitle">Gestiona tu información personal y preferencias</p>

            <!-- Targeta con información actual -->
            <div class="user-info-card">
                <div class="user-avatar-lg avatar-de"><?= $userName ? strtoupper(substr($userName,0,2)) : 'DE' ?></div>
                <div class="user-details-large">
                    <span class="user-name-large"><?= htmlspecialchars($userName) ?></span>
                    <span class="user-email-large"><?= htmlspecialchars($userEmail) ?></span>
                </div>
            </div>

            <!-- Formulario de edición -->
            <form id="profile-form" action="index.php?controller=user&amp;action=edit" method="POST">

                <label for="alias-input" class="form-label">
                    <svg class="input-icon-svg" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    Alias (sin espacios)</label>
                <div class="input-group">
                    <input type="text" id="alias-input" name="username" value="<?= htmlspecialchars($userName) ?>" required class="profile-input has-icon">
                </div>

                <!-- Mostrador de error de alias -->
                <?php if (isset($errors["username"])): ?>
                    <p class="errorRegister"><?= $errors["username"] ?></p>
                <?php endif; ?>

                <label for="email-input" class="form-label">Email</label>
                <div class="input-group">
                    <svg class="input-icon-svg" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                        <polyline points="22,6 12,13 2,6"></polyline>
                    </svg>
                    <input type="email" id="email-input" name="email" value="<?= htmlspecialchars($userEmail) ?>" required class="profile-input has-icon">
                </div>

                <!-- Mostrador de error de email -->
                <?php if (isset($errors["email"])): ?>
                    <p class="errorRegister"><?= $errors["email"] ?></p>
                <?php endif; ?>

                <h3 class="password-change-title">Cambiar Contraseña (opcional)</h3>

                <label for="current-password" class="form-label">Contraseña Actual</label>
                <div class="input-group">
                    <svg class="input-icon-svg" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    <input type="password" id="current-password" name="current_password" placeholder="Tu contraseña actual" class="profile-input has-icon">
                </div>

                <!-- Mostrador de error de contraseña -->
                <?php if (isset($errors["password"])): ?>
                    <p class="errorRegister"><?= $errors["password"] ?></p>
                <?php else: ?>
                     <p class="errorRegister"><?= $view->getVariable("new_password_ver_failed") ?></p>
                <?php endif; ?>

                <label for="new-password" class="form-label">Nueva Contraseña</label>
                <input type="password" id="new-password" name="new_password" placeholder="Mínimo 6 caracteres" class="profile-input">

                <!-- Mostrador de error de validación de contraseña -->
                <?php if (isset($errors["current_password_incorrect"])): ?>
                    <p class="errorRegister"><?= $errors["current_password_incorrect"] ?></p>
                <?php endif; ?>

                <label for="confirm-password" class="form-label">Confirmar Nueva Contraseña</label>
                <input type="password" id="confirm-password" name="confirm_password" placeholder="Repite la nueva contraseña" class="profile-input">

                <div class="modal-actions" style="justify-content: flex-start; margin-top: 30px;">
                    <button type="button" id="cancel-profile-btn" class="btn btn-secondary">Cancelar</button>
                    <button type="submit" name="button_change_User" class="btn btn-primary">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>

    <script src="js/dashboard.js"></script>
</body>
</html>