<?php
/**
 * API Central do Carômetro — Monolito PHP Puro.
 * Todas as rotas em um único arquivo, sem classes.
 */

if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');

function res($data) {
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function getBody() {
    return json_decode(file_get_contents('php://input'), true) ?? [];
}

$action = $_GET['action'] ?? '';

// ── LOGIN ────────────────────────────────────────────────────
if ($action === 'login') {
    $body  = getBody();
    $email = trim($body['email'] ?? '');
    $senha = trim($body['senha'] ?? '');

    if (!$email || !$senha) res(['success' => false, 'message' => 'Preencha todos os campos.']);

    $stmt = $conn->prepare("SELECT id, nome, email, senha, turma FROM professors WHERE email = ?");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $prof   = $result->fetch_assoc();
    $stmt->close();

    if (!$prof || !password_verify($senha, $prof['senha'])) {
        res(['success' => false, 'message' => 'Credenciais inválidas.']);
    }

    unset($prof['senha']);
    $_SESSION['professor'] = $prof;
    res(['success' => true, 'professor' => $prof]);
}

// ── LOGOUT ───────────────────────────────────────────────────
if ($action === 'logout') {
    $_SESSION = [];
    session_destroy();
    res(['success' => true, 'message' => 'Sessão encerrada.']);
}

// ── GET SESSION ──────────────────────────────────────────────
if ($action === 'get_session') {
    if (!isset($_SESSION['professor'])) res(['success' => false, 'logged_in' => false]);
    res(['success' => true, 'logged_in' => true, 'professor' => $_SESSION['professor']]);
}

// ── REGISTER PROFESSOR ───────────────────────────────────────
if ($action === 'register_professor') {
    $body = getBody();
    $nome  = trim($body['nome'] ?? '');
    $email = trim($body['email'] ?? '');
    $senha = trim($body['senha'] ?? '');
    $turma = trim($body['turma'] ?? '');

    if (!$nome || !$email || !$senha || !$turma) {
        res(['success' => false, 'message' => 'Preencha todos os campos.']);
    }

    $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO professors (nome, email, senha, turma) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('ssss', $nome, $email, $senhaHash, $turma);
    try {
        $stmt->execute();
        $stmt->close();
        res(['success' => true, 'message' => 'Professor cadastrado com sucesso!']);
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1062) {
            res(['success' => false, 'message' => 'Este e-mail já está cadastrado.']);
        }
        res(['success' => false, 'message' => 'Erro ao cadastrar.']);
    }
}

// ── GUARD: Rotas abaixo exigem login ─────────────────────────
if (!isset($_SESSION['professor'])) {
    http_response_code(401);
    res(['success' => false, 'message' => 'Não autenticado.']);
}

$prof = $_SESSION['professor'];

// ── LIST STUDENTS ────────────────────────────────────────────
if ($action === 'list_students') {
    $stmt = $conn->prepare("SELECT id, nome, matricula, turma, face_descriptor, status FROM students WHERE turma = ? AND status = 'ativo' ORDER BY nome ASC");
    $stmt->bind_param('s', $prof['turma']);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    res($rows);
}

// ── REGISTER STUDENT ─────────────────────────────────────────
if ($action === 'register_student') {
    $body = getBody();
    $nome      = trim($body['name'] ?? '');
    $matricula = trim($body['registration'] ?? '');
    $faceDesc  = $body['face_descriptor'] ?? null;
    $turma     = $prof['turma'];

    if (!$nome || !$matricula) res(['success' => false, 'message' => 'Nome e matrícula são obrigatórios.']);

    $stmt = $conn->prepare("INSERT INTO students (nome, matricula, turma, face_descriptor) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('ssss', $nome, $matricula, $turma, $faceDesc);

    try {
        $ok = $stmt->execute();
        $stmt->close();
        res(['success' => true, 'message' => 'Aluno cadastrado!']);
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1062) {
            res(['success' => false, 'message' => "Matrícula '$matricula' já cadastrada."]);
        }
        res(['success' => false, 'message' => 'Erro ao cadastrar.']);
    }
}

// ── DELETE STUDENT ───────────────────────────────────────────
if ($action === 'delete_student') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) res(['success' => false, 'message' => 'ID inválido.']);

    $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();
    res(['success' => $ok, 'message' => $ok ? 'Aluno excluído.' : 'Erro ao excluir.']);
}

// ── START CLASS ──────────────────────────────────────────────
if ($action === 'start_class') {
    // Bloqueia domingos
    if (date('w') == 0) {
        res(['success' => false, 'message' => 'Não é permitido iniciar aula aos domingos.']);
    }

    // Verifica se já tem aula ativa
    $stmt = $conn->prepare("SELECT id FROM class_sessions WHERE professor_id = ? AND status = 'ativa' LIMIT 1");
    $stmt->bind_param('i', $prof['id']);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($existing) {
        res(['success' => false, 'message' => 'Já existe uma aula ativa.', 'session_id' => $existing['id']]);
    }

    $body     = getBody();
    $nomeAula = trim($body['nome_aula'] ?? '');
    $turma    = trim($body['turma'] ?? $prof['turma']); // Usa turma do modal ou a padrão do prof

    if (!$nomeAula) res(['success' => false, 'message' => 'Nome da aula é obrigatório.']);

    $today = date('Y-m-d');
    $hora  = date('H:i:s');

    $stmt = $conn->prepare("INSERT INTO class_sessions (professor_id, turma, nome_aula, data_aula, hora_inicio) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param('issss', $prof['id'], $turma, $nomeAula, $today, $hora);
    if (!$stmt->execute()) res(['success' => false, 'message' => 'Erro ao criar aula.']);
    $sessionId = $conn->insert_id;
    $stmt->close();

    // Insere todos os alunos da TURMA SELECIONADA com status N/A
    $alunos = $conn->query("SELECT id FROM students WHERE turma = '{$conn->real_escape_string($turma)}' AND status = 'ativo'");
    $total = 0;
    if ($alunos && $alunos->num_rows > 0) {
        $stmtAtt = $conn->prepare("INSERT INTO attendance (session_id, student_id, status) VALUES (?, ?, 'N/A')");
        while ($a = $alunos->fetch_assoc()) {
            $stmtAtt->bind_param('ii', $sessionId, $a['id']);
            $stmtAtt->execute();
            $total++;
        }
        $stmtAtt->close();
    }

    res(['success' => true, 'session_id' => $sessionId, 'message' => "Aula iniciada com $total alunos na $turma."]);
}

// ── GET ACTIVE SESSION ───────────────────────────────────────
if ($action === 'get_active_session') {
    $stmt = $conn->prepare("SELECT * FROM class_sessions WHERE professor_id = ? AND status = 'ativa' LIMIT 1");
    $stmt->bind_param('i', $prof['id']);
    $stmt->execute();
    $session = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    res(['success' => !!$session, 'active' => !!$session, 'session' => $session]);
}

// ── GET ATTENDANCE ───────────────────────────────────────────
if ($action === 'get_attendance') {
    $sessionId = (int)($_GET['session_id'] ?? 0);
    if (!$sessionId) res(['success' => false, 'message' => 'Session ID inválido.']);

    $stmt = $conn->prepare("
        SELECT s.id as student_id, s.nome, s.matricula, a.status, a.horario_entrada
        FROM attendance a
        JOIN students s ON s.id = a.student_id
        WHERE a.session_id = ?
        ORDER BY s.nome ASC
    ");
    $stmt->bind_param('i', $sessionId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    res(['success' => true, 'attendance' => $rows]);
}

// ── MARK PRESENT (via facial) ────────────────────────────────
if ($action === 'mark_present') {
    $body      = getBody();
    $sessionId = (int)($body['session_id'] ?? 0);
    $studentId = (int)($body['student_id'] ?? 0);

    if (!$sessionId || !$studentId) res(['success' => false, 'message' => 'Dados inválidos.']);

    // Busca hora de início da aula para validar atraso
    $stmtS = $conn->prepare("SELECT hora_inicio FROM class_sessions WHERE id = ?");
    $stmtS->bind_param('i', $sessionId);
    $stmtS->execute();
    $resS = $stmtS->get_result()->fetch_assoc();
    $stmtS->close();

    $horaInicio = $resS['hora_inicio'] ?? date('H:i:s');
    $agora = time();
    $inicioTs = strtotime(date('Y-m-d ') . $horaInicio);
    $diffMin = ($agora - $inicioTs) / 60;

    $status = ($diffMin > 10) ? 'atrasado' : 'presente';
    $hora = date('H:i:s');

    $stmt = $conn->prepare("UPDATE attendance SET status = ?, horario_entrada = ? WHERE session_id = ? AND student_id = ? AND status = 'N/A'");
    $stmt->bind_param('ssii', $status, $hora, $sessionId, $studentId);
    $stmt->execute();
    $ok = $stmt->affected_rows > 0;
    $stmt->close();

    res(['success' => true, 'updated' => $ok, 'message' => $ok ? ($status == 'atrasado' ? 'Atraso registrado!' : 'Presente!') : 'Já registrado.']);
}

// ── TOGGLE STATUS (professor manual) ─────────────────────────
if ($action === 'toggle_status') {
    $body      = getBody();
    $sessionId = (int)($body['session_id'] ?? 0);
    $studentId = (int)($body['student_id'] ?? 0);
    $newStatus = $body['status'] ?? '';

    $allowed = ['N/A', 'presente', 'falta', 'atrasado'];
    if (!in_array($newStatus, $allowed)) res(['success' => false, 'message' => 'Status inválido.']);
    if (!$sessionId || !$studentId) res(['success' => false, 'message' => 'Dados inválidos.']);

    $hora = ($newStatus === 'presente') ? date('H:i:s') : null;

    $stmt = $conn->prepare("UPDATE attendance SET status = ?, horario_entrada = ? WHERE session_id = ? AND student_id = ?");
    $stmt->bind_param('ssii', $newStatus, $hora, $sessionId, $studentId);
    $stmt->execute();
    $stmt->close();
    res(['success' => true, 'message' => "Status alterado para $newStatus."]);
}

// ── END CLASS ────────────────────────────────────────────────
if ($action === 'end_class') {
    $body      = getBody();
    $sessionId = (int)($body['session_id'] ?? 0);
    if (!$sessionId) res(['success' => false, 'message' => 'Session ID inválido.']);

    $hora = date('H:i:s');
    $stmt = $conn->prepare("UPDATE class_sessions SET status = 'encerrada', hora_fim = ? WHERE id = ? AND professor_id = ? AND status = 'ativa'");
    $stmt->bind_param('sii', $hora, $sessionId, $prof['id']);
    $stmt->execute();
    $ok = $stmt->affected_rows > 0;
    $stmt->close();
    res(['success' => $ok, 'message' => $ok ? 'Aula encerrada.' : 'Nenhuma aula ativa encontrada.']);
}

// ── LIST GROUPS ──────────────────────────────────────────────
if ($action === 'list_groups') {
    $rows = [];
    
    // 1. Turmas da tabela groups
    $resGroups = $conn->query("SELECT id, nome FROM groups");
    if ($resGroups) {
        while ($g = $resGroups->fetch_assoc()) {
            $rows[$g['nome']] = $g;
        }
    }

    // 2. Turmas cadastradas na tabela professors
    $resProf = $conn->query("SELECT id, turma FROM professors WHERE turma IS NOT NULL AND turma != ''");
    if ($resProf) {
        $fakeId = -1;
        while ($p = $resProf->fetch_assoc()) {
            if (!isset($rows[$p['turma']])) {
                // Se a turma não está na tabela groups, usa um id fictício negativo
                $rows[$p['turma']] = ['id' => $fakeId--, 'nome' => $p['turma']];
            }
        }
    }

    $final = array_values($rows);
    usort($final, function($a, $b) {
        return strcmp($a['nome'], $b['nome']);
    });

    res($final);
}

// ── ADD GROUP ───────────────────────────────────────────────
if ($action === 'add_group') {
    $body = getBody();
    $nome = trim($body['nome'] ?? '');
    if (!$nome) res(['success' => false, 'message' => 'Nome da turma é obrigatório.']);

    $stmt = $conn->prepare("INSERT INTO groups (nome) VALUES (?)");
    $stmt->bind_param('s', $nome);
    try {
        $ok = $stmt->execute();
        $stmt->close();
        res(['success' => true, 'message' => 'Turma cadastrada!']);
    } catch (mysqli_sql_exception $e) {
        res(['success' => false, 'message' => 'Turma já existe ou erro no banco.']);
    }
}

// ── IMPORT STUDENTS CSV ──────────────────────────────────────
if ($action === 'import_students_csv') {
    if (!isset($_FILES['file'])) res(['success' => false, 'message' => 'Nenhum arquivo enviado.']);

    $handle = fopen($_FILES['file']['tmp_name'], 'r');
    if (!$handle) res(['success' => false, 'message' => 'Erro ao ler arquivo.']);

    $turmaPadrao = trim($_POST['turma'] ?? $prof['turma']);
    $successCount = 0;
    $errors = [];

    $stmt = $conn->prepare("INSERT INTO students (nome, matricula, turma) VALUES (?, ?, ?)");

    // Pula cabeçalho se existir (detecta 'nome' ou 'matricula')
    $firstRow = fgetcsv($handle, 1000, ';'); // Tenta ponto e vírgula comum em Excel BR
    if (!$firstRow) res(['success' => false, 'message' => 'Arquivo vazio.']);

    if (strpos(strtolower($firstRow[0] ?? ''), 'nome') === false) {
        rewind($handle); // Não é cabeçalho, volta pro início
    }

    while (($row = fgetcsv($handle, 1000, ';')) !== FALSE) {
        if (count($row) < 2) continue; // Pula linhas vazias

        $nome = trim($row[0] ?? '');
        $matricula = trim($row[1] ?? '');
        $turma = trim($row[2] ?? '');
        if (!$turma) $turma = $turmaPadrao;

        if (!$nome || !$matricula) continue;

        $stmt->bind_param('sss', $nome, $matricula, $turma);
        try {
            if ($stmt->execute()) $successCount++;
        } catch (mysqli_sql_exception $e) {
            $errors[] = "Erro ao importar $nome ($matricula): " . ($e->getCode() == 1062 ? "Duplicado" : $e->getMessage());
        }
    }
    fclose($handle);
    $stmt->close();

    res([
        'success' => true,
        'message' => "Importação concluída: $successCount alunos importados.",
        'errors' => $errors
    ]);
}

// ── FALLBACK ─────────────────────────────────────────────────
http_response_code(400);
res(['success' => false, 'message' => 'Ação inválida.']);
