<?php

/**
 * messages_es.php
 * 
 * Tendrá un array de pares clave:valor con los mensajes en español para la web. Las traducciones se seleccionaran con 
 * la clase I18n.php en core.
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Novóa
 */

$i18n_messages = array(
    // Index / Login
    'welcome' => 'Bienvenido',
    'login_or_register' => 'Inicia sesión o crea una cuenta para comenzar',
    'login' => 'Iniciar Sesión',
    'register' => 'Registrarse',
    'alias' => 'Alias',
    'password' => 'Contraseña',
    'email' => 'Correo electrónico',
    'collaborative_task_management' => 'Gestión colaborativa de tareas en equipo',

    // Dashboard
    'my_projects' => 'Mis Proyectos',
    'your_projects' => 'Tus Proyectos',
    'manage_projects_with_team' => 'Gestiona y colabora en proyectos con tu equipo',
    'new_project' => 'Nuevo Proyecto',
    'progress' => 'Progreso',
    'members' => 'miembros',
    'created' => 'Creado hace',
    
    // Task / Detalle de proyecto
    'project_detail' => 'Detalle del Proyecto',
    'project_summary' => 'Resumen del Proyecto',
    'total_tasks' => 'Tareas Totales',
    'pending' => 'Pendientes',
    'resolved' => 'Resueltas',
    'add_user' => 'Añadir Usuario',
    'new_task' => 'Nueva Tarea',
    'delete_project' => 'Eliminar Proyecto',
    'delete_task' => 'Eliminar Tarea',
    'edit_task' => 'Editar Tarea',
    'project_statistics' => 'Estadísticas por Miembro',
    'member_since' => 'Miembro desde',
    
    // Perfil
    'profile' => 'Mi Perfil',
    'save_changes' => 'Guardar Cambios',
    'cancel' => 'Cancelar',
    'current_password' => 'Contraseña Actual',
    'new_password' => 'Nueva Contraseña',
    'confirm_password' => 'Confirmar Nueva Contraseña',
    'change_password_optional' => 'Cambiar Contraseña (opcional)',

    // Formularios / validaciones
    'enter_project_name' => 'Nombre del Proyecto',
    'enter_project_description' => 'Descripción',
    'project_placeholder' => 'Ej: Proyecto de TSW',
    'description_placeholder' => 'Describe el objetivo del proyecto...',
    'task_name' => 'Nombre de la Tarea',
    'task_user' => 'Usuario Asignado',
    'task_status' => 'Estado',
    'task_pending' => 'Pendiente',
    'task_resolved' => 'Resuelta',
    'task_placeholder' => 'Ej: Diseñar interfaz de usuario',
    'user_email_placeholder' => 'usuario@email.com',
    
    // Mensajes de confirmación / advertencia
    'delete_project_warning' => 'Esta acción no se puede deshacer. El proyecto y todas sus tareas serán eliminados permanentemente.',
    'delete_task_warning' => 'Esta acción no se puede deshacer. La tarea será eliminada permanentemente.',
);
?>