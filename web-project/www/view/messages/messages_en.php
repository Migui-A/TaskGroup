<?php

/**
 * messages_en.php
 * 
 * Tendrá un array de pares clave:valor con los mensajes en ingles para la web. Las traducciones se seleccionaran con 
 * la clase I18n.php en core.
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Novóa
 */

// --- Comments/messages for task.php ---
$i18n_messages = array(
                'ctrl_enter_to_send' => 'Ctrl + Enter to send',
            'no_comments_yet' => 'No comments yet. Be the first.',
            'connection_error' => 'Connection error.',
            'loading_comments' => 'Loading comments...',
        'leave_project' => 'Leave Project',
        'leave_project_title' => 'Leave Project',
        'leave_project_warning' => 'Are you sure you want to leave this project? This action cannot be undone.',
    'loading_comments' => 'Loading comments...',
    'no-comments' => 'No comments',
    'comments_for' => 'Comments for',
    'add_comment_placeholder' => 'Write a comment...',
    'add_comment' => 'Add Comment',
    'edit_comment' => 'Edit Comment',
    'edit_comment_placeholder' => 'Edit your comment...',
    'save' => 'Save',
    'confirm_delete' => 'Confirm deletion',
    'delete_comment_confirm' => 'Are you sure you want to delete this comment? This action cannot be undone.',
    'delete' => 'Delete',
    'comment_posted_success' => 'Comment added successfully',
    'comment_deleted_success' => 'Comment deleted successfully',
    'comment_update_success' => 'Comment updated successfully',
    'comment_cannot_be_empty' => 'Comment cannot be empty.',
    'comment_too_long' => 'Comment is too long (max. 500).',
    'error_editing_comment' => 'Error editing comment.',
    'error_deleting_comment' => 'Error deleting comment.',

    // --- Project categories and validation ---
    'project_category_invalid' => 'The selected category is invalid',
    'error_category_required' => 'Category is required',
    'select_category' => 'Select a category',
    'category_software' => 'Development',
    'category_marketing' => 'Marketing',
    'category_design' => 'Design',
    'category_education' => 'Education',
    'category_research' => 'Research',
    'category_other' => 'Other',
    // Index / Login
    'welcome' => 'Welcome',
    'login_or_register' => 'Log in or create an account to get started',
    'login' => 'Log In',
    'register' => 'Sign Up',
    'alias' => 'Username',
    'password' => 'Password',
    'email' => 'Email',
    'collaborative_task_management' => 'Collaborative task management for teams',
    'login_alias_placeholder' => 'Your username',
    'login_password_placeholder' => 'Your password',
    'register_alias_placeholder' => 'Choose a username',
    'register_email_placeholder' => 'Enter an email address',
    'register_password_placeholder' => 'Create a password',

    // Dashboard
    'my_projects' => 'My Projects',
    'your_projects' => 'Your projects',
    'back_projects' => 'Back to Projects',
    'manage_projects_with_team' => 'Manage and collaborate on projects with your team',
    'new_project' => 'New Project',
    'progress' => 'Progress',
    'members' => 'members',
    'created' => 'Created',
    'no_projects_yet' => 'You don\'t have any projects yet',
    'create_first_project' => 'Create your first project to start collaborating with your team.',
    
    // Task / Project Detail
    'project_detail' => 'Project Detail',
    'project_summary' => 'Project Summary',
    'total_tasks' => 'Total Tasks',
    'pending' => 'Pending',
    'resolved' => 'Resolved',
    'add_user' => 'Add User',
    'new_task' => 'New Task',
    'delete_project' => 'Delete Project',
    'delete_task' => 'Delete Task',
    'edit_task' => 'Edit Task',
    'statistics_per_member' => 'Member Statistics',
    'member_since' => 'Member since',
    'team_members' => 'Team Members',
    'you'=> 'You',
    
    // Profile
    'profile' => 'My Profile',
    'save_changes' => 'Save Changes',
    'cancel' => 'Cancel',
    'current_password' => 'Current Password',
    'new_password' => 'New Password',
    'confirm_password' => 'Confirm New Password',
    'change_password_optional' => 'Change Password (optional)',
    'current_password_placeholder' => 'Your current password',

    // Forms / Validations
    'enter_project_name' => 'Project Name',
    'enter_project_description' => 'Description',
    'project_placeholder' => 'E.g.: TSW Project',
    'description_placeholder' => 'Describe the project objective...',
    'task_name' => 'Task Name',
    'task_user' => 'Assigned User',
    'task_status' => 'Status',
    'task_pending' => 'Pending',
    'task_resolved' => 'Resolved',
    'task_placeholder' => 'E.g.: Design user interface',
    'user_email_placeholder' => 'user@email.com',
    
    // Confirmation / Warning messages
    'delete_project_warning' => 'This action cannot be undone. The project and all its tasks will be permanently deleted.',
    'delete_task_warning' => 'This action cannot be undone. The task will be permanently deleted.',
    
    // Language selector
    'language' => 'Language',
    'spanish' => 'Español',
    'english' => 'English',
    'galician' => 'Galego',
    'tasks' => 'tasks',
    
    // Profile additional
    'manage_personal_info' => 'Manage your personal information and preferences',
    'alias_no_spaces' => 'Alias (no spaces)',
    'repeat_new_password' => 'Repeat new password',
    
    // Task modals
    'edit_task_title' => 'Edit Task',
    'modify_task_fields' => 'Modify task fields',
    'create_new_task_title' => 'Create New Task',
    'add_new_task' => 'Add a new task to the project',
    'add_user_project' => 'Add User to Project',
    'introduce_user_email' => 'Enter the email of the user you want to add',
    'user_email' => 'User email',
    'add_user_btn' => 'Add User',
    'pending_status' => 'Pending',
    'resolved_status' => 'Resolved',
    
    // Error and validation messages
    'field_required' => 'This field is required',
    'current_password_incorrect' => 'The current password is incorrect',
    'passwords_do_not_match' => 'Passwords do not match',
    'operation_error' => 'Operation error',
    'operation_success' => 'Operation completed successfully',
    'confirm_password_incorrect' => 'The confirm password is incorrect',
    'user_not_in_project' => 'This user is not in the project',
    'duplicate_value_not_available' => 'This value already exists. Please choose another',
    'profile_update_error' => 'Error updating profile',
    'project_creation_error' => 'Error creating project',
    'invalid_response_format' => 'Invalid response format',
    'session_expired' => 'Session expired. Please log in again',
    'task_created_successfully' => 'Task created successfully',
    'task_updated_successfully' => 'Task updated successfully',
    'project_created_successfully' => 'Project created successfully',
    'user_added_successfully' => 'User added to project successfully',
    'user_already_in_project' => 'The user is already in the project',
    'user_email_not_found' => 'The email is not associated with any user',


    
    // Roles
    'role' => 'Role',
    'role_admin' => 'Administrator',
    'role_creator' => 'Creator',
    'role_viewer' => 'Viewer',
    'role_admin_description' => 'Full project control',
    'role_creator_description' => 'Create and edit tasks',
    'role_viewer_description' => 'Read only',
    
    // User management in project
    'remove_user' => 'Remove User',
    'remove_users' => 'Remove Users',
    'remove_users_from_project' => 'Remove Users from Project',
    'select_users_to_remove' => 'Select the users you want to remove from the project',
    'user_removed_successfully' => 'Users removed from project successfully',
    'cannot_remove_yourself' => 'You cannot remove yourself from the project',
    'edit_role' => 'Edit Role',
    'change_user_role' => 'Change User Role',
    
    // Length validation
    'loginFallido'=> 'Incorrect credentials. Try again',
    'username_length_invalid' => 'Username length is not valid',
    'username_contains_spaces' => 'Username cannot contain spaces',
    'email_not_valid' => 'Email is not valid',
    'email_length_invalid' => 'Email length is not valid',
    'password_length_invalid' => 'Password length is not valid',
    'project_name_length_invalid' => 'Project name length is not valid',
    'project_description_length_invalid' => 'Project description length is not valid',
    'task_name_length_invalid' => 'Task name length is not valid',
    'all' => 'All',
    'only_creator_can_remove_users' => 'Only project creator can remove users',
    'only_creator_can_edit_roles' => 'Only project creator can edit user roles',
    // Priority labels and validation
    'priority_low' => 'Low',
    'priority_medium' => 'Medium',
    'priority_high' => 'High',
    'task_priority_invalid' => 'Invalid task priority',
    'task_priority_invalid_range' => 'Priority must be 1 (low), 2 (medium) or 3 (high).',
    'category_name_length_invalid' => 'Category name length is not valid',
    'filter_by_category' => 'Filter by category:',
)
?>