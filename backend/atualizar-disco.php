<?php
// UPDATE (PUT) - recebe o id e os novos dados de um disco e atualiza no banco

// ---------- Cabeçalhos ----------
header("Access-Control-Allow-Origin: *");             // libera o acesso vindo do site (outra porta)
header("Access-Control-Allow-Headers: *");            // aceita o cabeçalho Content-Type: application/json
header("Access-Control-Allow-Methods: PUT, OPTIONS"); // métodos aceitos por este arquivo
header("Content-Type: application/json");             // a resposta será JSON

// ---------- Preflight ----------
// PUT sempre gera um OPTIONS antes; respondemos OK e paramos aqui
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ---------- Dados de conexão ----------
$host  = "localhost";
$banco = "lado_a";
$user  = "lado_a";    // usuário criado no lado_a.sql só para o projeto
$senha = "vinil123";  // senha desse usuário (definida no lado_a.sql)

// Lê o JSON enviado pelo fetch e transforma em array
$body = json_decode(file_get_contents("php://input"), true);

// ---------- Validação ----------
// Sem o id não dá para saber qual disco atualizar
if (empty($body["id"]) || empty($body["album"]) || empty($body["artista"]) || empty($body["ano"])) {
    http_response_code(400); // requisição inválida
    echo json_encode(["erro" => "Dados incompletos para atualizar."]);
    exit;
}

try {
    // Conecta no banco e liga o modo de exceção
    $pdo = new PDO("mysql:host=$host;dbname=$banco;charset=utf8mb4", $user, $senha);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // UPDATE com prepared statement.
    // SET define os novos valores; WHERE id = ? garante que só esse disco muda.
    $sql = $pdo->prepare("UPDATE discos SET album = ?, artista = ?, ano = ?, capa = ? WHERE id = ?");

    // Os valores seguem a ordem dos "?": album, artista, ano, capa e por último o id
    $sql->execute([
        $body["album"],
        $body["artista"],
        $body["ano"],
        $body["capa"] ?? "",
        $body["id"]
    ]);

    echo json_encode(["sucesso" => "Disco atualizado!"]);

} catch (PDOException $e) {
    // Erro no banco: status 500 e mensagem genérica
    http_response_code(500);
    echo json_encode(["erro" => "Erro ao atualizar o disco."]);
}
?>
