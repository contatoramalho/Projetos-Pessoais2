-- Script para encriptar todas as passwords na base de dados
-- Usar SHA2 para encriptação segura

-- Primeiro, vamos ver as passwords atuais (opcional - para verificar)
SELECT id_utilizador, nome, email, senha FROM utilizadores;

-- Agora vamos encriptar todas as passwords usando SHA2
-- Substitui 'password123' pela password real que queres usar para cada utilizador

-- Para o administrador principal (barrigacheia5@gmail.com)
UPDATE utilizadores 
SET senha = SHA2('barrigacheia5', 256) 
WHERE email = 'barrigacheia5@gmail.com';

-- Para funcionários (substitui 'password123' pela password real de cada um)
-- Exemplo para funcionários existentes:
UPDATE utilizadores 
SET senha = SHA2('password123', 256) 
WHERE tipo = 'Funcionario';

-- Para clientes (substitui 'password123' pela password real de cada um)
-- Exemplo para clientes existentes:
UPDATE utilizadores 
SET senha = SHA2('password123', 256) 
WHERE tipo = 'Cliente';

-- Verificar se as passwords foram encriptadas
SELECT id_utilizador, nome, email, tipo, LEFT(senha, 10) as senha_encriptada FROM utilizadores;

-- NOTA: Depois de executar este script, precisas de atualizar o login_novo.php
-- para usar SHA2 em vez de password_verify 