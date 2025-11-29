<?php

/**
 * i18n-alerts.php
 * 
 * Define mensajes de alerta internacionalizados para su uso en JavaScript.
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */

require_once(__DIR__."/../../core/I18n.php");
$i18n = I18n::getInstance();
$i18n_messages = $i18n->getAllMessages();
?>
<script>
window.i18nAlerts = {
    field_required: '<?= $i18n_messages['field_required'] ?>',
    operation_success: '<?= $i18n_messages['operation_success'] ?>',
    operation_error: '<?= $i18n_messages['operation_error'] ?>',
    current_password_incorrect: '<?= $i18n_messages['current_password_incorrect'] ?>',
    confirm_password_incorrect: '<?= $i18n_messages['confirm_password_incorrect'] ?>',
    user_not_in_project: '<?= $i18n_messages['user_not_in_project'] ?>',
    duplicate_value_not_available: '<?= $i18n_messages['duplicate_value_not_available'] ?>',
    profile_update_error: '<?= $i18n_messages['profile_update_error'] ?>',
    project_creation_error: '<?= $i18n_messages['project_creation_error'] ?>',
    invalid_response_format: '<?= $i18n_messages['invalid_response_format'] ?>',
    session_expired: '<?= $i18n_messages['session_expired'] ?>',
    task_created_successfully: '<?= $i18n_messages['task_created_successfully'] ?>',
    task_updated_successfully: '<?= $i18n_messages['task_updated_successfully'] ?>',
    project_created_successfully: '<?= $i18n_messages['project_created_successfully'] ?>',
    user_added_successfully: '<?= $i18n_messages['user_added_successfully'] ?>',
    user_already_in_project: '<?= $i18n_messages['user_already_in_project'] ?>',
    user_email_not_found: '<?= $i18n_messages['user_email_not_found'] ?>'
};
</script>
