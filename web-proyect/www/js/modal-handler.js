/**
 * ========================================================================
 * MANEJADOR UNIVERSAL DE MODALES CON VALIDACIÓN Y ALERTAS
 * ========================================================================
 * Proporciona funciones para:
 * - Mostrar/ocultar alertas en modales
 * - Interceptar envíos de formularios
 * - Validación básica en cliente
 * - Cerrar modal solo si el envío es exitoso
 */

function showAlert(alertElement, message, type = 'error') {
    if (!alertElement) return;
    
    alertElement.textContent = message;
    alertElement.className = `alert-message show alert-${type}`;
    
    if (type === 'success') {
        setTimeout(() => {
            alertElement.classList.remove('show');
        }, 2000);
    }
}

function hideAlert(alertElement) {
    if (!alertElement) return;
    alertElement.classList.remove('show');
    alertElement.textContent = '';
}

function getFormError(formData) {
    const optionalFields = ['project_id', 'current_password', 'new_password', 'confirm_password', 'delete_task', 'delete_project', 'button_change_User'];
    
    for (let [key, value] of formData.entries()) {
        if (typeof value === 'string') {
            if (!value.trim() || value.trim() === '') {
                if (!optionalFields.includes(key) && !key.startsWith('csrf')) {
                    return `El campo "${key}" es requerido`;
                }
            }
        }
    }
    return null;
}

function setupFormHandler(formId, alertId, onSuccess, endpoint) {
    const form = document.getElementById(formId);
    const alertElement = document.getElementById(alertId);
    
    if (!form) return;
    
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const formData = new FormData(form);
        
        const error = getFormError(formData);
        if (error) {
            showAlert(alertElement, error, 'error');
            return;
        }
        
        try {
            const response = await fetch(endpoint || form.action, {
                method: form.method || 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                throw new Error('Invalid response format');
            }
            
            const result = await response.json();
            
            if (result.success) {
                showAlert(alertElement, result.message || 'Operación completada correctamente', 'success');
                
                setTimeout(() => {
                    form.reset();
                    hideAlert(alertElement);
                    if (onSuccess) onSuccess();
                }, 1500);
            } else {
                showAlert(alertElement, result.message || 'Error en la operación', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            showAlert(alertElement, 'Error: ' + error.message, 'error');
        }
    });
}
