/**
 * Lógica Central — Painel do Professor (Carômetro Monolito)
 */

let activeSessionId = null, classStartTime = null, attendanceInterval = null, timerInterval = null;

document.addEventListener('DOMContentLoaded', () => {
    // Relógio
    setInterval(() => {
        const el = document.getElementById('clock');
        if (el) el.innerText = new Date().toLocaleTimeString('pt-BR');
    }, 1000);

    loadStudents();
    loadGroups();
    checkActiveSession();
});

// ── API Helper ───────────────────────────────────────────────
async function apiFetch(action, options = {}) {
    try {
        const res = await fetch(`api.php?action=${action}`, options);
        return await res.json();
    } catch (e) { return { success: false, message: 'Erro na API' }; }
}

// ── Navegação SPA ────────────────────────────────────────────
function showSection(id) {
    document.querySelectorAll('section').forEach(s => s.classList.toggle('hidden', s.id !== `sec-${id}`));
    document.querySelectorAll('.nav-links li').forEach(l => l.classList.toggle('active', l.getAttribute('onclick')?.includes(`'${id}'`)));
    const titles = { chamada: 'Chamada', students: 'Alunos', groups: 'Turmas' };
    document.getElementById('page-title').innerText = titles[id] || '';
    if (id === 'chamada' && activeSessionId) loadAttendance();
    if (id === 'groups') loadGroups();
}

function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }

/**
 * Substitui o confirm() nativo por um modal estilizado
 */
function customConfirm(title, message) {
    return new Promise((resolve) => {
        document.getElementById('confirm-title').innerText = title;
        document.getElementById('confirm-message').innerText = message;
        openModal('modal-confirm');
        
        const btnYes = document.getElementById('btn-confirm-yes');
        const newBtnYes = btnYes.cloneNode(true);
        btnYes.parentNode.replaceChild(newBtnYes, btnYes);
        
        newBtnYes.onclick = () => {
            closeModal('modal-confirm');
            resolve(true);
        };
    });
}

// ── Iniciar / Encerrar Aula ──────────────────────────────────
async function checkActiveSession() {
    const data = await apiFetch('get_active_session');
    if (data.active) setActiveSession(data.session.id, new Date(data.session.data_aula + ' ' + data.session.hora_inicio));
}

async function toggleClass() { activeSessionId ? await endClass() : await startClass(); }

async function startClass() {
    openModal('modal-start-class');
    const select = document.getElementById('start-class-group');
    const data = await apiFetch('list_groups');
    if (Array.isArray(data)) {
        select.innerHTML = data.map(g => `<option value="${g.nome}">${g.nome}</option>`).join('');
    }
}

async function confirmStartClass() {
    const nome = document.getElementById('start-class-name').value;
    const turma = document.getElementById('start-class-group').value;

    if (!nome) return showToast("Nome obrigatório!", 'error');

    const data = await apiFetch('start_class', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ nome_aula: nome, turma: turma })
    });

    if (data.success) {
        showToast(data.message);
        setActiveSession(data.session_id, new Date());
        closeModal('modal-start-class');
        showSection('chamada');
    } else {
        showToast(data.message, 'error');
    }
}

async function endClass() {
    if (await customConfirm("Encerrar Aula", "Deseja realmente encerrar esta aula agora?")) {
        const data = await apiFetch('end_class', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ session_id: activeSessionId })
        });
        if (data.success) {
            showToast('Aula encerrada!');
            clearActiveSession();
        }
    }
}

function setActiveSession(id, start) {
    activeSessionId = id;
    classStartTime = start;

    const btn = document.getElementById('btn-start-class');
    if (btn) {
        btn.classList.add('active');
        btn.innerHTML = `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg> Encerrar`;
    }

    const card = document.getElementById('active-class-card');
    if (card) card.style.display = 'block';

    clearInterval(timerInterval);
    timerInterval = setInterval(() => {
        const diff = Math.floor((Date.now() - classStartTime.getTime()) / 1000);
        const el = document.getElementById('class-timer');
        if (el) el.textContent = `${String(Math.floor(diff / 60)).padStart(2, '0')}:${String(diff % 60).padStart(2, '0')}`;
    }, 1000);

    loadAttendance();
    clearInterval(attendanceInterval);
    attendanceInterval = setInterval(() => activeSessionId && loadAttendance(), 3000);
}

function clearActiveSession() {
    activeSessionId = null;
    classStartTime = null;
    clearInterval(timerInterval);
    clearInterval(attendanceInterval);

    const btn = document.getElementById('btn-start-class');
    if (btn) {
        btn.classList.remove('active');
        btn.innerHTML = `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/></svg> Iniciar Aula`;
    }

    const card = document.getElementById('active-class-card');
    if (card) card.style.display = 'none';

    const wrap = document.getElementById('chamada-table-wrap');
    if (wrap) wrap.style.display = 'none';

    const empty = document.getElementById('chamada-empty');
    if (empty) empty.style.display = 'block';
}

// ── Chamada de Presença (com toggle manual) ──────────────────
async function loadAttendance() {
    if (!activeSessionId) return;

    const data = await apiFetch(`get_attendance&session_id=${activeSessionId}`);
    if (!data.success) return;

    const wrap  = document.getElementById('chamada-table-wrap');
    const empty = document.getElementById('chamada-empty');
    const tbody = document.getElementById('chamada-tbody');
    const badge = document.getElementById('nav-chamada-badge');

    if (!data.attendance || data.attendance.length === 0) {
        if (wrap) wrap.style.display = 'none';
        if (empty) empty.style.display = 'block';
        if (badge) badge.classList.add('hidden');
        return;
    }

    if (empty) empty.style.display = 'none';
    if (wrap) wrap.style.display = 'block';

    const presentes = data.attendance.filter(r => r.status === 'presente' || r.status === 'atrasado').length;
    const total = data.attendance.length;

    if (badge) {
        badge.textContent = `${presentes}/${total}`;
        badge.classList.remove('hidden');
    }

    const subtitle = document.getElementById('chamada-subtitle');
    if (subtitle) subtitle.textContent = `${presentes}/${total} presentes`;

    if (tbody) {
        tbody.innerHTML = data.attendance.map(r => {
            const badgeClass = r.status === 'presente' ? 'presente' : r.status === 'falta' ? 'falta' : r.status === 'atrasado' ? 'atrasado' : 'na';
            const badgeIcon  = r.status === 'presente' ? '✓' : r.status === 'falta' ? '✗' : r.status === 'atrasado' ? '⏰' : '—';
            const badgeText  = r.status === 'N/A' ? 'N/A' : (r.status.charAt(0).toUpperCase() + r.status.slice(1));

            return `<tr>
                <td style="font-weight:600;">${r.nome}</td>
                <td style="color:#888;">${r.matricula}</td>
                <td style="text-align:center;">
                    <span class="attendance-badge ${badgeClass}">${badgeIcon} ${badgeText}</span>
                </td>
                <td style="text-align:center;">${r.horario_entrada || '—'}</td>
                <td style="text-align:center;">
                    <div style="display:flex; gap:4px; justify-content:center;">
                        <button class="btn-action btn-presente" onclick="toggleStatus(${r.student_id}, 'presente')" title="Marcar Presença" ${r.status === 'presente' ? 'disabled' : ''}>✓</button>
                        <button class="btn-action btn-atrasado" onclick="toggleStatus(${r.student_id}, 'atrasado')" title="Marcar Atraso" ${r.status === 'atrasado' ? 'disabled' : ''}>⏰</button>
                        <button class="btn-action btn-absence" onclick="toggleStatus(${r.student_id}, 'falta')" title="Marcar Falta" ${r.status === 'falta' ? 'disabled' : ''}>✗</button>
                        <button class="btn-action btn-na" onclick="toggleStatus(${r.student_id}, 'N/A')" title="Resetar para N/A" ${r.status === 'N/A' ? 'disabled' : ''}>—</button>
                    </div>
                </td>
            </tr>`;
        }).join('');
    }
}

async function toggleStatus(studentId, newStatus) {
    const data = await apiFetch('toggle_status', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ session_id: activeSessionId, student_id: studentId, status: newStatus })
    });
    if (data.success) {
        loadAttendance();
    } else {
        showToast(data.message, 'error');
    }
}

// ── Logout ───────────────────────────────────────────────────
async function doLogout() {
    if (await customConfirm("Sair do Sistema", "Deseja realmente encerrar sua sessão?")) {
        await apiFetch('logout');
        window.location.href = 'login.php';
    }
}

// ── Toast ────────────────────────────────────────────────────
function showToast(msg, type = 'success') {
    const container = document.getElementById('toast-container');
    if (!container) return;
    const t = document.createElement('div');
    t.className = 'toast';
    t.innerText = msg;
    t.style.borderLeft = `5px solid ${type === 'error' ? '#dc3545' : '#28a745'}`;
    container.appendChild(t);
    setTimeout(() => { t.style.opacity = '0'; setTimeout(() => t.remove(), 500); }, 3000);
}

// ── Listagem de Alunos ───────────────────────────────────────
async function loadStudents() {
    const data = await apiFetch('list_students');
    const tbody = document.getElementById('student-table-body');
    if (tbody && Array.isArray(data)) {
        tbody.innerHTML = data.map(s => `<tr>
            <td style="text-align:center;color:#888;">${s.id}</td>
            <td>${s.nome}</td>
            <td style="text-align:center;">${s.matricula}</td>
            <td style="text-align:center;"><span class="attendance-badge na">${s.turma}</span></td>
            <td style="text-align:center;">
                <button class="btn-action btn-delete" onclick="deleteStudent(${s.id}, '${s.nome.replace(/'/g, "\\'")}')">Excluir</button>
            </td>
        </tr>`).join('');
    }
}

async function deleteStudent(id, name) {
    if (await customConfirm("Excluir Aluno", `Tem certeza que deseja remover ${name}?`)) {
        const data = await apiFetch(`delete_student&id=${id}`);
        if (data.success) { showToast('Aluno removido!'); loadStudents(); }
        else showToast(data.message || 'Erro ao excluir.', 'error');
    }
}

async function deleteGroup(id, name) {
    if (await customConfirm("Excluir Turma", `Tem certeza que deseja remover a turma "${name}"? Todos os vínculos serão perdidos.`)) {
        const data = await apiFetch(`delete_group&id=${id}`);
        if (data.success) { showToast('Turma removida!'); loadGroups(); }
        else showToast(data.message || 'Erro ao excluir.', 'error');
    }
}

// ── Gestão de Turmas ─────────────────────────────────────────
async function loadGroups() {
    const data = await apiFetch('list_groups');
    const list = document.getElementById('groups-list');
    if (list && Array.isArray(data)) {
        list.innerHTML = data.map(g => `
            <div class="card" style="margin-bottom:0; padding:1.5rem; text-align:center; border: 1px solid #eee; position:relative;">
                <div style="font-weight:bold; font-size:1.2rem; color:var(--primary);">${g.nome}</div>
                <div style="font-size:0.75rem; color:#999; margin-top:5px; margin-bottom:1rem;">ID: ${g.id}</div>
                <button class="btn-action btn-delete" onclick="deleteGroup(${g.id}, '${g.nome.replace(/'/g, "\\'")}')" style="width:100%;">Excluir Turma</button>
            </div>
        `).join('');
    }
}

function addGroupPrompt() {
    openModal('modal-add-group');
    document.getElementById('new-group-name').value = '';
}

async function confirmAddGroup() {
    const nome = document.getElementById('new-group-name').value;
    if (!nome) return;
    
    const btn = document.querySelector('#add-group-form button[type="submit"]');
    btn.disabled = true; btn.innerText = "Criando...";

    const data = await apiFetch('add_group', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ nome })
    });

    btn.disabled = false; btn.innerText = "Criar Turma";
    
    if (data.success) { 
        showToast(data.message); 
        loadGroups(); 
        closeModal('modal-add-group');
    } else {
        showToast(data.message, 'error');
    }
}

// ── Importação XML ──────────────────────────────────────────
async function openImportModal() {
    openModal('modal-import');
    const select = document.getElementById('import-turma');
    const data = await apiFetch('list_groups');
    if (Array.isArray(data)) {
        select.innerHTML = '<option value="">Usar turma do XML</option>' + data.map(g => `<option value="${g.nome}">${g.nome}</option>`).join('');
    }
}

async function doImportCSV() {
    const fileInput = document.getElementById('import-file');
    const turma = document.getElementById('import-turma').value;
    if (fileInput.files.length === 0) return showToast("Selecione um arquivo CSV!", 'error');

    const formData = new FormData();
    formData.append('file', fileInput.files[0]);
    formData.append('turma', turma);

    const btn = document.querySelector('#import-form button[type="submit"]');
    const originalText = btn.innerText;
    btn.disabled = true; btn.innerText = "Processando...";

    try {
        const res = await fetch('api.php?action=import_students_csv', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if (data.success) {
            showToast(data.message);
            if (data.errors && data.errors.length > 0) {
                console.warn("Avisos na importação:", data.errors);
            }
            loadStudents();
            closeModal('modal-import');
        } else {
            showToast(data.message, 'error');
        }
    } catch (e) {
        showToast("Falha na conexão.", 'error');
    } finally {
        btn.disabled = false; btn.innerText = originalText;
    }
}
