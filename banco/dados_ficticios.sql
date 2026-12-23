-- Dados 100% fictícios. As datas são relativas ao momento em que o arquivo é carregado.
-- Os CPFs têm dígitos verificadores inválidos de propósito.
SET NAMES utf8mb4;
SET time_zone = '-03:00';
USE portaria_demo;

-- Senha de todos os usuários de demonstração: demo1234
INSERT INTO usuarios (usuario, nome_completo, senha, tipo, primeiro_acesso) VALUES
('admin', 'Administrador Demo', '$2y$10$3R7WnUrIuGFefhLcQ.RqzeWBq1T8s20EYzSCC6dRwke8e84lS3CUa', 'admin', 0),
('rh', 'RH Demo', '$2y$10$3R7WnUrIuGFefhLcQ.RqzeWBq1T8s20EYzSCC6dRwke8e84lS3CUa', 'rh', 0),
('portaria', 'Portaria Demo', '$2y$10$3R7WnUrIuGFefhLcQ.RqzeWBq1T8s20EYzSCC6dRwke8e84lS3CUa', 'seguranca', 0);

INSERT INTO ocorrencias (occurrenceDate, occurrenceTime, location, securityOfficer, description, involvedPeople, involvedVehicles, actionsTaken, status, operationalLeadNotified) VALUES
(CURDATE() - INTERVAL 6 DAY, '07:40', 'Portão principal', 'portaria', 'Cancela não fechou após a passagem do veículo.', '', 'Caminhão de entrega', 'Manutenção acionada.', 'Resolvido', 'Líder A'),
(CURDATE() - INTERVAL 4 DAY, '13:15', 'Doca 2', 'portaria', 'Entrega recebida fora do horário combinado.', 'Motorista terceirizado', 'Van branca', 'Entrada liberada com autorização.', 'Registrado', 'Líder B'),
(CURDATE() - INTERVAL 2 DAY, '18:05', 'Estacionamento', 'portaria', 'Farol de veículo esquecido aceso.', '', 'Carro prata', 'Proprietário avisado.', 'Resolvido', ''),
(CURDATE() - INTERVAL 1 DAY, '09:20', 'Recepção', 'portaria', 'Crachá encontrado na recepção.', '', '', 'Entregue ao RH.', 'Encaminhado', 'Líder A'),
(CURDATE(), '08:10', 'Corredor B', 'portaria', 'Lâmpada queimada no corredor.', '', '', 'Chamado aberto para a manutenção.', 'Em Andamento', 'Líder B');

INSERT INTO portal_acessos_agendamentos (id, tipo_atendimento, nome_completo, tipo_documento, documento, data_agendada, horario_agendado, responsavel, observacoes_internas, status, cadastrado_por, criado_em, confirmado_por, confirmado_em) VALUES
(1, 'CANDIDATO', 'Visitante Exemplo Um', 'CPF', '000.000.001-00', CURDATE(), '08:00', 'Recrutamento', 'Entrevista inicial', 'COMPARECEU', 'rh', NOW() - INTERVAL 2 DAY, 'portaria', TIMESTAMP(CURDATE(), '07:55')),
(2, 'CANDIDATO', 'Visitante Exemplo Dois', 'RG', 'EX000002', CURDATE(), '08:30', 'Recrutamento', NULL, 'AUSENTE', 'rh', NOW() - INTERVAL 2 DAY, NULL, NULL),
(3, 'CANDIDATO', 'Visitante Exemplo Três', 'CPF', '000.000.003-00', CURDATE(), '23:00', 'Recrutamento', 'Trazer currículo', 'AGUARDANDO', 'rh', NOW() - INTERVAL 1 DAY, NULL, NULL),
(4, 'DESLIGADO', 'Visitante Exemplo Quatro', 'RG', 'EX000004', CURDATE(), '23:15', 'Departamento Pessoal', 'Assinatura de documentos', 'AGUARDANDO', 'rh', NOW() - INTERVAL 1 DAY, NULL, NULL),
(5, 'CANDIDATO', 'Visitante Exemplo Cinco', 'SD', NULL, CURDATE(), '23:30', 'Recrutamento', NULL, 'AGUARDANDO', 'rh', NOW() - INTERVAL 1 DAY, NULL, NULL),
(6, 'CANDIDATO', 'Visitante Exemplo Seis', 'CPF', '000.000.006-00', CURDATE() + INTERVAL 1 DAY, '09:00', 'Recrutamento', NULL, 'AGUARDANDO', 'rh', NOW() - INTERVAL 1 DAY, NULL, NULL);

INSERT INTO portal_acessos_auditoria (agendamento_id, usuario, campo, valor_anterior, valor_novo, alterado_em) VALUES
(3, 'rh', 'horario_agendado', '22:00:00', '23:00:00', NOW() - INTERVAL 20 HOUR),
(2, 'SISTEMA', 'status', 'AGUARDANDO', 'AUSENTE', NOW() - INTERVAL 5 MINUTE);

INSERT INTO acesso_pessoas (id, tipo, nome, tipo_documento, documento, documento_normalizado, matricula, departamento, fornecedor) VALUES
(1, 'FUNCIONARIO', 'Funcionário Exemplo Um', 'CPF', '000.000.101-00', '00000010100', 'F001', 'Operação', NULL),
(2, 'FUNCIONARIO', 'Funcionário Exemplo Dois', 'CPF', '000.000.102-00', '00000010200', 'F002', 'Administrativo', NULL),
(3, 'FUNCIONARIO', 'Funcionário Exemplo Três', 'CPF', '000.000.103-00', '00000010300', 'F003', 'Manutenção', NULL),
(4, 'VISITANTE', 'Visitante Demo Um', 'RG', 'EX000201', 'EX000201', NULL, NULL, NULL),
(5, 'PRESTADOR_SERVICO', 'Prestador Demo Um', 'RG', 'EX000202', 'EX000202', NULL, NULL, 'Serviços Exemplo'),
(6, 'VISITANTE_FORNECEDOR', 'Fornecedor Demo Um', 'RG', 'EX000203', 'EX000203', NULL, NULL, 'Fornecedor Exemplo'),
(7, 'MOTORISTA_AGREGADO', 'Motorista Demo Um', 'RG', 'EX000301', 'EX000301', NULL, NULL, NULL),
(8, 'MOTORISTA_FORNECEDOR', 'Motorista Demo Dois', 'RG', 'EX000302', 'EX000302', NULL, NULL, 'Transportes Exemplo');

INSERT INTO acesso_veiculos (id, pessoa_id, tipo, marca, modelo, placa, cor) VALUES
(1, 7, 'CAMINHAO', 'Marca A', 'Modelo Baú', 'AAA0A01', 'Branco'),
(2, 8, 'CAMINHAO', 'Marca B', 'Modelo Truck', 'AAA0A02', 'Azul'),
(3, 6, 'CARRO', 'Marca C', 'Modelo Sedan', 'AAA0A03', 'Prata');

INSERT INTO acesso_registros (pessoa_id, veiculo_id, possui_ajudante, entrada_em, local_entrada, usuario_entrada, saida_em, local_saida, usuario_saida, encerrado_sem_saida_em) VALUES
(3, NULL, NULL, CURDATE() - INTERVAL 17 HOUR, 'PORTARIA P2', 'portaria', NULL, NULL, NULL, CURDATE()),
(1, NULL, NULL, GREATEST(CURDATE(), NOW() - INTERVAL 190 MINUTE), 'PORTARIA P2', 'portaria', NULL, NULL, NULL, NULL),
(2, NULL, NULL, GREATEST(CURDATE(), NOW() - INTERVAL 175 MINUTE), 'PORTARIA P2', 'portaria', NOW() - INTERVAL 20 MINUTE, 'PORTARIA P2', 'portaria', NULL),
(7, 1, 'SIM', GREATEST(CURDATE(), NOW() - INTERVAL 140 MINUTE), 'PORTARIA P1', 'portaria', NOW() - INTERVAL 45 MINUTE, 'PORTARIA P1', 'portaria', NULL),
(4, NULL, NULL, GREATEST(CURDATE(), NOW() - INTERVAL 95 MINUTE), 'PORTARIA P2', 'portaria', NOW() - INTERVAL 30 MINUTE, 'PORTARIA P2', 'portaria', NULL),
(8, 2, 'NAO', GREATEST(CURDATE(), NOW() - INTERVAL 70 MINUTE), 'PORTARIA P1', 'portaria', NULL, NULL, NULL, NULL),
(5, NULL, 'NAO', GREATEST(CURDATE(), NOW() - INTERVAL 50 MINUTE), 'PORTARIA P2', 'portaria', NULL, NULL, NULL, NULL),
(6, 3, NULL, GREATEST(CURDATE(), NOW() - INTERVAL 25 MINUTE), 'PORTARIA P1', 'portaria', NULL, NULL, NULL, NULL);
