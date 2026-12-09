<?php
// DELETE - recebe o id de um disco e faz SOFT DELETE (marca ativo = 0)

// ---------- Cabeçalhos ----------
header("Access-Control-Allow-Origin: *");                // libera o acesso vindo do site (outra porta)
header("Access-Control-Allow-Headers: *");               // aceita o cabeçalho Content-Type: application/json
header("Access-Control-Allow-Methods: DELETE, OPTIONS"); // métodos aceitos por este arquivo
header("Content-Type: application/json");                // a resposta será JSON

// ---------- Preflight ----------
// DELETE sempre gera um OPTIONS antes; respondemos OK e paramos aqui
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ---------- Dados de conexão ----------
$host  = "localhost";
$banco = "lado_a";
$user  = "lado_a";    // usuário criado no lado_a.sql só para o projeto
$senha = "vinil123";  // senha desse usuário (definida no lado_a.sql)

// Lê o JSON enviado pelo fetch ({"id": 7}) e transforma em array
$body = json_decode(file_get_contents("php://input"), true);

// ---------- Validação ----------
// Sem id não tem o que excluir
if (empty($body["id"])) {
    http_response_code(400); // requisição inválida
    echo json_encode(["erro" => "Id não informado."]);
    exit;
}

try {
    // Conecta no banco e liga o modo de exceção
    $pdo = new PDO("mysql:host=$host;dbname=$banco;charset=utf8mb4", $user, $senha);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Soft delete: em vez de DELETE FROM (que apagaria a linha),
    // um UPDATE que muda ativo para 0. A linha continua no banco,
    // mas some do site porque o GET só lista ativo = 1.
    $sql = $pdo->prepare("UPDATE discos SET ativo = 0 WHERE id = ?");

    // Troca o "?" pelo id recebido e executa
    $sql->execute([$body["id"]]);

    echo json_encode(["sucesso" => "Disco excluído!"]);

} catch (PDOException $e) {
    // Erro no banco: status 500 e mensagem genérica
    http_response_code(500);
    echo json_encode(["erro" => "Erro ao excluir o disco."]);
}
?>
