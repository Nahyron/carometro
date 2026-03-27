<?php
/**
 * Conexão MySQLi + criação automática do banco/tabelas.
 * Retorna $conn pronto para uso.
 */

date_default_timezone_set('America/Sao_Paulo');

$DB_HOST = '127.0.0.1';
$DB_PORT = 3306; // Ajuste para 3306 se for o padrão do XAMPP, ou mantenha se souber que é 3308
$DB_NAME = 'sistema_presenca_sala';
$DB_USER = 'root';
$DB_PASS = '';

// Conecta sem selecionar banco (para poder criar se necessário)
$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, '');
if ($conn->connect_error) {
    die(json_encode(['success' => false, 'message' => 'Erro de conexão: ' . $conn->connect_error]));
}
$conn->set_charset('utf8mb4');

// Cria banco se não existir
$conn->query("CREATE DATABASE IF NOT EXISTS `$DB_NAME` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$conn->select_db($DB_NAME);

// Cria tabelas se não existirem
$conn->query("
    CREATE TABLE IF NOT EXISTS `groups` (
        `id`         INT AUTO_INCREMENT PRIMARY KEY,
        `nome`       VARCHAR(100) NOT NULL UNIQUE,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

$conn->query("
    CREATE TABLE IF NOT EXISTS `professors` (
        `id`         INT AUTO_INCREMENT PRIMARY KEY,
        `nome`       VARCHAR(255) NOT NULL,
        `email`      VARCHAR(255) NOT NULL UNIQUE,
        `senha`      VARCHAR(255) NOT NULL,
        `turma`      VARCHAR(100) NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

$conn->query("
    CREATE TABLE IF NOT EXISTS `students` (
        `id`              INT AUTO_INCREMENT PRIMARY KEY,
        `nome`            VARCHAR(255) NOT NULL,
        `matricula`       VARCHAR(50)  NOT NULL UNIQUE,
        `turma`           VARCHAR(100) NOT NULL,
        `face_descriptor` LONGTEXT NULL,
        `status`          ENUM('ativo','inativo') DEFAULT 'ativo',
        `created_at`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_turma`  (`turma`),
        INDEX `idx_status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

$conn->query("
    CREATE TABLE IF NOT EXISTS `class_sessions` (
        `id`           INT AUTO_INCREMENT PRIMARY KEY,
        `professor_id` INT NOT NULL,
        `turma`        VARCHAR(100) NOT NULL,
        `nome_aula`    VARCHAR(255) NOT NULL,
        `data_aula`    DATE NOT NULL,
        `hora_inicio`  TIME NOT NULL,
        `hora_fim`     TIME NULL,
        `status`       ENUM('ativa','encerrada') DEFAULT 'ativa',
        `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_prof_status` (`professor_id`, `status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

$conn->query("
    CREATE TABLE IF NOT EXISTS `attendance` (
        `id`              INT AUTO_INCREMENT PRIMARY KEY,
        `session_id`      INT NOT NULL,
        `student_id`      INT NOT NULL,
        `status`          ENUM('N/A','presente','falta','atrasado') DEFAULT 'N/A',
        `horario_entrada` TIME NULL,
        UNIQUE KEY `uq_session_student` (`session_id`, `student_id`),
        INDEX `idx_session` (`session_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// Seed: Turmas
$checkGroups = $conn->query("SELECT COUNT(*) as total FROM groups");
$rowGroups = $checkGroups->fetch_assoc();
if ((int)$rowGroups['total'] === 0) {
    $conn->query("INSERT INTO groups (nome) VALUES ('Turma A'), ('Turma B')");
}

// Seed: insere professores padrão se tabela estiver vazia
$check = $conn->query("SELECT COUNT(*) as total FROM professors");
$row = $check->fetch_assoc();
if ((int)$row['total'] === 0) {
    $profs = [
        ['Professor Administrador', 'admin@escola.com', 'admin123', 'Turma A'],
        ['Gideão dos Santos',       'gideao@escola.com', 'gide123',  'Turma B'],
    ];
    $stmt = $conn->prepare("INSERT INTO professors (nome, email, senha, turma) VALUES (?, ?, ?, ?)");
    foreach ($profs as $p) {
        $hash = password_hash($p[2], PASSWORD_DEFAULT);
        $stmt->bind_param('ssss', $p[0], $p[1], $hash, $p[3]);
        $stmt->execute();
    }
    $stmt->close();
}
