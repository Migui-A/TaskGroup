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
    'your_projects' => 'Tus proyectos',
    'back_projects' => 'Volver a Proyectos',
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
    'statistics_per_member' => 'Estadísticas por Miembro',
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
    
    // Selector de idioma
    'language' => 'Idioma',
    'spanish' => 'Español',
    'english' => 'English',
    'galician' => 'Galego',
    'tasks' => 'tareas',
    
    // Perfil adicionales
    'manage_personal_info' => 'Gestiona tu información personal y preferencias',
    'alias_no_spaces' => 'Alias (sin espacios)',
    'change_password_optional' => 'Cambiar Contraseña (opcional)',
    'min_6_characters' => 'Mínimo 6 caracteres',
    'repeat_new_password' => 'Repite la nueva contraseña',
    
    // Modales de tareas
    'edit_task_title' => 'Editar Tarea',
    'modify_task_fields' => 'Modifica los campos de la tarea',
    'create_new_task_title' => 'Crear Nueva Tarea',
    'add_new_task' => 'Añade una nueva tarea al proyecto',
    'add_user_project' => 'Añadir Usuario al Proyecto',
    'introduce_user_email' => 'Introduce el email del usuario que quieres añadir',
    'user_email' => 'Email del usuario',
    'add_user_btn' => 'Añadir Usuario',
    'pending_status' => 'Pendiente',
    'resolved_status' => 'Resuelta',
    
    // Mensajes de error y validación
    'field_required' => 'El campo es requerido',
    'current_password_incorrect' => 'La contraseña actual es incorrecta',
    'passwords_do_not_match' => 'Las contraseñas no coinciden',
    'operation_error' => 'Error en la operación',
    'operation_success' => 'Operación completada correctamente',
);
?>