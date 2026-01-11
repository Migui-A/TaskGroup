/**
 * app.js
 * 
 * Punto de entrada de la aplicación SPA con Fronty.js
 * Inicializa el Router con rutas: auth y dashboard.
 * 
 * Authors: Miguel Ángel Seara Losada & David Simón Nóvoa
 */

import IndexComponent from './components/IndexComponent.js';
import DashboardComponent from './components/dashboardComponent.js';
import TaskComponent from './components/taskComponent.js';

/**
 * Inicializa la aplicación Fronty con el Router y las rutas definidas.
 */
(function init() {
  if (!window.Fronty) {
    console.error('Fronty not available on window');
    const el = document.getElementById('app');
    if (el) {
      el.innerHTML = '<div style="padding:16px;color:#b00">Error: Fronty no está disponible.</div>';
    }
    return;
  }

  /**
   * Router de la aplicación
   */
  const router = new Fronty.RouterComponent(
    'app',
    () => "<main id='router' class='taskgroup-app'><div id='router-contents'></div></main>",
    'router-contents'
  );

  /**
   * Configuración de rutas del Router
   */
  router.setRouterConfig({
    auth: { component: new IndexComponent('app'), title: 'Auth' },
    dashboard: { component: new DashboardComponent('app'), title: 'Dashboard' },
    task: { component: new TaskComponent('app'), title: 'Task' },
    defaultRoute: 'auth'
  });


  router.start();
  
  // Optional: mantiene el hash en la URL para futuras funcionalidades de routing
  window.addEventListener('hashchange', () => {});
})();
