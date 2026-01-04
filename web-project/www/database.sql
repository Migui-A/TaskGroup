/* 
    Base de datos para la web TaskGroup - Tecnologías y Servicios Web 2024/2025
    SQL creado por Miguel Ángel Seara Losada
*/

--------------------------------------------- Sentencias DDL para la base de datos TaskGroup -----------------------------------------------------------------------

------------------------------------------------------ Sentencias de eliminación -----------------------------------------------------------------------------------

-- DROP DATABASE 
DROP DATABASE IF EXISTS taskgroup;

-- DROP USERS DB
DROP USER IF EXISTS 'admin'@'localhost';

-- DROP TABLES
DROP TABLE IF EXISTS PERTENECE_A;
DROP TABLE IF EXISTS stats;
DROP TABLE IF EXISTS comment;
DROP TABLE IF EXISTS task;
DROP TABLE IF EXISTS usuario;
DROP TABLE IF EXISTS project;
DROP TABLE IF EXISTS category;



------------------------------------------------------ Sentencias de Creacion ---------------------------------------------------------------------------------------

-- DATABASE
CREATE DATABASE IF NOT EXISTS taskgroup;
USE taskgroup;

-- USER DB
CREATE USER 'admin'@'localhost' IDENTIFIED BY 'adminpass';
GRANT ALL PRIVILEGES ON taskgroup.* TO 'admin'@'localhost' WITH GRANT OPTION;

-- TABLAS

CREATE TABLE IF NOT EXISTS usuario (
   id               INTEGER NOT NULL AUTO_INCREMENT,
   username         VARCHAR(50) NOT NULL,
   email            VARCHAR(100) NOT NULL,
   passwd           VARCHAR(254) NOT NULL,

   PRIMARY KEY (id),
   UNIQUE KEY username_unique (username),
   UNIQUE KEY email_unique (email)
);

-- Tabla de categorías
CREATE TABLE IF NOT EXISTS category (
    id                  INTEGER NOT NULL AUTO_INCREMENT,
    name                VARCHAR(100) NOT NULL UNIQUE,
    PRIMARY KEY (id)
);

-- Tabla de proyectos
CREATE TABLE IF NOT EXISTS project (
    id                  INTEGER NOT NULL AUTO_INCREMENT,
    creator             INTEGER NOT NULL,     
    name                VARCHAR(150) NOT NULL,
    description         VARCHAR(500),
    category_id         INTEGER NOT NULL,

    PRIMARY KEY (id),
    FOREIGN KEY (category_id) REFERENCES category(id) ON DELETE CASCADE,
    FOREIGN KEY (creator) REFERENCES usuario(id) ON DELETE CASCADE
);


-- Relación N:M entre user y project
CREATE TABLE IF NOT EXISTS PERTENECE_A (
  id_user           INTEGER NOT NULL,
  id_project        INTEGER NOT NULL,
  role              TINYINT(1) NOT NULL,  -- 1=administrador, 2=creador, 3=lector

  PRIMARY KEY (id_user, id_project),
  FOREIGN KEY (id_user) REFERENCES usuario(id) ON DELETE CASCADE,
  FOREIGN KEY (id_project) REFERENCES project(id) ON DELETE CASCADE
);

-- Tabla de tareas
CREATE TABLE IF NOT EXISTS task (
  id            INTEGER NOT NULL AUTO_INCREMENT,
  id_project    INTEGER NOT NULL,
  id_user       INTEGER NOT NULL,
  name          VARCHAR(150) NOT NULL,
  state         TINYINT(1) NOT NULL,
  priority      TINYINT(1) NOT NULL DEFAULT 2, -- 1=baja, 2=media, 3=alta

  PRIMARY KEY (id),
  FOREIGN KEY (id_project) REFERENCES project(id) ON DELETE CASCADE,
  FOREIGN KEY (id_user) REFERENCES usuario(id) ON DELETE CASCADE
);

-- Tabla de estadísticas de proyectos
CREATE TABLE IF NOT EXISTS stats (
  id_project                  INTEGER NOT NULL,
  num_tasks_completed         INTEGER NOT NULL,
  num_tasks_pending           INTEGER NOT NULL,

  PRIMARY KEY (id_project),
  FOREIGN KEY (id_project) REFERENCES project(id) ON DELETE CASCADE
);

-- Tabla de comentarios de una tarea 
CREATE TABLE IF NOT EXISTS comment (
    id          INTEGER NOT NULL AUTO_INCREMENT,
    id_task     INTEGER NOT NULL,
    id_user     INTEGER NOT NULL,
    content     VARCHAR(500) NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,    -- Fecha y horra de creación al insertar o actualizar el comentario.

    PRIMARY KEY (id),
    FOREIGN KEY (id_task) REFERENCES task(id) ON DELETE CASCADE,
    FOREIGN KEY (id_user) REFERENCES usuario(id) ON DELETE CASCADE
);

------------------------------------------------------ Sentencias de Inserción -------------------------------------------------------------------------------------

-- Usuarios
INSERT INTO usuario (id, username, email, passwd) VALUES (1, 'demo', 'demo@example.com', 'demopass');
INSERT INTO usuario (id, username, email, passwd) VALUES (2, 'maria', 'maria@example.com', 'mariaTSW');
INSERT INTO usuario (id, username, email, passwd) VALUES (3, 'ana', 'ana@example.com', 'anaTSW');
INSERT INTO usuario (id, username, email, passwd) VALUES (4, 'juan', 'juan@example.com', 'juanTSW');

-- Categorías
INSERT INTO category (id, name) VALUES (1, 'Desarrollo');
INSERT INTO category (id, name) VALUES (2, 'Diseño');
INSERT INTO category (id, name) VALUES (3, 'Marketing');
INSERT INTO category (id, name) VALUES (4, 'Investigación');
INSERT INTO category (id, name) VALUES (5, 'Documentación');

-- Proyectos
INSERT INTO project (id, creator, name, description, category_id) VALUES (1, 1, "Proyecto de TSW", "Desarrollo de aplicación web para la asignatura", 1);
INSERT INTO project (id, creator, name, description, category_id) VALUES (2, 1, "Diseño UI/UX", "Rediseño de la interfaz de usuario principal", 2);


-- Relación PERTENECE_A
INSERT INTO PERTENECE_A (id_user, id_project, role) VALUES (1, 1, 1);
INSERT INTO PERTENECE_A (id_user, id_project, role) VALUES (2, 1, 2);
INSERT INTO PERTENECE_A (id_user, id_project, role) VALUES (4, 1, 3);
INSERT INTO PERTENECE_A (id_user, id_project, role) VALUES (1, 2, 1);
INSERT INTO PERTENECE_A (id_user, id_project, role) VALUES (3, 2, 3);

-- Task
INSERT INTO task (id, id_project, id_user, name, state, priority) VALUES (1, 1, 2, "Preparar back-end", 1, 3);
INSERT INTO task (id, id_project, id_user, name, state, priority) VALUES (2, 1, 4, "Preparar front-end", 1, 2);
INSERT INTO task (id, id_project, id_user, name, state, priority) VALUES (3, 2, 1, "Definir paleta de colores", 1, 1);
INSERT INTO task (id, id_project, id_user, name, state, priority) VALUES (4, 2, 3, "Investigación de usuarios", 0, 3);
INSERT INTO task (id, id_project, id_user, name, state, priority) VALUES (5, 2, 3, "Crear wireframes", 0, 2);

-- Comments
INSERT INTO comment (id, id_task, id_user, content, created_at) VALUES (1, 1, 2, "He terminado la estructura de la base de datos.", "2024-06-10 10:15:00");
INSERT INTO comment (id, id_task, id_user, content, created_at) VALUES (2, 1, 4, "Perfecto, yo empezaré con las APIs.", "2024-06-10 11:00:00");
INSERT INTO comment (id, id_task, id_user, content, created_at) VALUES (3, 3, 1, "He seleccionado una paleta de colores moderna y accesible.", "2024-06-11 09:30:00");
INSERT INTO comment (id, id_task, id_user, content, created_at) VALUES (4, 3, 1, "Añadiré un botón de retroceso en el formulario de registro.", "2024-06-11 10:15:00");
INSERT INTO comment (id, id_task, id_user, content, created_at) VALUES (5, 4, 3, "He realizado una encuesta rápida a los usuarios.", "2024-06-12 14:30:00");
INSERT INTO comment (id, id_task, id_user, content, created_at) VALUES (6, 5, 3, "Los wireframes iniciales están listos para revisión.", "2024-06-12 16:00:00");

-- Stats
INSERT INTO stats (id_project, num_tasks_completed, num_tasks_pending) VALUES (1, 2, 0);
INSERT INTO stats (id_project, num_tasks_completed, num_tasks_pending) VALUES (2, 1, 2);
