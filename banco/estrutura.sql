SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS portaria_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE portaria_demo;

CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(100) NOT NULL UNIQUE,
    nome_completo VARCHAR(150),
    senha VARCHAR(255) NOT NULL,
    tipo VARCHAR(20) NOT NULL,
    primeiro_acesso TINYINT NOT NULL DEFAULT 1
);

CREATE TABLE ocorrencias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    occurrenceDate DATE NOT NULL,
    occurrenceTime TIME NOT NULL,
    location VARCHAR(150) NOT NULL,
    securityOfficer VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    involvedPeople VARCHAR(255),
    involvedVehicles VARCHAR(255),
    actionsTaken TEXT,
    status VARCHAR(30),
    operationalLeadNotified VARCHAR(150)
);

CREATE TABLE portal_acessos_agendamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo_atendimento VARCHAR(20) NOT NULL,
    nome_completo VARCHAR(150) NOT NULL,
    tipo_documento VARCHAR(5) NOT NULL,
    documento VARCHAR(20) NULL,
    data_agendada DATE NOT NULL,
    horario_agendado TIME NOT NULL,
    responsavel VARCHAR(150) NOT NULL,
    observacoes_internas VARCHAR(300) NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'AGUARDANDO',
    cadastrado_por VARCHAR(100),
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    confirmado_por VARCHAR(100) NULL,
    confirmado_em DATETIME NULL,
    INDEX (data_agendada, status)
);

CREATE TABLE portal_acessos_auditoria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    agendamento_id INT NOT NULL,
    usuario VARCHAR(100) NOT NULL,
    campo VARCHAR(50) NOT NULL,
    valor_anterior TEXT NULL,
    valor_novo TEXT NULL,
    alterado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (agendamento_id) REFERENCES portal_acessos_agendamentos(id)
);

CREATE TABLE acesso_pessoas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo VARCHAR(30) NOT NULL,
    nome VARCHAR(150) NOT NULL,
    tipo_documento VARCHAR(5) NOT NULL,
    documento VARCHAR(20) NOT NULL,
    documento_normalizado VARCHAR(20) NOT NULL,
    matricula VARCHAR(50) NULL,
    departamento VARCHAR(100) NULL,
    fornecedor VARCHAR(150) NULL,
    UNIQUE KEY documento_unico (tipo_documento, documento_normalizado),
    INDEX (nome)
);

CREATE TABLE acesso_veiculos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pessoa_id INT NOT NULL,
    tipo VARCHAR(20) NOT NULL,
    marca VARCHAR(100) NOT NULL,
    modelo VARCHAR(100) NOT NULL,
    placa VARCHAR(7) NOT NULL UNIQUE,
    cor VARCHAR(40) NULL,
    FOREIGN KEY (pessoa_id) REFERENCES acesso_pessoas(id)
);

CREATE TABLE acesso_registros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pessoa_id INT NOT NULL,
    veiculo_id INT NULL,
    possui_ajudante VARCHAR(3) NULL,
    entrada_em DATETIME NOT NULL,
    local_entrada VARCHAR(30) NOT NULL,
    usuario_entrada VARCHAR(100) NOT NULL,
    saida_em DATETIME NULL,
    local_saida VARCHAR(30) NULL,
    usuario_saida VARCHAR(100) NULL,
    encerrado_sem_saida_em DATETIME NULL,
    observacao VARCHAR(500) NULL,
    FOREIGN KEY (pessoa_id) REFERENCES acesso_pessoas(id),
    FOREIGN KEY (veiculo_id) REFERENCES acesso_veiculos(id),
    INDEX (entrada_em)
);
