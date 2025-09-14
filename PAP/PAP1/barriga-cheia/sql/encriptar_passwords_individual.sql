-- Script para encriptar passwords individuais
-- Usar SHA2 para encriptação segura

-- 1. Ver passwords atuais (para verificar)
SELECT id_utilizador, nome, email, tipo, senha FROM utilizadores;

-- 2. Encriptar password do administrador
UPDATE utilizadores 
SET senha = SHA2('barrigacheia5', 256) 
WHERE email = 'barrigacheia5@gmail.com';

-- 3. Encriptar passwords de funcionários específicos
-- Substitui 'funcionario1' pela password real do funcionário 1
UPDATE utilizadores 
SET senha = SHA2('funcionario1', 256) 
WHERE id_utilizador = 2; -- Substitui pelo ID correto

-- Substitui 'funcionario2' pela password real do funcionário 2
UPDATE utilizadores 
SET senha = SHA2('funcionario2', 256) 
WHERE id_utilizador = 3; -- Substitui pelo ID correto

-- 4. Encriptar passwords de clientes específicos
-- Substitui 'cliente1' pela password real do cliente 1
UPDATE utilizadores 
SET senha = SHA2('cliente1', 256) 
WHERE id_utilizador = 4; -- Substitui pelo ID correto

-- 5. Verificar se as passwords foram encriptadas
SELECT id_utilizador, nome, email, tipo, LEFT(senha, 10) as senha_encriptada FROM utilizadores;

-- 6. Para criar um novo utilizador com password encriptada:
-- INSERT INTO utilizadores (nome, email, telefone, Morada, senha, tipo) 
-- VALUES ('Nome do Utilizador', 'email@exemplo.com', '123456789', 'Morada', SHA2('password123', 256), 'Funcionario'); 