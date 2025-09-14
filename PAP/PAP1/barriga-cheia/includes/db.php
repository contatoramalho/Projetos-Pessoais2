<?php
// Conexão com o banco de dados usando mysqli orientado a objetos
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Erro na conexão com o banco de dados: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// Funções de banco de dados
function getReservas($filtro = '') {
    global $conn;
    $sql = "SELECT * FROM reservas";
    if ($filtro) {
        $sql .= " WHERE estado = ?";
    }
    $sql .= " ORDER BY data, hora";
    $stmt = $conn->prepare($sql);
    if ($filtro) {
        $stmt->bind_param('s', $filtro);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

function getMesas() {
    global $conn;
    $result = $conn->query("SELECT * FROM mesas ORDER BY numero");
    return $result->fetch_all(MYSQLI_ASSOC);
}

function getUtilizadores() {
    global $conn;
    $result = $conn->query("SELECT * FROM utilizadores WHERE tipo = 'Admin'");
    return $result->fetch_all(MYSQLI_ASSOC);
}

function getMenus() {
    global $conn;
    $result = $conn->query("SELECT m.*, c.nome as categoria FROM Menus m JOIN categorias_Menus c ON m.id_categoria = c.id_categoria");
    return $result->fetch_all(MYSQLI_ASSOC);
}

function getCategoriasMenus() {
    global $conn;
    $result = $conn->query("SELECT * FROM categorias_menus");
    return $result->fetch_all(MYSQLI_ASSOC);
}
?>