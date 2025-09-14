-- Adicionar colunas de posição à tabela Mesas
ALTER TABLE Mesas
ADD COLUMN posicao_x INT DEFAULT 0,
ADD COLUMN posicao_y INT DEFAULT 0;

-- Atualizar posições das mesas (exemplo de layout)
UPDATE Mesas SET posicao_x = 50, posicao_y = 50 WHERE numero = 1;
UPDATE Mesas SET posicao_x = 150, posicao_y = 50 WHERE numero = 2;
UPDATE Mesas SET posicao_x = 250, posicao_y = 50 WHERE numero = 3;
UPDATE Mesas SET posicao_x = 350, posicao_y = 50 WHERE numero = 4;
UPDATE Mesas SET posicao_x = 450, posicao_y = 50 WHERE numero = 5;

UPDATE Mesas SET posicao_x = 50, posicao_y = 150 WHERE numero = 6;
UPDATE Mesas SET posicao_x = 150, posicao_y = 150 WHERE numero = 7;
UPDATE Mesas SET posicao_x = 250, posicao_y = 150 WHERE numero = 8;
UPDATE Mesas SET posicao_x = 350, posicao_y = 150 WHERE numero = 9;
UPDATE Mesas SET posicao_x = 450, posicao_y = 150 WHERE numero = 10;

UPDATE Mesas SET posicao_x = 50, posicao_y = 250 WHERE numero = 11;
UPDATE Mesas SET posicao_x = 150, posicao_y = 250 WHERE numero = 12;
UPDATE Mesas SET posicao_x = 250, posicao_y = 250 WHERE numero = 13;
UPDATE Mesas SET posicao_x = 350, posicao_y = 250 WHERE numero = 14;
UPDATE Mesas SET posicao_x = 450, posicao_y = 250 WHERE numero = 15; 