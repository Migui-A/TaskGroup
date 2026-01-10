<?php

/**
 * messages_es.php
 * 
 * Tendrá un array de pares clave:valor con los mensajes en español para la web. Las traducciones se seleccionaran con 
 * la clase I18n.php en core.
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Novóa
 */

// --- Comentarios/mensajes para task.php ---
$i18n_messages = array(
                'ctrl_enter_to_send' => 'Ctrl + Enter para enviar',
            'no_comments_yet' => 'Aún no hay comentarios. Sé el primero.',
            'connection_error' => 'Error de conexión.',
            'loading_comments' => 'Cargando comentarios...',
        'leave_project' => 'Salir del Proyecto',
        'leave_project_title' => 'Salir del Proyecto',
        'leave_project_warning' => '¿Estás seguro de que quieres salir de este proyecto? Esta acción no se puede deshacer.',
    'loading_comments' => 'Cargando comentarios...',
    'no-comments' => 'No comments',
    'comments_for' => 'Comentarios para',
    'add_comment_placeholder' => 'Escribe un comentario...',
    'add_comment' => 'Añadir Comentario',
    'edit_comment' => 'Editar Comentario',
    'edit_comment_placeholder' => 'Edita tu comentario...',
    'save' => 'Guardar',
    'confirm_delete' => 'Confirmar eliminación',
    'delete_comment_confirm' => '¿Estás seguro de que quieres eliminar este comentario? Esta acción no se puede deshacer.',
    'delete' => 'Eliminar',
    'comment_posted_success' => 'Comentario añadido correctamente',
    'comment_deleted_success' => 'Comentario eliminado correctamente',
    'comment_update_success' => 'Comentario actualizado correctamente',
    'comment_cannot_be_empty' => 'El comentario no puede estar vacío.',
    'comment_too_long' => 'El comentario es demasiado largo (máx. 500).',
    'error_editing_comment' => 'Error al editar el comentario.',
    'error_deleting_comment' => 'Error al eliminar el comentario.',

    // --- Categorías de proyecto y validación ---
    'project_category_invalid' => 'La categoría seleccionada no es válida',
    'error_category_required' => 'La categoría es obligatoria',
    'select_category' => 'Selecciona una categoría',
    'category_software' => 'Desarrollo',
    'category_marketing' => 'Marketing',
    'category_design' => 'Diseño',
    'category_education' => 'Educación',
    'category_research' => 'Investigación',
    'category_documentation' => 'Documentación',
    'category_other' => 'Otro',
    // Index / Login
    'welcome' => 'Bienvenido',
    'login_or_register' => 'Inicia sesión o crea una cuenta para comenzar',
    'login' => 'Iniciar Sesión',
    'register' => 'Registrarse',
    'alias' => 'Alias',
    'password' => 'Contraseña',
    'email' => 'Correo electrónico',
    'collaborative_task_management' => 'Gestión colaborativa de tareas en equipo',
    'login_alias_placeholder' => 'Tu alias',
    'login_password_placeholder' => 'Tu contraseña',
    'register_alias_placeholder' => 'Elige un alias',
    'register_email_placeholder' => 'Añade un correo electrónico',
    'register_password_placeholder' => 'Crea una contraseña',

    // Dashboard
    'my_projects' => 'Mis Proyectos',
    'your_projects' => 'Tus proyectos',
    'back_projects' => 'Volver a Proyectos',
    'manage_projects_with_team' => 'Gestiona y colabora en proyectos con tu equipo',
    'new_project' => 'Nuevo Proyecto',
    'progress' => 'Progreso',
    'members' => 'miembros',
    'created' => 'Creado hace',
    'no_projects_yet' => 'No tienes proyectos aún',
    'create_first_project' => 'Crea tu primer proyecto para empezar a colaborar con tu equipo.',
    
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
    'you'=> 'Tu',

    
    // Perfil
    'profile' => 'Mi Perfil',
    'save_changes' => 'Guardar Cambios',
    'cancel' => 'Cancelar',
    'current_password' => 'Contraseña Actual',
    'new_password' => 'Nueva Contraseña',
    'confirm_password' => 'Confirmar Nueva Contraseña',
    'change_password_optional' => 'Cambiar Contraseña (opcional)',
    'current_password_placeholder' => 'Tu contraseña actual',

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
    'confirm_password_incorrect' => 'La contraseña confirmada es incorrecta',
    'user_not_in_project' => 'Este usuario no está en el proyecto',
    'duplicate_value_not_available' => 'El valor ya existe. Por favor, elige otro',
    'profile_update_error' => 'Error al actualizar el perfil',
    'project_creation_error' => 'Error al crear el proyecto',
    'invalid_response_format' => 'Formato de respuesta inválido',
    'session_expired' => 'Sesión expirada. Por favor, inicia sesión nuevamente',
    'task_created_successfully' => 'Tarea creada correctamente',
    'task_updated_successfully' => 'Tarea actualizada correctamente',
    'project_created_successfully' => 'Proyecto creado correctamente',
    'user_added_successfully' => 'Usuario añadido al proyecto correctamente',
    'user_already_in_project' => 'El usuario ya está en el proyecto',
    'user_email_not_found' => 'El email no está asociado con ningún usuario',


    
    // Roles
    'role' => 'Rol',
    'role_admin' => 'Administrador',
    'role_creator' => 'Creador',
    'role_viewer' => 'Lector',
    'role_admin_description' => 'Control total del proyecto',
    'role_creator_description' => 'Crear y editar tareas',
    'role_viewer_description' => 'Solo lectura',
    
    // Gestión de usuarios en proyecto
    'remove_user' => 'Eliminar Usuario',
    'remove_users' => 'Eliminar Usuarios',
    'remove_users_from_project' => 'Eliminar Usuarios del Proyecto',
    'select_users_to_remove' => 'Selecciona los usuarios que deseas eliminar del proyecto',
    'user_removed_successfully' => 'Usuarios eliminados del proyecto correctamente',
    'cannot_remove_yourself' => 'No puedes eliminarte a ti mismo del proyecto',
    'edit_role' => 'Editar Rol',
    'change_user_role' => 'Cambiar Rol de Usuario',
    
    // Validación de longitud
    'loginFallido' => 'Credenciales incorrectas. Inténtalo de nuevo',
    'username_length_invalid' => 'La longitud del alias no es válida',
    'username_contains_spaces' => 'El alias no puede contener espacios',
    'email_not_valid' => 'El email no es válido',
    'email_length_invalid' => 'La longitud del email no es válida',
    'password_length_invalid' => 'La longitud de la contraseña no es válida',
    'project_name_length_invalid' => 'La longitud del nombre del proyecto no es válida',
    'project_description_length_invalid' => 'La longitud de la descripción no es válida',
    'task_name_length_invalid' => 'La longitud del nombre de la tarea no es válida',
    'all' => 'Todas',
    'only_creator_can_remove_users' => 'Solo el creador del proyecto puede eliminar usuarios',
    'only_creator_can_edit_roles' => 'Solo el creador del proyecto puede editar roles de usuarios',
    // Prioridades y validaciones adicionales
    'priority_low' => 'Baja',
    'priority_medium' => 'Media',
    'priority_high' => 'Alta',
    'task_priority_invalid' => 'Prioridad de la tarea inválida',
    'task_priority_invalid_range' => 'La prioridad debe ser 1 (baja), 2 (media) o 3 (alta).',
    'category_name_length_invalid' => 'La longitud del nombre de la categoría no es válida',
    'team_members' => 'Miembros del Equipo',
    'filter_by_category' => 'Filtrar por categoría:',
);
?>