<?php

/**
 * messages_gl.php
 * 
 * Tendrá un array de pares clave:valor con los mensajes en gallego para la web. Las traducciones se seleccionaran con 
 * la clase I18n.php en core.
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Novóa
 */

$i18n_messages = array(
    // Index / Login
    'welcome' => 'Benvido',
    'login_or_register' => 'Inicia sesión ou crea unha conta para comezar',
    'login' => 'Iniciar Sesión',
    'register' => 'Rexistrarse',
    'alias' => 'Alias',
    'password' => 'Contrasinal',
    'email' => 'Correo electrónico',
    'collaborative_task_management' => 'Xestión colaborativa de tarefas en equipo',

    // Dashboard
    'my_projects' => 'Os meus Proxectos',
    'your_projects' => 'Tus proxectos',
    'back_projects' => 'Volver a Proxectos',
    'manage_projects_with_team' => 'Xestiona e colabora en proxectos co teu equipo',
    'new_project' => 'Novo Proxecto',
    'progress' => 'Progreso',
    'members' => 'membros',
    'created' => 'Creado',
    
    // Task / Detalle de proxecto
    'project_detail' => 'Detalle do Proxecto',
    'project_summary' => 'Resumo do Proxecto',
    'total_tasks' => 'Tarefas Totais',
    'pending' => 'Pendentes',
    'resolved' => 'Resueltas',
    'add_user' => 'Engadir Usuario',
    'new_task' => 'Nova Tarefa',
    'delete_project' => 'Eliminar Proxecto',
    'delete_task' => 'Eliminar Tarefa',
    'edit_task' => 'Editar Tarefa',
    'statistics_per_member' => 'Estatísticas por Membro',
    'member_since' => 'Membro desde',
    'team_members' => 'Membros do Equipo',
    
    // Perfil
    'profile' => 'O meu Perfil',
    'save_changes' => 'Gardar Cambios',
    'cancel' => 'Cancelar',
    'current_password' => 'Contrasinal Actual',
    'new_password' => 'Novo Contrasinal',
    'confirm_password' => 'Confirmar Novo Contrasinal',
    'change_password_optional' => 'Cambiar Contrasinal (opcional)',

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
    'change_password_optional' => 'Cambiar Contrasinal (opcional)',
    'min_6_characters' => 'Mínimo 6 caracteres',
    'repeat_new_password' => 'Repite o novo contrasinal',
    
    // Modales de tareas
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
)
?>