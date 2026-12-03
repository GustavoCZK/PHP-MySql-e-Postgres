-- ============================================================================
-- EXERCÍCIO 02: Esquema do Banco de Dados para PostgreSQL (Laragon)
-- 1. Crie o banco 'biblioteca' no pgAdmin / DBeaver / psql:
--    CREATE DATABASE biblioteca;
-- 2. Conecte-se ao banco 'biblioteca' e execute os comandos abaixo:
-- ============================================================================

CREATE TABLE IF NOT EXISTS livros (
    id SERIAL PRIMARY KEY,
    titulo VARCHAR(150) NOT NULL,
    autor VARCHAR(100) NOT NULL,
    ano_publicacao INT NOT NULL
);

INSERT INTO livros (titulo, autor, ano_publicacao) VALUES
    ('Clean Code', 'Robert C. Martin', 2008),
    ('Domain-Driven Design', 'Eric Evans', 2003),
    ('Refatoração', 'Martin Fowler', 2018);
