-- ============================================================
-- CARÔMETRO - Sistema de Presença Facial (Monolito)
-- ============================================================
CREATE DATABASE IF NOT EXISTS sistema_presenca_sala
    DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sistema_presenca_sala;

-- 1. TURMAS
CREATE TABLE IF NOT EXISTS groups (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(100) NOT NULL UNIQUE,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. PROFESSORES
CREATE TABLE IF NOT EXISTS professors (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(255) NOT NULL,
    email       VARCHAR(255) NOT NULL UNIQUE,
    senha       VARCHAR(255) NOT NULL,
    turma       VARCHAR(100) NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. ALUNOS
CREATE TABLE IF NOT EXISTS students (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    nome            VARCHAR(255) NOT NULL,
    matricula       VARCHAR(50)  NOT NULL UNIQUE,
    turma           VARCHAR(100) NOT NULL,
    face_descriptor LONGTEXT NULL,
    status          ENUM('ativo','inativo') DEFAULT 'ativo',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_turma  (turma),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. SESSÕES DE AULA
CREATE TABLE IF NOT EXISTS class_sessions (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    professor_id INT NOT NULL,
    turma        VARCHAR(100) NOT NULL,
    nome_aula    VARCHAR(255) NOT NULL,
    data_aula    DATE NOT NULL,
    hora_inicio  TIME NOT NULL,
    hora_fim     TIME NULL,
    status       ENUM('ativa','encerrada') DEFAULT 'ativa',
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (professor_id) REFERENCES professors(id) ON DELETE CASCADE,
    INDEX idx_prof_status (professor_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. CHAMADA / FREQUÊNCIA (N/A por padrão)
CREATE TABLE IF NOT EXISTS attendance (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    session_id      INT NOT NULL,
    student_id      INT NOT NULL,
    status          ENUM('N/A','presente','falta','atrasado') DEFAULT 'N/A',
    horario_entrada TIME NULL,
    FOREIGN KEY (session_id) REFERENCES class_sessions(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id)       ON DELETE CASCADE,
    UNIQUE KEY uq_session_student (session_id, student_id),
    INDEX idx_session (session_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;