/* 
    Base de datos para la web TaskGroup - Tecnologías y Servicios Web 2024/2025
    SQL creado por Miguel Ángel Seara Losada
*/

--------------------------------------------- Sentencias DDL para la base de datos TaskGroup -----------------------------------------------------------------------

------------------------------------------------------ Sentencias de eliminación -----------------------------------------------------------------------------------

DROP DATABASE IF EXISTS taskgroup;

DROP USER IF EXISTS 'admin'@'localhost';

DROP TABLE IF EXISTS PERTENECE_A;
DROP TABLE IF EXISTS stats;
DROP TABLE IF EXISTS task;
DROP TABLE IF EXISTS usuario;
DROP TABLE IF EXISTS project;
DROP TABLE IF EXISTS category;
DROP TABLE IF EXISTS comments;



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

CREATE TABLE IF NOT EXISTS project (
    id                  INTEGER NOT NULL AUTO_INCREMENT,
    name                VARCHAR(150) NOT NULL,
    description         VARCHAR(500),

    PRIMARY KEY (id)
);

-- Tabla de categorías
CREATE TABLE IF NOT EXISTS category (
    id INT NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL UNIQUE,
    PRIMARY KEY (id)
);

-- Añadir categoría a los proyectos
ALTER TABLE project
ADD COLUMN category_id INT DEFAULT NULL,
ADD CONSTRAINT fk_project_category
    FOREIGN KEY (category_id) REFERENCES category(id)
    ON DELETE SET NULL;


-- Relación N:M entre user y project
CREATE TABLE IF NOT EXISTS PERTENECE_A (
  id_user           INTEGER NOT NULL,
  id_project        INTEGER NOT NULL,

  PRIMARY KEY (id_user, id_project),
  FOREIGN KEY (id_user) REFERENCES usuario(id) ON DELETE CASCADE,
  FOREIGN KEY (id_project) REFERENCES project(id) ON DELETE CASCADE
);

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


CREATE TABLE IF NOT EXISTS stats (
  id_project                  INTEGER NOT NULL,
  num_tasks_completed         INTEGER NOT NULL,
  num_tasks_pending           INTEGER NOT NULL,

  PRIMARY KEY (id_project),
  FOREIGN KEY (id_project) REFERENCES project(id) ON DELETE CASCADE
);

-- Nueva tabla para los comentarios de las tareas

CREATE TABLE IF NOT EXISTS comment (
    id          INTEGER NOT NULL AUTO_INCREMENT,
    id_task     INTEGER NOT NULL,
    id_user     INTEGER NOT NULL,
    content     VARCHAR(500) NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    -- Relación con la tabla 'task' (si se elimina la tarea, se eliminan los comentarios)
    FOREIGN KEY (id_task) REFERENCES task(id) ON DELETE CASCADE,
    -- Relación con la tabla 'usuario' (para saber quién hizo el comentario)
    FOREIGN KEY (id_user) REFERENCES usuario(id) ON DELETE CASCADE
);

------------------------------------------------------ Sentencias de Inserción -------------------------------------------------------------------------------------

-- Usuarios
INSERT INTO usuario (id, username, email, passwd) VALUES (1, 'demo', 'demo@example.com', 'demopass');
INSERT INTO usuario (id, username, email, passwd) VALUES (2, 'maria', 'maria@example.com', 'mariaTSW');
INSERT INTO usuario (id, username, email, passwd) VALUES (3, 'ana', 'ana@example.com', 'anaTSW');
INSERT INTO usuario (id, username, email, passwd) VALUES (4, 'juan', 'juan@example.com', 'juanTSW');

-- Proyectos
INSERT INTO project (id, name, description) VALUES (1, "Proyecto de TSW", "Desarrollo de aplicación web para la asignatura");
INSERT INTO project (id, name, description) VALUES (2, "Diseño UI/UX", "Rediseño de la interfaz de usuario principal");

-- Categorías
INSERT INTO category (id, name) VALUES (1, 'Desarrollo');
INSERT INTO category (id, name) VALUES (2, 'Diseño');
INSERT INTO category (id, name) VALUES (3, 'Marketing');
INSERT INTO category (id, name) VALUES (4, 'Investigación');
INSERT INTO category (id, name) VALUES (5, 'Documentación');

UPDATE project SET category_id = 1 WHERE id = 1; -- Proyecto de TSW = Desarrollo
UPDATE project SET category_id = 2 WHERE id = 2; -- Diseño UI/UX = Diseño

-- Relación PERTENECE_A
INSERT INTO PERTENECE_A (id_user, id_project) VALUES (1, 1);
INSERT INTO PERTENECE_A (id_user, id_project) VALUES (2, 1);
INSERT INTO PERTENECE_A (id_user, id_project) VALUES (4, 1);
INSERT INTO PERTENECE_A (id_user, id_project) VALUES (1, 2);
INSERT INTO PERTENECE_A (id_user, id_project) VALUES (3, 2);

-- Tasks con priority
-- 1 = baja, 2 = media, 3 = alta
INSERT INTO task (id, id_project, id_user, name, state, priority) VALUES (1, 1, 2, "Preparar back-end", 1, 3);
INSERT INTO task (id, id_project, id_user, name, state, priority) VALUES (2, 1, 4, "Preparar front-end", 1, 2);
INSERT INTO task (id, id_project, id_user, name, state, priority) VALUES (3, 2, 1, "Definir paleta de colores", 1, 1);
INSERT INTO task (id, id_project, id_user, name, state, priority) VALUES (4, 2, 3, "Investigación de usuarios", 0, 3);
INSERT INTO task (id, id_project, id_user, name, state, priority) VALUES (5, 2, 3, "Crear wireframes", 0, 2);


-- Stats
INSERT INTO stats (id_project, num_tasks_completed, num_tasks_pending) VALUES (1, 2, 0);
INSERT INTO stats (id_project, num_tasks_completed, num_tasks_pending) VALUES (2, 1, 2);
