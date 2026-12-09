-- =====================================================
-- Banco de dados do projeto "Lado A" - Coleção de Vinis
-- Pode rodar quantas vezes quiser: ele sempre recria a tabela do zero.
-- =====================================================

-- Cria o banco (se ainda não existir) com suporte a acentos e emojis
CREATE DATABASE IF NOT EXISTS lado_a
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

-- Diz ao MySQL que os próximos comandos são nesse banco
USE lado_a;

-- Apaga a tabela antiga, se existir (reseta tudo, inclusive os ids)
DROP TABLE IF EXISTS discos;

-- Cria a tabela dos discos
CREATE TABLE discos (
  id      INT AUTO_INCREMENT PRIMARY KEY,   -- número único de cada disco, gerado pelo banco
  album   VARCHAR(150) NOT NULL,            -- nome do álbum (obrigatório, até 150 letras)
  artista VARCHAR(150) NOT NULL,            -- nome do artista/banda (obrigatório)
  ano     INT          NOT NULL,            -- ano de lançamento (obrigatório)
  capa    VARCHAR(255),                     -- caminho ou URL da imagem da capa (opcional)
  ativo   TINYINT(1)   NOT NULL DEFAULT 1   -- soft delete: 1 = ativo, 0 = excluído
);

-- Discos iniciais da coleção (id e ativo são preenchidos sozinhos)
INSERT INTO discos (album, artista, ano, capa) VALUES
  ('By the Way',                     'Red Hot Chili Peppers', 2002, 'img/by-the-way.png'),
  ('American Idiot',                 'Green Day',             2004, 'img/american-idiot.png'),
  ('Let Go',                         'Avril Lavigne',         2002, 'img/let-go.png'),
  ('Ten',                            'Pearl Jam',             1991, 'img/ten.png'),
  ('Jar of Flies',                   'Alice in Chains',       1994, 'img/jar-of-flies.png'),
  ('Three Cheers for Sweet Revenge', 'My Chemical Romance',   2004, 'img/three-cheers.png');

-- Usuário só para o projeto (acesso apenas ao banco lado_a).
-- Os arquivos PHP conectam com esse usuário, então não é preciso usar o root.
CREATE USER IF NOT EXISTS 'lado_a'@'localhost' IDENTIFIED BY 'vinil123';
GRANT ALL PRIVILEGES ON lado_a.* TO 'lado_a'@'localhost';
FLUSH PRIVILEGES;
