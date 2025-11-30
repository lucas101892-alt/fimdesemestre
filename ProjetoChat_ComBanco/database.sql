CREATE DATABASE IF NOT EXISTS chat_faculdade;
USE chat_faculdade;

CREATE TABLE IF NOT EXISTS mensagem (
    id INT AUTO_INCREMENT PRIMARY KEY,
    remetente_id INT NOT NULL,
    destinatario_id INT NOT NULL,
    conteudo TEXT NOT NULL,
    data_envio TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_edicao TIMESTAMP NULL,
    excluida TINYINT DEFAULT 0
);

CREATE TABLE IF NOT EXISTS usuario (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL
);

INSERT INTO usuario (nome) VALUES 
('João'),
('Maria'),
('Carlos');
