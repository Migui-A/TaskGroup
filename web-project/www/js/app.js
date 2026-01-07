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

(function init() {
  if (!window.Fronty) {
    console.error('Fronty not available on window');
    const el = document.getElementById('app');
    if (el) {
      el.innerHTML = '<div style="padding:16px;color:#b00">Error: Fronty no está disponible.</div>';
    }
    return;
  }

  const router = new Fronty.RouterComponent(
    'app',
    () => "<main id='router' class='taskgroup-app'><div id='router-contents'></div></main>",
    'router-contents'
  );


  router.setRouterConfig({
    auth: { component: new IndexComponent(null), title: 'Auth' },
    dashboard: { component: new DashboardComponent(null), title: 'Dashboard' },
    task: { component: new TaskComponent(null), title: 'Task' },
    defaultRoute: 'auth'
  });


  router.start();
  
  // Optional: keep hashchange listener if needed later (no logs)
  window.addEventListener('hashchange', () => {
    // placeholder for future route-specific handling
  });
})();
