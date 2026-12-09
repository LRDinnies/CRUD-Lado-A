<?php
// READ (GET) - devolve em JSON a lista de discos ativos

// ---------- Cabeçalhos ----------
// Permite que qualquer origem (o site na porta 5500) acesse este PHP (porta 8000)
header("Access-Control-Allow-Origin: *");
// Permite qualquer cabeçalho na requisição (ex.: Content-Type)
header("Access-Control-Allow-Headers: *");
// Métodos aceitos por este arquivo
header("Access-Control-Allow-Methods: GET, OPTIONS");
// Avisa que a resposta será JSON
header("Content-Type: application/json");

// ---------- Preflight ----------
// Antes de algumas requisições, o navegador manda um OPTIONS perguntando se pode.
// Respondemos 200 (OK) e encerramos o script com exit, sem tocar no banco.
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ---------- Dados de conexão ----------
$host  = "localhost"; // onde o MySQL está rodando
$banco = "lado_a";    // nome do banco
$user  = "lado_a";    // usuário criado no lado_a.sql só para o projeto
$senha = "vinil123";  // senha desse usuário (definida no lado_a.sql)

try {
    // Cria a conexão com o MySQL usando PDO (charset utf8mb4 para acentos e emojis)
    $pdo = new PDO("mysql:host=$host;dbname=$banco;charset=utf8mb4", $user, $senha);
    // Faz o PDO lançar uma exceção quando der erro (cai no catch lá embaixo)
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Prepara o SELECT: só discos ativos (soft delete), ordenados pelo id
    $sql = $pdo->prepare("SELECT id, album, artista, ano, capa FROM discos WHERE ativo = 1 ORDER BY id");
    // Executa a consulta no banco
    $sql->execute();
    // Pega todas as linhas como arrays com o nome das colunas (ex.: ["album" => "Ten"])
    $dados = $sql->fetchAll(PDO::FETCH_ASSOC);

    // Converte o array para JSON e envia para o JavaScript
    echo json_encode($dados);

} catch (PDOException $e) {
    // Se o banco der erro: status 500 e mensagem genérica (sem expor detalhes do banco)
    http_response_code(500);
    echo json_encode(["erro" => "Erro ao buscar os discos."]);
}
?>
