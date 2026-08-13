<?php
// ============================================================
// AGROCONTROL - Conexão com o banco de dados
// Ajuste as constantes abaixo conforme os dados do seu servidor
// ============================================================

$DB_HOST = "localhost";
$DB_USUARIO = "root";
$DB_SENHA = "";
$DB_NOME = "agrocontrol";

$conexao = new mysqli($DB_HOST, $DB_USUARIO, $DB_SENHA, $DB_NOME);

if ($conexao->connect_error) {
    die("Erro ao conectar ao banco de dados: " . $conexao->connect_error);
}

$conexao->set_charset("utf8mb4");
