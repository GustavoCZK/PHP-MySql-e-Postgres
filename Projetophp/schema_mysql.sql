-- ============================================================================
-- EXERCÍCIO 02: Esquema do Banco de Dados para MySQL (Laragon)
-- Execute este script no HeidiSQL ou phpMyAdmin antes de abrir o index.php
-- ============================================================================

CREATE DATABASE IF NOT EXISTS biblioteca
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE biblioteca;

CREATE TABLE IF NOT EXISTS livros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(150) NOT NULL,
    autor VARCHAR(100) NOT NULL,
    ano_publicacao INT NOT NULL
) ENGINE=InnoDB;

INSERT INTO livros (titulo, autor, ano_publicacao) VALUES
    ('Clean Code', 'Robert C. Martin', 2008),
    ('O Programador Pragmático', 'Andrew Hunt e David Thomas', 1999),
    ('Arquitetura Limpa', 'Robert C. Martin', 2017);
