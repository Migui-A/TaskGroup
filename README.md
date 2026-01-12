# 🧩💻📁TaskGroup
Repositorio del trabajo para la materia de **Tecnologías y Servicios de Web** (_TSW_) de la 
Universidade de Vigo para el curso 2025/2026

## Descripción del proyecto

Se trata de desarrollar una aplicación web denominada **TaskGroup** que implemente un sistema de 
**gestión colaborativa de tareas en proyectos compartidos**. La idea es facilitar que, por ejemplo, 
un grupo de personas que trabaja de forma conjunta en una actividad (como un proyecto académico) 
pueda **crear un espacio común donde planificar tareas, asignarlas entre los miembros y controlar 
su progreso de forma clara y accesible**.

Una aplicación conocida similar sería Trello, pero **TaskGroup está diseñado para ofrecer una 
solución más simple, ligera y centrada en la colaboración entre personas**, sin necesidad de una 
estructura empresarial ni de funcionalidades avanzadas.

La aplicación permitirá **registrar usuarios**, y cada usuario podrá **crear un nuevo proyecto** 
(como por ejemplo “_Proyecto de TSW_”) al que podrá **invitar a otros usuarios**. 
Dentro de cada proyecto, cualquier miembro podrá **crear tareas**, **asignarlas a otros usuarios** 
(o a sí mismo), **marcarlas como resueltas**, y consultar un **resumen general** con el progreso del 
equipo.

## Funcionalidades minimas que tendrá el proyecto

- Funcionalidades en <span style="color:green">**verde**</span> son públicas; las puede hacer cualquier usuario sin hacer login.
- Funcionalidades en <span style="color:red">**rojo**</span> requieren autenticación previa.

A continuacion se relatan las funcionalidades a cumplir: 

- <span style="color:green">**(F1) Registrarse**</span>, indicando un alias (sin espacios), 
una contraseña y un email.
- <span style="color:green">**(F2) Autenticarse**</span>, comprobando las credenciales. 
Una vez autenticado, irá al listado de proyectos (ver <span style="color:red">**F3**</span>).
- <span style="color:red">**(F3) Listar proyectos**</span>. Se verá un listado de todos los proyectos donde el usuario está incluido. 
Una vez se hace clic en un proyecto, se irá a <span style="color:red">**F5**</span>. 
Desde aquí también se podrá:
- <span style="color:red">**(F4) Crear proyecto nuevo**</span>, indicando un nombre del proyecto.
- <span style="color:red">**(F5) Ver proyecto**</span>. En este panel se verá un listado de 
las tareas agrupadas en: pendientes y resueltas. Además, desde este panel se podrá:
- <span style="color:red">**(F6) Añadir un usuario al proyecto**</span>, indicando el email del 
usuario que se quiere añadir.
- <span style="color:red">**(F7) Crear tarea nueva**</span>, indicando:
  - (i) Usuario asignado (por defecto, el usuario autenticado).
  - (ii) Nombre de la tarea.
  - (iii) Estado: puede ser resuelta o pendiente, pero por defecto se pondrá pendiente. 
  (El cambio de estado se hará en <span style="color:red">**F8**</span>).
- <span style="color:red">**(F8) Editar una tarea existente**</span>, pudiendo cambiar cualquier 
campo (nombre, estado, usuario asignado).
- <span style="color:red">**(F9) Eliminar una tarea**</span>.
- <span style="color:red">**(F10) Ver resumen del proyecto**</span>. Esta parte mostrará:
  - (i) Número de tareas totales.
  - (ii) Número de tareas pendientes.
  - (iii) Número de tareas resueltas.
  - (iv) Progreso global del proyecto (calculado como porcentaje).
- <span style="color:red">**(F11) Eliminar proyecto**</span>. 

## Material complementario

- Se ha usado un [**lampserver**](https://www.sing-group.org/dt/gitlab/dgpena/lampserver) para desplegar la aplicación
- Se ha usado un framework educativo llamado [**fronty.js**](https://github.com/lipido/fronty.js) para el desarrollo del front con SPA.
- Para mas información sobre como desplegar TaskGroup, echele un vistazo al [**manual de usuario**](web-project/doc/manual.pdf).

## Grupo 4 👥

| Nombre integrante         | Cargo    |
|---------------------------|----------|
| Miguel Ángel Seara Losada | Backend  |
| David Simón Nóvoa         | Frontend |  
