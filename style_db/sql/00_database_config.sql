/*
===============================================================================
PROYECTO : Style Suite
VERSIÓN  : 1.0
AUTOR    : Equipo Style Geek Wear
FRAMEWORK: Laravel 12
DBMS      : MySQL 8.x
CHARSET   : utf8mb4
COLLATION : utf8mb4_unicode_ci
===============================================================================
ARCHIVO   : 00_database_config.sql

Descripción:
Inicializa la base de datos del proyecto Style.
Este archivo debe ejecutarse antes de importar el resto de módulos SQL.
===============================================================================
*/

CREATE DATABASE IF NOT EXISTS style_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE style_db;

SET NAMES utf8mb4;

SET FOREIGN_KEY_CHECKS = 0;