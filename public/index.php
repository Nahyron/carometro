<?php
/**
 * Painel do Professor — Carômetro (Monolito)
 */
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['professor'])) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carômetro — Área do Professor</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
</head>
<body>

    <!-- Sidebar -->
    <nav>
        <div class="senai-logo">SENAI</div>
        <div style="padding: 0 20px; color: #888; font-size: 0.9rem; margin-bottom: 1rem;">
            <?= htmlspecialchars($_SESSION["professor"]["nome"]) ?>
        </div>
        <ul class="nav-links">
            <li class="active" onclick="showSection('chamada')" title="Chamada da Aula">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                    <polyline points="14 2 14 8 20 8" />
                    <line x1="16" y1="13" x2="8" y2="13" />
                    <line x1="16" y1="17" x2="8" y2="17" />
                </svg>
                Chamada
                <span id="nav-chamada-badge" class="badge hidden" style="background:var(--primary);color:#fff;padding:2px 6px;border-radius:10px;font-size:0.7rem;margin-left:auto;">0/0</span>
            </li>
            <li onclick="showSection('students')" title="Gerenciar Alunos">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                    <circle cx="9" cy="7" r="4" />
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                    <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                </svg>
                Alunos
            </li>
            <li onclick="showSection('groups')" title="Gerenciar Turmas">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                    <circle cx="9" cy="7" r="4" />
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                    <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                </svg>
                Turmas
            </li>
        </ul>
        <div style="margin-top:auto; padding: 20px;">
            <button onclick="doLogout()" class="btn-secondary" style="width:100%">Sair</button>
        </div>
    </nav>

    <main>
        <header>
            <h1 id="page-title">Chamada</h1>
            <div class="top-bar-actions">
                <button id="btn-start-class" class="btn-primary" onclick="toggleClass()">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/>
                    </svg>
                    Iniciar Aula
                </button>
                <a href="aluno.php" target="_blank" class="btn-secondary" title="Abrir interface do Tablet">
                    Abrir Tablet
                </a>
                <div id="clock" style="font-weight: bold; font-size: 1.2rem; margin-left:15px;">00:00:00</div>
            </div>
        </header>

        <!-- Seção: Chamada -->
        <section id="sec-chamada">
            <div id="active-class-card" class="card" style="display:none; margin-bottom: 1rem; background-color: #f8f9fa; border-left: 4px solid var(--primary);">
                <div style="display:flex; justify-content: space-between; align-items:center;">
                    <div>
                        <h3 style="margin:0; color: #333;">Aula em Andamento</h3>
                        <p style="margin: 5px 0 0 0; color: #666; font-size: 0.9rem;" id="chamada-subtitle">Aguardando alunos...</p>
                    </div>
                    <div style="text-align:right;">
                        <span style="font-size: 0.8rem; color: #888; text-transform:uppercase;">Tempo</span>
                        <div id="class-timer" style="font-size: 1.5rem; font-weight:bold; color:var(--primary);">00:00</div>
                    </div>
                </div>
            </div>

            <div class="card" id="chamada-table-wrap" style="display:none;">
                <table style="width:100%">
                    <thead>
                        <tr>
                            <th style="text-align:left">Aluno</th>
                            <th style="text-align:left">Matrícula</th>
                            <th style="text-align:center">Status</th>
                            <th style="text-align:center">Hora</th>
                            <th style="text-align:center">Ações</th>
                        </tr>
                    </thead>
                    <tbody id="chamada-tbody"></tbody>
                </table>
            </div>

            <div id="chamada-empty" class="card" style="text-align:center; padding: 3rem;">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#ccc" stroke-width="2" style="margin-bottom:1rem;">
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                    <line x1="3" y1="9" x2="21" y2="9"/>
                    <line x1="9" y1="21" x2="9" y2="9"/>
                </svg>
                <h3 style="color:#666;">Inicie a aula para ver a chamada</h3>
                <p style="color:#999;font-size:0.9rem;">Os alunos cadastrados aparecerão aqui.</p>
            </div>
        </section>

        <!-- Seção: Alunos -->
        <section id="sec-students" class="hidden">
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3>Alunos Cadastrados</h3>
                    <div style="display:flex; gap:10px;">
                        <button class="btn-secondary" onclick="openImportModal()">Importar Excel (CSV)</button>
                        <button class="btn-primary" onclick="openRegistrationModal()">+ Cadastrar Aluno</button>
                    </div>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th style="text-align:left">Nome</th>
                            <th>Matrícula</th>
                            <th>Turma</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody id="student-table-body"></tbody>
                </table>
            </div>
        </section>

        <!-- Seção: Turmas -->
        <section id="sec-groups" class="hidden">
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3>Gestão de Turmas</h3>
                    <button class="btn-primary" onclick="addGroupPrompt()">+ Nova Turma</button>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1rem;" id="groups-list">
                    <!-- Turmas renderizadas pelo JS -->
                </div>
            </div>
        </section>
    </main>

    </div>

    <!-- Modal: Iniciar Aula -->
    <div id="modal-start-class" class="modal-overlay">
        <div class="modal-content" style="max-width: 400px;">
            <h2>Iniciar Aula</h2>
            <form id="start-class-form" onsubmit="event.preventDefault(); confirmStartClass();">
                <div class="form-group">
                    <label for="start-class-name">Nome da Aula</label>
                    <input type="text" id="start-class-name" placeholder="Ex: Matemática - Álgebra" required>
                </div>
                <div class="form-group">
                    <label for="start-class-group">Selecione a Turma</label>
                    <select id="start-class-group" required style="width:100%; padding:0.8rem; border-radius:6px; border:1px solid var(--gray);">
                        <!-- Opções carregadas pelo JS -->
                    </select>
                </div>
                <div style="display: flex; gap: 10px; margin-top: 1rem;">
                    <button type="submit" class="btn-primary" style="flex: 1;">Iniciar</button>
                    <button type="button" class="btn-secondary" onclick="closeModal('modal-start-class')">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Importação CSV -->
    <div id="modal-import" class="modal-overlay">
        <div class="modal-content" style="max-width: 450px;">
            <h2>Importar Alunos (CSV)</h2>
            <p style="font-size:0.85rem; color:#666; margin-bottom: 1rem;">
                Selecione o arquivo CSV (Excel) para cadastro em lote. <br>
                <a href="exemplo_alunos.csv" download style="color:var(--primary); font-weight:bold;">Baixar CSV de exemplo</a>
            </p>
            <form id="import-form" onsubmit="event.preventDefault(); doImportCSV();">
                <div class="form-group">
                    <label for="import-file">Arquivo CSV (separado por ponto e vírgula)</label>
                    <input type="file" id="import-file" accept=".csv" required>
                </div>
                <div class="form-group">
                    <label for="import-turma">Turma Destino (Opcional)</label>
                    <select id="import-turma" style="width:100%; padding:0.8rem; border-radius:10px; border:1px solid #ddd;">
                        <!-- Opções carregadas pelo JS -->
                    </select>
                </div>
                <div style="display: flex; gap: 10px; margin-top: 1.5rem;">
                    <button type="submit" class="btn-primary" style="flex: 1;">Importar Agora</button>
                    <button type="button" class="btn-secondary" onclick="closeModal('modal-import')">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Adicionar Turma -->
    <div id="modal-add-group" class="modal-overlay">
        <div class="modal-content" style="max-width: 400px;">
            <h2>Nova Turma</h2>
            <form id="add-group-form" onsubmit="event.preventDefault(); confirmAddGroup();">
                <div class="form-group">
                    <label for="new-group-name">Nome da Turma</label>
                    <input type="text" id="new-group-name" placeholder="Ex: Engenharia de Software 2024" required>
                </div>
                <div style="display: flex; gap: 10px; margin-top: 1.5rem;">
                    <button type="submit" class="btn-primary" style="flex: 1;">Criar Turma</button>
                    <button type="button" class="btn-secondary" onclick="closeModal('modal-add-group')">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Cadastro de Aluno -->
    <div id="modal-register" class="modal-overlay">
        <div class="modal-content" style="max-width: 500px;">
            <h2>Cadastro Biométrico</h2>
            <p style="font-size:0.85rem; color:#666; margin-bottom: 1rem;">
                Posicione o rosto do aluno na câmera para capturar a biometria facial.
            </p>

            <div class="camera-box" id="reg-camera-box">
                <video id="video-register" autoplay muted playsinline></video>
                <canvas id="overlay-register"></canvas>
                <div id="reg-camera-status" style="position:absolute; top:10px; left:10px; background:rgba(0,0,0,0.6); color:#fff; padding:4px 8px; border-radius:4px; font-size:0.8rem; z-index:10;">
                    Iniciando câmera...
                </div>
            </div>

            <form id="registration-form" onsubmit="event.preventDefault(); saveRegistration();">
                <div class="form-group">
                    <label for="reg-name">Nome Completo</label>
                    <input type="text" id="reg-name" placeholder="Ex: João da Silva" required>
                </div>
                <div class="form-group">
                    <label for="reg-matricula">Matrícula</label>
                    <input type="text" id="reg-matricula" placeholder="Ex: 20231001" required>
                </div>

                <input type="hidden" id="reg-descriptor">

                <div style="display: flex; gap: 10px; margin-top: 1rem;">
                    <button type="submit" id="btn-save-reg" class="btn-primary" style="flex: 1;" disabled>Aguardando Rosto...</button>
                    <button type="button" class="btn-secondary" onclick="closeRegistrationModal()">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Confirmação Geral -->
    <div id="modal-confirm" class="modal-overlay" style="z-index: 2100;">
        <div class="modal-content" style="max-width: 400px; text-align: center;">
            <h2 id="confirm-title">Confirmação</h2>
            <p id="confirm-message" style="margin: 1.5rem 0; color: #64748b;"></p>
            <div style="display: flex; gap: 10px;">
                <button id="btn-confirm-yes" class="btn-primary" style="flex: 1; background: var(--error);">Sim, Confirmar</button>
                <button type="button" class="btn-secondary" style="flex: 1;" onclick="closeModal('modal-confirm')">Cancelar</button>
            </div>
        </div>
    </div>

    <div id="toast-container"></div>

    <script src="assets/js/app.js?v=<?php echo time(); ?>"></script>
    <script src="assets/js/professor-register.js?v=<?php echo time(); ?>"></script>
</body>
</html>
