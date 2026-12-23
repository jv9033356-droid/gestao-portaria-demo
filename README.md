# Gestão de Portaria

Sistema web para a rotina de uma portaria: controle de quem entra e sai, livro de ocorrências, agendamento de candidatos e desligados pelo RH e auditoria.

> Versão de demonstração: empresa, usuários, visitantes e ocorrências são fictícios.

![Histórico de entradas e saídas](docs/acessos.png)

## O que faz

- **Controle de acesso:** busca por nome, matrícula, documento ou placa e registra entrada e saída de funcionários, visitantes, prestadores, fornecedores e motoristas
- **Regras por tipo:** motorista só entra com veículo registrado, e ninguém entra duas vezes sem sair
- **Histórico por categoria:** quem está dentro, quem saiu e o tempo de permanência, com filtros, CSV e atualização automática
- **Livro de ocorrências:** registro, busca, filtros por coluna e exportação em CSV
- **Cadastro do RH:** agenda candidatos e pessoas desligadas, com validação de CPF e RG e bloqueio de documento repetido
- **Painel da portaria:** mostra quem é esperado no dia e confirma o comparecimento
- **Ausência automática:** marca como ausente quem não chega em até 2 horas
- **Auditoria:** mostra quem mudou o quê e quando, com o documento mascarado

![Cadastro e registro de acesso](docs/cadastro.png)

![Painel da portaria](docs/portaria.png)

![Livro de ocorrências](docs/ocorrencias.png)

![Auditoria](docs/auditoria.png)

## Segurança

- Permissões por perfil (administrador, RH e portaria), conferidas também nas APIs
- Senhas com hash e troca obrigatória no primeiro acesso
- Token CSRF no portal e no controle de acesso
- Consultas parametrizadas com PDO
- Observações internas do RH não são enviadas à portaria

## Tecnologias

PHP 8, MySQL/MariaDB (PDO), HTML, CSS e JavaScript, sem frameworks.

## Sobre esta versão

É um recorte do sistema original, refeito para rodar sozinho. A integração com câmeras e equipamentos de acesso não faz parte deste repositório.

## Como rodar

1. Crie o banco e carregue os dados fictícios:

   ```bash
   mysql -u root -p < banco/estrutura.sql
   mysql -u root -p < banco/dados_ficticios.sql
   ```

2. Copie `.env.example` para `.env` e preencha com seu usuário e senha do banco.

3. Inicie o servidor:

   ```bash
   php -d date.timezone=America/Sao_Paulo -S localhost:8000
   ```

4. Abra <http://localhost:8000/login.php>.

| Usuário | Perfil |
|---|---|
| `admin` | Administrador |
| `rh` | RH |
| `portaria` | Portaria |

A senha dos três é `demo1234`, só para esta demonstração. Troque antes de qualquer uso real.
