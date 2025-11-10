/* 
    Base de datos para la web TaskGropuop - Tegnologías y Servicios Web 2024/2025
    SQL creado por Miguel Ángel Seara Losada

    ========================================================================
    You can now connect to this MySQL Server with K3oxt1MIL3Gf

        mysql -uadmin -pK3oxt1MIL3Gf -h<host> -P<port>

    Please remember to change the above password as soon as possible!
    MySQL user 'root' has no password but only allows local connections

    enjoy!
    ========================================================================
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
DROP TABLE IF EXISTS usuario;
DROP TABLE IF EXISTS project;
DROP TABLE IF EXISTS task;


------------------------------------------------------ Sentencias de Creacion ---------------------------------------------------------------------------------------

-- DATABASE

 CREATE DATABASE IF NOT EXISTS taskgroup;
 USE taskgroup;


-- USER DB

 -- Usuario admin 
 CREATE USER 'admin'@'localhost' IDENTIFIED BY 'adminpass';
 GRANT ALL PRIVILEGES ON taskgroup.* TO 'admin'@'localhost' WITH GRANT OPTION;


-- TABLAS

 CREATE TABLE IF NOT EXISTS usuario (

   id               INTEGER NOT NULL AUTO_INCREMENT,
   username         VARCHAR(50) NOT NULL,
   email            VARCHAR(100) NOT NULL,
   passwd           VARCHAR(254) NOT NULL,

   PRIMARY KEY (id),
   UNIQUE KEY email_unique (email)
 );


 CREATE TABLE IF NOT EXISTS project (

    id                  INTEGER NOT NULL AUTO_INCREMENT,
    name                VARCHAR(150) NOT NULL,
    /*username_admin    VARCHAR(50) NOT NULL*/
    description         VARCHAR(500) NOT NULL,

    PRIMARY KEY (id)
    /*FOREIGN KEY (username_admin) REFERENCES usuario ON DELETE CASCADE  -- relación CREA 1:N entre project y task*/
 );


 -- Relación N:M entre user y project
 CREATE TABLE IF NOT EXISTS PERTENECE_A (

  id_user           INTEGER NOT NULL,
  id_project        INTEGER NOT NULL,

  PRIMARY KEY (id_user, id_project),
  FOREIGN KEY (id_user) REFERENCES usuario(id) ON DELETE CASCADE,
  FOREIGN KEY (id_project) REFERENCES project(id) ON DELETE CASCADE
 );


 CREATE TABLE IF NOT EXISTS task (

  id                    INTEGER NOT NULL AUTO_INCREMENT,
  id_project            INTEGER NOT NULL,
  id_user               INTEGER NOT NULL,
  name                  VARCHAR(150) NOT NULL,
  state                 BIT NOT NULL,

  PRIMARY KEY (id),
  FOREIGN KEY (id_project) REFERENCES project(id) ON DELETE CASCADE, -- relación ASIGNADO 1:N entre task y usuario
  FOREIGN KEY (id_user) REFERENCES usuario(id) ON DELETE CASCADE -- relación DISPONE 1:N entre task y project

 );


 CREATE TABLE IF NOT EXISTS stats (

  id_project                  INTEGER NOT NULL,
  num_tasks_completed         INTEGER NOT NULL,
  num_tasks_pending           INTEGER NOT NULL,

  PRIMARY KEY (id_project),
  FOREIGN KEY (id_project) REFERENCES project(id) ON DELETE CASCADE   -- relacion CONTIENE 1:1 entre stats y project
 );


------------------------------------------------------ Sentencias de Inserción -------------------------------------------------------------------------------------

INSERT INTO usuario (id, username, email, passwd) VALUES (1, 'demo', 'demo@example.com', 'demopass');
