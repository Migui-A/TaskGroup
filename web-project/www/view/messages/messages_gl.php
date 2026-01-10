<?php

/**
 * messages_gl.php
 * 
 * Tendrá un array de pares clave:valor con los mensajes en gallego para la web. Las traducciones se seleccionaran con 
 * la clase I18n.php en core.
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Novóa
 */

// --- Comentarios/mensaxes para task.php ---
$i18n_messages = array(
                'ctrl_enter_to_send' => 'Ctrl + Enter para enviar',
            'no_comments_yet' => 'Aínda non hai comentarios. Sé o primeiro.',
            'connection_error' => 'Erro de conexión.',
            'loading_comments' => 'Cargando comentarios...',
        'leave_project' => 'Saír do Proxecto',
        'leave_project_title' => 'Saír do Proxecto',
        'leave_project_warning' => '¿Seguro que queres saír deste proxecto? Esta acción non se pode desfacer.',
    'loading_comments' => 'Cargando comentarios...',
    'no-comments' => 'No comments',
    'comments_for' => 'Comentarios para',
    'add_comment_placeholder' => 'Escribe un comentario...',
    'add_comment' => 'Engadir Comentario',
    'edit_comment' => 'Editar Comentario',
    'edit_comment_placeholder' => 'Edita o teu comentario...',
    'save' => 'Gardar',
    'confirm_delete' => 'Confirmar eliminación',
    'delete_comment_confirm' => '¿Seguro que queres eliminar este comentario? Esta acción non se pode desfacer.',
    'delete' => 'Eliminar',
    'comment_posted_success' => 'Comentario engadido correctamente',
    'comment_deleted_success' => 'Comentario eliminado correctamente',
    'comment_update_success' => 'Comentario actualizado correctamente',
    'comment_cannot_be_empty' => 'O comentario non pode estar baleiro.',
    'comment_too_long' => 'O comentario é demasiado longo (máx. 500).',
    'error_editing_comment' => 'Erro ao editar o comentario.',
    'error_deleting_comment' => 'Erro ao eliminar o comentario.',

    // --- Categorías de proxecto e validación ---
    'project_category_invalid' => 'A categoría seleccionada non é válida',
    'error_category_required' => 'A categoría é obrigatoria',
    'select_category' => 'Selecciona unha categoría',
    'category_software' => 'Desenvolvemento',
    'category_marketing' => 'Marketing',
    'category_design' => 'Deseño',
    'category_education' => 'Educación',
    'category_research' => 'Investigación',
    'category_documentation' => 'Documentación',
    'category_other' => 'Outro',
    // Index / Login
    'welcome' => 'Benvido',
    'login_or_register' => 'Inicia sesión ou crea unha conta para comezar',
    'login' => 'Iniciar Sesión',
    'register' => 'Rexistrarse',
    'alias' => 'Alias',
    'password' => 'Contrasinal',
    'email' => 'Correo electrónico',
    'collaborative_task_management' => 'Xestión colaborativa de tarefas en equipo',
    'login_alias_placeholder' => 'O teu alias',
    'login_password_placeholder' => 'O teu contrasinal',
    'register_alias_placeholder' => 'Escolle un alias',
    'register_email_placeholder' => 'Engade un correo electrónico',
    'register_password_placeholder' => 'Crea un contrasinal',

    // Dashboard
    'my_projects' => 'Meus Proxectos',
    'your_projects' => 'Teus proxectos',
    'back_projects' => 'Volver a Proxectos',
    'manage_projects_with_team' => 'Xestiona e colabora en proxectos co teu equipo',
    'new_project' => 'Novo Proxecto',
    'progress' => 'Progreso',
    'members' => 'membros',
    'created' => 'Creado',
    'no_projects_yet' => 'Non tes proxectos aínda',
    'create_first_project' => 'Crea o teu primeiro proxecto para comezar a colaborar co teu equipo.',
    
    // Task / Detalle de proxecto
    'project_detail' => 'Detalle do Proxecto',
    'project_summary' => 'Resumo do Proxecto',
    'total_tasks' => 'Tarefas Totais',
    'pending' => 'Pendentes',
    'resolved' => 'Resoltas',
    'add_user' => 'Engadir Usuario',
    'new_task' => 'Nova Tarefa',
    'delete_project' => 'Eliminar Proxecto',
    'delete_task' => 'Eliminar Tarefa',
    'edit_task' => 'Editar Tarefa',
    'statistics_per_member' => 'Estatísticas por Membro',
    'member_since' => 'Membro desde',
    'team_members' => 'Membros do Equipo',
    'you'=> 'Tu',
    
    // Perfil
    'profile' => 'O meu Perfil',
    'save_changes' => 'Gardar Cambios',
    'cancel' => 'Cancelar',
    'current_password' => 'Contrasinal Actual',
    'new_password' => 'Novo Contrasinal',
    'confirm_password' => 'Confirmar Novo Contrasinal',
    'change_password_optional' => 'Cambiar Contrasinal (opcional)',
    'current_password_placeholder' => 'O teu contrasinal actual',

    // Formularios / validaciones
    'enter_project_name' => 'Nome do Proxecto',
    'enter_project_description' => 'Descrición',
    'project_placeholder' => 'Ex: Proxecto de TSW',
    'description_placeholder' => 'Describe o obxetivo do proxecto...',
    'task_name' => 'Nome da Tarefa',
    'task_user' => 'Usuario Asignado',
    'task_status' => 'Estado',
    'task_pending' => 'Pendente',
    'task_resolved' => 'Resolto',
    'task_placeholder' => 'Ex: Deseñar interface de usuario',
    'user_email_placeholder' => 'usuario@email.com',
    
    // Mensajes de confirmación / advertencia
    'delete_project_warning' => 'Esta acción non se pode desfacer. O proxecto e todas as súas tarefas serán eliminadas permanentemente.',
    'delete_task_warning' => 'Esta acción non se pode desfacer. A tarefa será eliminada permanentemente.',
    
    // Selector de idioma
    'language' => 'Idioma',
    'spanish' => 'Español',
    'english' => 'English',
    'galician' => 'Galego',
    'tasks' => 'tarefas',
    
    // Perfil adicionales
    'manage_personal_info' => 'Xestiona a túa información personal e preferencias',
    'alias_no_spaces' => 'Alias (sen espazos)',
    'repeat_new_password' => 'Repite o novo contrasinal',
    
    // Modales de tarefas
    'edit_task_title' => 'Editar Tarefa',
    'modify_task_fields' => 'Modifica os campos da tarefa',
    'create_new_task_title' => 'Crear Nova Tarefa',
    'add_new_task' => 'Engade unha nova tarefa ao proxecto',
    'add_user_project' => 'Engadir Usuario ao Proxecto',
    'introduce_user_email' => 'Introduce o email do usuario que queres engadir',
    'user_email' => 'Email do usuario',
    'add_user_btn' => 'Engadir Usuario',
    'pending_status' => 'Pendente',
    'resolved_status' => 'Resuelto',
    
    // Mensaxes de erro e validación
    'field_required' => 'Este campo é obrigatorio',
    'current_password_incorrect' => 'O contrasinal actual é incorrecto',
    'passwords_do_not_match' => 'Os contrasinais non coinciden',
    'operation_error' => 'Erro na operación',
    'operation_success' => 'Operación completada correctamente',
    'confirm_password_incorrect' => 'O contrasinal de confirmación é incorrecto',
    'user_not_in_project' => 'Este usuario non está no proxecto',
    'duplicate_value_not_available' => 'Este valor xa existe. Por favor, escolle outro',
    'profile_update_error' => 'Erro ao actualizar o perfil',
    'project_creation_error' => 'Erro ao crear o proxecto',
    'invalid_response_format' => 'Formato de resposta inválido',
    'session_expired' => 'Sesión expirada. Por favor, inicia sesión novamente',
    'task_created_successfully' => 'Tarefa creada correctamente',
    'task_updated_successfully' => 'Tarefa actualizada correctamente',
    'project_created_successfully' => 'Proxecto creado correctamente',
    'user_added_successfully' => 'Usuario engadido ao proxecto correctamente',
    'user_already_in_project' => 'O usuario xa está no proxecto',
    'user_email_not_found' => 'O email non está asociado a ningún usuario',
    

    
    // Roles
    'role' => 'Rol',
    'role_admin' => 'Administrador',
    'role_creator' => 'Creador',
    'role_viewer' => 'Lector',
    'role_admin_description' => 'Control total do proxecto',
    'role_creator_description' => 'Crear e editar tarefas',
    'role_viewer_description' => 'Solo lectura',
        'all' => 'Todas',
    
    // Xestión de usuarios no proxecto
    'remove_user' => 'Eliminar Usuario',
    'remove_users' => 'Eliminar Usuarios',
    'remove_users_from_project' => 'Eliminar Usuarios do Proxecto',
    'select_users_to_remove' => 'Selecciona os usuarios que desexas eliminar do proxecto',
    'user_removed_successfully' => 'Usuarios eliminados do proxecto correctamente',
    'cannot_remove_yourself' => 'Non podes eliminarte a ti mesmo do proxecto',
    'edit_role' => 'Editar Rol',
    'change_user_role' => 'Cambiar Rol do Usuario',
    
    // Validación de lonxitude
    'loginFallido' => 'Credenciais incorrectas. Inténtao de novo',
    'username_length_invalid' => 'A lonxitude do alias non é válida',
    'username_contains_spaces' => 'O alias non pode conter espazos',
    'email_not_valid' => 'O email non é válido',
    'email_length_invalid' => 'A lonxitude do email non é válida',
    'password_length_invalid' => 'A lonxitude do contrasinal non é válida',
    'project_name_length_invalid' => 'A lonxitude do nome do proxecto non é válida',
    'project_description_length_invalid' => 'A lonxitude da descrición non é válida',
    'task_name_length_invalid' => 'A lonxitude do nome da tarefa non é válida',
    'only_creator_can_remove_users' => 'Só o creador do proxecto pode eliminar usuarios',
    'only_creator_can_edit_roles' => 'Só o creador do proxecto pode editar os roles dos usuarios',
    'priority_low' => 'Baixa',
    'priority_medium' => 'Media',
    'priority_high' => 'Alta',
    'task_priority_invalid' => 'Prioridade de tarefa inválida',
    'task_priority_invalid_range' => 'A prioridade debe ser 1 (baixa), 2 (media) ou 3 (alta).',
    'category_name_length_invalid' => 'A lonxitude do nome da categoría non é válida',
    'filter_by_category' => 'Filtrar por categoría:',
)
?>