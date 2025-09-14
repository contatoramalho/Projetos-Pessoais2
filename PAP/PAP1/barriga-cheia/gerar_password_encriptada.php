<?php
// Script para gerar passwords encriptadas
// Usar este script para gerar o hash SHA2 de uma password

$password = 'barrigacheia5'; // Substitui pela password que queres encriptar
$hash = hash('sha256', $password);

echo "Password original: " . $password . "\n";
echo "Password encriptada (SHA2): " . $hash . "\n";

// Para usar no SQL:
echo "\nComando SQL:\n";
echo "UPDATE utilizadores SET senha = '" . $hash . "' WHERE email = 'barrigacheia5@gmail.com';\n";

// Para testar outras passwords:
$passwords = [
    'funcionario1',
    'funcionario2', 
    'cliente1',
    'cliente2'
];

echo "\nOutras passwords encriptadas:\n";
foreach ($passwords as $pwd) {
    $hash_pwd = hash('sha256', $pwd);
    echo $pwd . " -> " . $hash_pwd . "\n";
}
?> 