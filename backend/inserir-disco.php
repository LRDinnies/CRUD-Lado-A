<?php
// CREATE (POST) - recebe um disco em JSON e cadastra no banco

// ---------- Cabeçalhos ----------
header("Access-Control-Allow-Origin: *");              // libera o acesso vindo do site (outra porta)
header("Access-Control-Allow-Headers: *");             // aceita o cabeçalho Content-Type: application/json
header("Access-Control-Allow-Methods: POST, OPTIONS"); // métodos aceitos por este arquivo
header("Content-Type: application/json");              // a resposta será JSON

// ---------- Preflight ----------
// O navegador manda um OPTIONS antes do POST com JSON; respondemos OK e paramos aqui
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ---------- Dados de conexão ----------
$host  = "localhost";
$banco = "lado_a";
$user  = "lado_a";    // usuário criado no lado_a.sql só para o projeto
$senha = "vinil123";  // senha desse usuário (definida no lado_a.sql)

// ---------- Lendo o que o JavaScript enviou ----------
// php://input é o corpo da requisição (o JSON do fetch).
// json_decode(..., true) transforma esse JSON em um array do PHP.
$body = json_decode(file_get_contents("php://input"), true);

// ---------- Validação ----------
// empty() é verdadeiro se o campo não veio ou veio vazio
if (empty($body["album"]) || empty($body["artista"]) || empty($body["ano"])) {
    http_response_code(400); // 400 = requisição inválida (erro de quem enviou)
    echo json_encode(["erro" => "Preencha álbum, artista e ano."]);
    exit;                    // para aqui, sem tocar no banco
}

try {
    // Conecta no banco e liga o modo de exceção
    $pdo = new PDO("mysql:host=$host;dbname=$banco;charset=utf8mb4", $user, $senha);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Prepared statement: o SQL tem só os "?", os valores vêm separados no execute.
    // Assim o que o usuário digita nunca vira parte do comando (evita SQL injection).
    // O id não aparece porque o AUTO_INCREMENT gera; o ativo já começa 1 por padrão.
    $sql = $pdo->prepare("INSERT INTO discos (album, artista, ano, capa) VALUES (?, ?, ?, ?)");

    // Executa o INSERT trocando cada "?" pelo valor, na mesma ordem
    $sql->execute([
        $body["album"],
        $body["artista"],
        $body["ano"],
        $body["capa"] ?? ""   // ?? "" = se a capa não veio, grava texto vazio
    ]);

    // Resposta de sucesso para o JavaScript
    echo json_encode(["sucesso" => "Disco cadastrado!"]);

} catch (PDOException $e) {
    // Erro no banco: status 500 e mensagem genérica
    http_response_code(500);
    echo json_encode(["erro" => "Erro ao cadastrar o disco."]);
}
?>
