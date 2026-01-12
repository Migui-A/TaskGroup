<?php

/**
 * dashboard.php
 * * Panel de control a mostrar una vez se ha iniciado sesión. Se mostrará información sobre el usuario registrado, puediendo
 * editar dicha informacion. Además, se hará un recuento de los proyectos que colabora, al mismo tiempo que podrá iniciar
 * nuevos proyectos. Dispondrá también del cierre o logaot.
 * * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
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

// Obtenemos: lista de proyectos del usuario y sus datos
$user = $view->getVariable("user", []);
$projects = $view->getVariable("projects", []);
// NUEVO: Obtener las categorías, necesarias para el modal de añadir proyecto
$categories = $view->getVariable("categories", []);

$userName = $user['name'] ?? '';
$userEmail = $user['email'] ?? '';
$errors = $view->getVariable("errors", []);   // Obtenemos array de errores
$openModal = $view->getVariable('open_modal', null);
$old = $view->getVariable('old', []);

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TaskGroup - <?= $i18n_messages['my_projects'] ?></title>

    <link rel="stylesheet" href="css/dashboard.css">
</head>

<body>
    <svg style="display: none;">
        <symbol id="icon-calendar" viewBox="0 0 24 24" fill="none">
            <path d="M8 2V5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M16 2V5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M3.5 9.08984H20.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                stroke-linejoin="round" />
            <path
                d="M21 8.5V17C21 20 19.5 22 16 22H8C4.5 22 3 20 3 17V8.5C3 5.5 4.5 3.5 8 3.5H16C19.5 3.5 21 5.5 21 8.5Z"
                stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M11.9961 13.7002H12.0051" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round" />
            <path d="M8.29587 13.7002H8.30485" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round" />
            <path d="M8.29587 16.7002H8.30485" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round" />
        </symbol>
        <symbol id="icon-members" viewBox="0 0 24 24" fill="none">
            <path
                d="M22 21V19C22 17.1362 20.7252 15.5701 19 15.126 M15.5 3.29076C16.9659 3.88415 18 5.32131 18 7 C18 8.67869 16.9659 10.1159 15.5 10.7092 M17 21C17 19.1362 17 18.2044 16.6955 17.4693 C16.2895 16.4892 15.5108 15.7105 14.5307 15.3045 C13.7956 15 12.8638 15 11 15H8 C6.13623 15 5.20435 15 4.46927 15.3045 C3.48915 15.7105 2.71046 16.4892 2.30448 17.4693 C2 18.2044 2 19.1362 2 21 M13.5 7C13.5 9.20914 11.7091 11 9.5 11 C7.29086 11 5.5 9.20914 5.5 7 C5.5 4.79086 7.29086 3 9.5 3 C11.7091 3 13.5 4.79086 13.5 7Z"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
        </symbol>
    </svg>

    <header class="app-header">

        <div class="header-group left-group">
            <div class="app-logo-and-text-group">
                <div class="logo-icon-dashboard" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none">
                        <path d="M12.37 8.87988H17.62" stroke="white" stroke-width="1.5" stroke-linecap="round"
                            stroke-linejoin="round" />
                        <path d="M6.38 8.87988L7.13 9.62988L9.38 7.37988" stroke="white" stroke-width="1.5"
                            stroke-linecap="round" stroke-linejoin="round" />
                        <path d="M12.37 15.8799H17.62" stroke="white" stroke-width="1.5" stroke-linecap="round"
                            stroke-linejoin="round" />
                        <path d="M6.38 15.8799L7.13 16.6299L9.38 14.3799" stroke="white" stroke-width="1.5"
                            stroke-linecap="round" stroke-linejoin="round" />
                        <path d="M9 22H15C20 22 22 20 22 15V9C22 4 20 2 15 2H9C4 2 2 4 2 9V15C2 20 4 22 9 22Z"
                            stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </div>
                <div class="app-title-stacked-group">
                    <span class="app-name-main">TaskGroup</span>
                    <span
                        class="app-subtitle"><?= htmlspecialchars($i18n_messages['my_projects'] ?? 'Mis Proyectos') ?></span>
                </div>
            </div>
        </div>

        <div class="header-group right-group">
            <div class="language-selector">
                <button class="lang-btn-toggle" aria-label="<?= $i18n_messages['language'] ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <path
                            d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z">
                        </path>
                        <path d="M2 12h20"></path>
                    </svg>
                    <span id="lang-btn-text">
                        <?php
                        $langText = ['es' => $i18n_messages['spanish'], 'en' => $i18n_messages['english'], 'gl' => $i18n_messages['galician']];
                        echo $langText[$currentLanguage] ?? $i18n_messages['spanish'];
                        ?>
                    </span>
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

            <div class="user-profile js-open-profile-modal">
                <div class="user-avatar-lg avatar-de"><?= $userName ? strtoupper(substr($userName, 0, 2)) : '??' ?>
                </div>
                <div class="user-details">
                    <span class="user-name"><?= htmlspecialchars($userName) ?></span>
                    <span class="user-email"><?= htmlspecialchars($userEmail) ?></span>
                </div>
            </div>

            <button class="logout-btn" aria-label="Cerrar sesión"
                onclick="window.location.href='index.php?controller=user&action=logout'">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path
                        d="M17 16L21 12M21 12L17 8M21 12H9M13 16V17C13 19.2091 11.2091 21 9 21H5C2.79086 21 1 19.2091 1 17V7C1 4.79086 2.79086 3 5 3H9C11.2091 3 13 4.79086 13 7V8"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </button>
        </div>
    </header>

    <main class="main-content">

        <section class="projects-container">
            <div class="section-heading">
                <div class="text-group">
                    <h1><?= htmlspecialchars($i18n_messages['your_projects'] ?? 'Tus Proyectos') ?></h1>
                    <p><?= htmlspecialchars($i18n_messages['manage_projects_with_team'] ?? 'Gestiona y colabora en proyectos con tu equipo') ?>
                    </p>
                </div>

                <button id="open-new-project-modal" class="new-project-button open-new-project">
                    <span aria-hidden="true">+</span>
                    <?= htmlspecialchars($i18n_messages['new_project'] ?? 'Nuevo Proyecto') ?>
                </button>
            </div>

            <?php
            // Mapa de colores para cada categoría
            $categoryColors = [
                'Desarrollo' => '#3B82F6',      // Azul
                'Diseño' => '#EC4899',          // Rosa
                'Marketing' => '#F59E0B',       // Ámbar
                'Investigación' => '#8B5CF6',   // Púrpura
                'Documentación' => '#10B981'    // Verde
            ];

            // Calculamos recuento por categoría para los chips
            $categoryCounts = [];
            foreach ($projects as $p) {
                $cn = $p['category_name'] ?? 'Sin categoría';
                if (!isset($categoryCounts[$cn]))
                    $categoryCounts[$cn] = 0;
                $categoryCounts[$cn]++;
            }
            $totalProjects = count($projects);
            ?>

            <div class="category-filter">
                <label class="category-filter-label"><?= htmlspecialchars($i18n_messages['filter_by_category'] ?? 'Filtrar por categoría:') ?></label>
                <div class="category-chips">
                    <button class="category-chip active" data-category="all">
                        <span class="chip-dot"></span>
                        <span class="chip-name"><?= htmlspecialchars($i18n_messages['all'] ?? 'Todas') ?></span>
                        <span class="chip-count"><?= $totalProjects ?></span>
                    </button>
                    <?php foreach ($categoryCounts as $catName => $count):
                        $dotColor = $categoryColors[$catName] ?? '#9CA3AF';
                        // Usar i18n para la categoría si existe
                        $catKey = null;
                        switch (strtolower($catName)) {
                            case 'desarrollo':
                                $catKey = 'category_software'; break;
                            case 'marketing':
                                $catKey = 'category_marketing'; break;
                            case 'diseño':
                            case 'design':
                                $catKey = 'category_design'; break;
                            case 'educación':
                            case 'education':
                                $catKey = 'category_education'; break;
                            case 'investigación':
                            case 'research':
                                $catKey = 'category_research'; break;
                            case 'documentación':
                            case 'documentation':
                                $catKey = 'category_documentation'; break;
                            case 'otro':
                            case 'other':
                                $catKey = 'category_other'; break;
                        }
                        $catLabel = $catKey && isset($i18n_messages[$catKey]) ? $i18n_messages[$catKey] : $catName;
                        ?>
                        <button class="category-chip" data-category="<?= htmlspecialchars($catName) ?>">
                            <span class="chip-dot" style="background-color: <?= htmlspecialchars($dotColor) ?>;"></span>
                            <span class="chip-name"><?= htmlspecialchars($catLabel) ?></span>
                            <span class="chip-count"><?= $count ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="projects-grid">
                <?php if (empty($projects)): ?>
                    <div class="no-projects">
                        <h2><?= htmlspecialchars($i18n_messages['no_projects_yet'] ?? 'No tienes proyectos aún') ?></h2>
                        <p><?= htmlspecialchars($i18n_messages['create_first_project'] ?? 'Crea tu primer proyecto para empezar a colaborar con tu equipo.') ?>
                        </p>
                    </div>
                <?php else: ?>
                    <?php foreach ($projects as $project):
                        $projId = isset($project['ID']) ? $project['ID'] : ($project['id'] ?? '');
                        $projName = $project['name'] ?? ($project['title'] ?? 'Proyecto');
                        $projDesc = $project['description'] ?? '';
                        $completed = isset($project['num_tasks_completed']) ? (int) $project['num_tasks_completed'] : (int) ($project['completedTasks'] ?? 0);
                        $total = isset($project['totalTasks']) ? (int) $project['totalTasks'] : (int) ($project['total_tasks'] ?? 0);
                        $percent = isset($project['percent']) ? round($project['percent']) : ($total > 0 ? round(($completed * 100) / $total) : 0);
                        $memberCount = isset($project['numUsers']) ? (int) $project['numUsers'] : (isset($project['members']) ? count($project['members']) : 0);
                        // NUEVO: Obtener el nombre de la categoría del resultado del DAO
                        $projCategoryName = $project['category_name'] ?? null;
                        $dotColor = $categoryColors[$projCategoryName] ?? '#9CA3AF';
                        ?>

                        <article class="project-card"
                            data-category="<?= htmlspecialchars($projCategoryName ?? 'Sin categoría') ?>">
                            <div class="card-title-row">

                                <a href="index.php?controller=project&action=task&currentproject=<?= htmlspecialchars($projId) ?>"
                                    class="project-title-link">
                                    <h2 class="project-title"><?= htmlspecialchars($projName) ?></h2>
                                </a>
                                <span class="task-summary"><?= $completed ?>/<?= $total ?>
                                    <?= htmlspecialchars($i18n_messages['tasks'] ?? 'tareas') ?></span>
                            </div>

                            <?php if ($projCategoryName): ?>
                                <div class="project-category-tag">
                                    <span class="category-dot" style="background-color: <?= htmlspecialchars($dotColor) ?>;"></span>
                                    <?php
                                    $catKey = null;
                                    switch (strtolower($projCategoryName)) {
                                        case 'desarrollo':
                                            $catKey = 'category_software'; break;
                                        case 'marketing':
                                            $catKey = 'category_marketing'; break;
                                        case 'diseño':
                                        case 'design':
                                            $catKey = 'category_design'; break;
                                        case 'educación':
                                        case 'education':
                                            $catKey = 'category_education'; break;
                                        case 'investigación':
                                        case 'research':
                                            $catKey = 'category_research'; break;
                                        case 'documentación':
                                        case 'documentation':
                                            $catKey = 'category_documentation'; break;
                                        case 'otro':
                                        case 'other':
                                            $catKey = 'category_other'; break;
                                    }
                                    $catLabel = $catKey && isset($i18n_messages[$catKey]) ? $i18n_messages[$catKey] : $projCategoryName;
                                    ?>
                                    <span class="category-name"><?= htmlspecialchars($catLabel) ?></span>
                                </div>
                            <?php endif; ?>

                            <p class="project-description"><?= htmlspecialchars($projDesc) ?></p>

                            <div class="progress-section">
                                <div class="progress-info">
                                    <span
                                        class="progress-label"><?= htmlspecialchars($i18n_messages['progress'] ?? 'Progreso') ?></span>
                                    <span class="progress-percentage"><?= $percent ?>%</span>
                                </div>
                                <div class="progress-bar-bg">
                                    <div class="progress-bar" style="width: <?= $percent ?>%;"></div>
                                </div>
                            </div>

                            <div class="card-footer">
                                <span class="member-count">
                                    <svg class="icon-members" width="18" height="18">
                                        <use href="#icon-members"></use>
                                    </svg>
                                    <?= $memberCount ?>         <?= htmlspecialchars($i18n_messages['members'] ?? 'miembros') ?>
                                </span>

                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <button class="theme-toggle-btn" aria-label="Cambiar tema" title="Cambiar tema">
            <svg width="20" height="20" class="theme-icon sun-icon" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2">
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

            <svg class="theme-icon moon-icon" width="20" height="20" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2">
                <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
            </svg>
        </button>
    </main>

    <div id="modal-overlay" class="modal-overlay">
        <div class="modal-content">
            <button id="close-modal-btn" class="close-button">&times;</button>

            <h2><?= $i18n_messages['new_project'] ?></h2>
            <p><?= $i18n_messages['manage_projects_with_team'] ?></p>

            <div id="project-alert" class="alert-message"></div>

            <form id="project-form" action="index.php?controller=project&amp;action=add" method="POST">
                <label for="project-name"><?= $i18n_messages['enter_project_name'] ?></label>
                <input type="text" id="project-name" name="project_name"
                    placeholder="<?= $i18n_messages['project_placeholder'] ?>" required
                    value="<?= htmlspecialchars($old['project_name'] ?? '') ?>">

                <?php if (isset($errors["name"])): ?>
                    <p class="error"><?= $errors["name"] ?></p>
                <?php endif; ?>

                <label for="project-description"><?= $i18n_messages['enter_project_description'] ?></label>
                <textarea id="project-description" name="project_description"
                    placeholder="<?= $i18n_messages['description_placeholder'] ?>"
                    rows="10"><?= htmlspecialchars($old['project_description'] ?? '') ?></textarea>

                <?php if (isset($errors["description"])): ?>
                    <p class="error"><?= $errors["description"] ?></p>
                <?php endif; ?>

                <label for="project-category"><?= $i18n_messages['select_category'] ?? 'Selecciona categoría' ?></label>
                <div class="form-group">
                    <select name="category_id">
                        <option value=""><?= $i18n_messages['select_category'] ?? 'Selecciona categoría' ?></option>
                        <?php foreach ($categories as $cat): 
                            switch (strtolower($cat['name'])) {
                                        case 'desarrollo':
                                            $catKey = 'category_software'; break;
                                        case 'marketing':
                                            $catKey = 'category_marketing'; break;
                                        case 'diseño':
                                        case 'design':
                                            $catKey = 'category_design'; break;
                                        case 'educación':
                                        case 'education':
                                            $catKey = 'category_education'; break;
                                        case 'investigación':
                                        case 'research':
                                            $catKey = 'category_research'; break;
                                        case 'documentación':
                                        case 'documentation':
                                            $catKey = 'category_documentation'; break;
                                        case 'otro':
                                        case 'other':
                                            $catKey = 'category_other'; break;
                                    }
                                    $catLabel = $catKey && isset($i18n_messages[$catKey]) ? $i18n_messages[$catKey] : $cat['name'];
                                ?>  
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($catLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div <?php if (isset($errors["category_id"])): ?> <p class="error"><?= $errors["category_id"] ?></p>
                <?php endif; ?>

                <div class="modal-actions">
                    <button type="button" id="cancel-btn"
                        class="btn btn-secondary"><?= $i18n_messages['cancel'] ?></button>
                    <button type="submit" class="btn btn-primary"><?= $i18n_messages['new_project'] ?></button>
                </div>

            </form>

        </div>
    </div>

    <div id="profile-modal" class="modal-overlay profile-modal-overlay">
        <div class="modal-content profile-content">
            <button id="close-profile-modal-btn" class="close-button" aria-label="Cerrar">&times;</button>

            <h2 class="profile-title"><?= $i18n_messages['profile'] ?></h2>
            <p class="profile-subtitle"><?= $i18n_messages['manage_personal_info'] ?></p>

            <div class="user-info-card">
                <div class="user-avatar-lg avatar-de"><?= $userName ? strtoupper(substr($userName, 0, 2)) : 'DE' ?>
                </div>
                <div class="user-details-large">
                    <span class="user-name-large"><?= htmlspecialchars($userName) ?></span>
                    <span class="user-email-large"><?= htmlspecialchars($userEmail) ?></span>
                </div>
            </div>

            <form id="profile-form" action="index.php?controller=user&amp;action=edit" method="POST">

                <label for="alias-input" class="form-label">
                    <svg class="input-icon-svg" viewBox="0 0 24 24" width="18" height="18" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    <?= $i18n_messages['alias_no_spaces'] ?></label>
                <div class="input-group">
                    <input type="text" id="alias-input" name="username" value="<?= htmlspecialchars($userName) ?>"
                        required class="profile-input has-icon">
                </div>

                <?php if (isset($errors["username"])): ?>
                    <p class="errorRegister"><?= $errors["username"] ?></p>
                <?php endif; ?>

                <label for="email-input" class="form-label">
                    <svg class="input-icon-svg" viewBox="0 0 24 24" width="18" height="18" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                        <polyline points="22,6 12,13 2,6"></polyline>
                    </svg>
                    Email
                </label>
                <div class="input-group">
                    <input type="email" id="email-input" name="email" value="<?= htmlspecialchars($userEmail) ?>"
                        required class="profile-input has-icon">
                </div>

                <?php if (isset($errors["email"])): ?>
                    <p class="errorRegister"><?= $errors["email"] ?></p>
                <?php endif; ?>

                <h3 class="password-change-title"><?= $i18n_messages['change_password_optional'] ?></h3>

                <label for="current-password" class="form-label">
                    <svg class="input-icon-svg" viewBox="0 0 24 24" width="18" height="18" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    <?= $i18n_messages['current_password'] ?>
                </label>
                <div class="password-input-group-profile">
                    <input type="password" id="current-password" name="current_password"
                        placeholder="<?= $i18n_messages['current_password_placeholder'] ?>" class="profile-input">
                    <button type="button" class="password-toggle-profile" onclick="togglePasswordVisibility(this)">
                        <svg class="eye-icon" width="20" height="20" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <svg class="eye-off-icon" width="20" height="20" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" style="display:none;">
                            <path
                                d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24">
                            </path>
                            <line x1="1" y1="1" x2="23" y2="23"></line>
                        </svg>
                    </button>
                </div>

                <?php if (isset($errors["password"])): ?>
                    <p class="errorRegister"><?= $errors["password"] ?></p>
                <?php elseif (isset($errors["current_password_incorrect"])): ?>
                    <p class="errorRegister"><?= $errors["current_password_incorrect"] ?></p>
                <?php endif; ?>

                <label for="new-password" class="form-label"><?= $i18n_messages['new_password'] ?></label>
                <div class="password-input-group-profile">
                    <input type="password" id="new-password" name="new_password"
                        placeholder="<?= $i18n_messages['new_password'] ?>" class="profile-input">
                    <button type="button" class="password-toggle-profile" onclick="togglePasswordVisibility(this)">
                        <svg class="eye-icon" width="20" height="20" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <svg class="eye-off-icon" width="20" height="20" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" style="display:none;">
                            <path
                                d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24">
                            </path>
                            <line x1="1" y1="1" x2="23" y2="23"></line>
                        </svg>
                    </button>
                </div>

                <label for="confirm-password" class="form-label"><?= $i18n_messages['confirm_password'] ?></label>
                <div class="password-input-group-profile">
                    <input type="password" id="confirm-password" name="confirm_password"
                        placeholder="<?= $i18n_messages['repeat_new_password'] ?>" class="profile-input">
                    <button type="button" class="password-toggle-profile" onclick="togglePasswordVisibility(this)">
                        <svg class="eye-icon" width="20" height="20" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <svg class="eye-off-icon" width="20" height="20" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" style="display:none;">
                            <path
                                d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24">
                            </path>
                            <line x1="1" y1="1" x2="23" y2="23"></line>
                        </svg>
                    </button>
                </div>

                <?php if ((isset($errors["new_password_ver_failed"]))): ?>
                    <p class="errorRegister"><?= $errors["new_password_ver_failed"] ?></p>
                <?php endif; ?>


                <div id="profile-alert" class="alert-message"></div>


                <div class="modal-actions">
                    <button type="button" id="cancel-profile-btn"
                        class="btn btn-secondary"><?= $i18n_messages['cancel'] ?></button>
                    <button type="submit" name="button_change_User"
                        class="btn btn-primary"><?= $i18n_messages['save_changes'] ?></button>
                </div>
            </form>
        </div>

    </div>

    <?php include(__DIR__ . "/i18n-alerts.php"); ?>

    <script src="js/mvc/modal-handler.js"></script>
    <script src="js/theme-toggle.js"></script>
    <script src="js/mvc/dashboard.js"></script>
</body>

</html>