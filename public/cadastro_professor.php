<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (isset($_SESSION['professor'])) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro de Professor — Carômetro</title>
    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body>

<div class="login-card" style="margin-top: 40px; margin-bottom: 40px;">
    <div class="login-header">
        <div class="login-logo">
            <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke-width="1.8"
                 stroke-linecap="round" stroke-linejoin="round">
                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                <circle cx="12" cy="13" r="4"/>
            </svg>
        </div>
        <h1>Cadastro de Professor</h1>
        <p>Preencha os dados para criar sua conta</p>
    </div>

    <div id="register-error" style="display: none; background: #fee2e2; color: #b91c1c; padding: 12px; border-radius: 6px; font-size: 14px; margin-bottom: 16px; border: 1px solid #f87171;"></div>
    <div id="register-success" style="display: none; background: #dcfce3; color: #166534; padding: 12px; border-radius: 6px; font-size: 14px; margin-bottom: 16px; border: 1px solid #86efac;"></div>

    <form id="register-form" onsubmit="handleRegister(event)">
        <div class="form-group">
            <label for="nome">Nome Completo</label>
            <div class="input-wrap">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
                <input type="text" id="nome" placeholder="Seu nome completo" required>
            </div>
        </div>

        <div class="form-group">
            <label for="email">E-mail</label>
            <div class="input-wrap">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                    <polyline points="22,6 12,13 2,6"/>
                </svg>
                <input type="email" id="email" placeholder="professor@escola.com" required>
            </div>
        </div>

        <div class="form-group">
            <label for="senha">Senha</label>
            <div class="input-wrap">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
                <input type="password" id="senha" placeholder="••••••••" required minlength="6">
            </div>
        </div>

        <div class="form-group">
            <label for="turma">Turma Principal</label>
            <div class="input-wrap">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
                <input type="text" id="turma" placeholder="Ex: Informática" required>
            </div>
        </div>

        <button type="submit" class="btn-login" id="btn-register">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="8.5" cy="7" r="4"></circle>
                <line x1="20" y1="8" x2="20" y2="14"></line>
                <line x1="23" y1="11" x2="17" y2="11"></line>
            </svg>
            Cadastrar Conta
        </button>
    </form>

    <div class="login-footer" style="margin-top: 24px;">
        <p style="margin-bottom: 12px; font-size: 14px; color: #555;">
            Já possui uma conta? <a href="login.php" style="color: #2563eb; font-weight: 600; text-decoration: none;">Faça Login</a>
        </p>
        <span style="font-size: 12px; color: #9ca3af;">Sistema de Presença por Reconhecimento Facial &nbsp;·&nbsp; Carômetro</span>
    </div>
</div>

<script>
async function handleRegister(e) {
    e.preventDefault();
    const btn     = document.getElementById('btn-register');
    const error   = document.getElementById('register-error');
    const success = document.getElementById('register-success');

    btn.classList.add('loading');
    btn.textContent = 'Enviando...';
    error.style.display = 'none';
    success.style.display = 'none';

    try {
        const res = await fetch('api.php?action=register_professor', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                nome: document.getElementById('nome').value.trim(),
                email: document.getElementById('email').value.trim(),
                senha: document.getElementById('senha').value,
                turma: document.getElementById('turma').value.trim()
            })
        });
        const data = await res.json();

        if (data.success) {
            success.textContent = data.message;
            success.style.display = 'block';
            document.getElementById('register-form').reset();
            setTimeout(() => {
                window.location.href = 'login.php';
            }, 2000);
        } else {
            error.textContent   = data.message || 'Erro ao cadastrar.';
            error.style.display = 'block';
            resetBtn();
        }
    } catch (err) {
        error.textContent   = 'Erro de conexão com o servidor.';
        error.style.display = 'block';
        resetBtn();
    }

    function resetBtn() {
        btn.classList.remove('loading');
        btn.innerHTML = `
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="8.5" cy="7" r="4"></circle>
                <line x1="20" y1="8" x2="20" y2="14"></line>
                <line x1="23" y1="11" x2="17" y2="11"></line>
            </svg>
            Cadastrar Conta`;
    }
}
</script>
</body>
</html>
