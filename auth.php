<?php
// ============================================================
// AGROCONTROL - Controle de sessão e autenticação
// Incluir no topo de toda página interna do sistema
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/conexao.php";

if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['empresa_id'])) {
    header("Location: login.php");
    exit;
}

// Variáveis disponíveis em toda página que incluir este arquivo
$usuarioId   = $_SESSION['usuario_id'];
$empresaId   = $_SESSION['empresa_id'];
$usuarioNome = $_SESSION['usuario_nome'];
$usuarioNivel = $_SESSION['usuario_nivel']; // 'proprietario' ou 'funcionario'
$empresaNome = $_SESSION['empresa_nome'];

// Bloqueia páginas restritas ao proprietário
function exigirProprietario($nivel) {
    if ($nivel !== 'proprietario') {
        header("Location: dashboard.php");
        exit;
    }
}

// Formata valores monetários no padrão brasileiro
function formatarMoeda($valor) {
    return "R$ " . number_format((float)$valor, 2, ',', '.');
}

function formatarData($data) {
    if (empty($data)) return "-";
    $ts = strtotime($data);
    return date("d/m/Y", $ts);
}
