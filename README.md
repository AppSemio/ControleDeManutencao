DOCUMENTAÇÃO TÉCNICA DO SISTEMA DE CONTROLE DE MANUTENÇÃO

1. VISÃO GERAL E TECNOLOGIAS

•	Objetivo: Sistema web para controle e gestão de manutenções prediais, veiculares e de equipamentos, incluindo controle de peças, materiais, custos e prestadores de serviço.
•	Linguagens: PHP (puro, sem frameworks, utilizando PDO), HTML5, CSS3 e JavaScript puro.
•	Banco de Dados: PostgreSQL.
•	Hospedagem / Diretório: Hospedado na HostGator (cPanel) dentro da pasta pública /public_html/semio/.
______________________________________

2. ESTRUTURA DO BANCO DE DADOS (POSTGRESQL)

Todas as tabelas do sistema utilizam o prefixo m_ para isolamento no banco de dados.
2.1. Tabela m_usuarios (Controle de Acesso)
2.2. Tabela m_fornecedores (Prestadores e Fornecedores)
2.3. Tabela m_ordens_servico (Registro Principal de Manutenção)
________________________________________

3. REGRAS DE NEGÓCIO E SEGURANÇA IMPLEMENTADAS
   
3.1.	Proteção de Credenciais: O arquivo .env guarda DB_HOST, DB_PORT, DB_NAME, DB_USER e DB_PASS.
      O .htaccess bloqueia o acesso direto via navegador (Require all denied / Deny from all).
   
3.2.	Controle de Sessão: Todas as páginas internas incluem config/conexao.php e config/verifica_login.php no topo.
      Caso $_SESSION['autorizado'] !== true, o usuário é redirecionado para login.php.
   
3.3.	Regra de Pesquisa na index.php: O filtro por data_solicitacao valida tanto em JavaScript quanto em PHP um intervalo máximo de 31 dias (1 mês).

3.4.	Exportação para Excel: O arquivo exportar_excel.php recebe data_inicio e data_fim via GET, valida o limite de 31 dias
      e gera um arquivo .xls com BOM UTF-8 (\xEF\xBB\xBF) unindo m_ordens_servico, m_fornecedores e m_itens_manutencao.
   
3.5.	Formulários Dinâmicos (cadastro.php e editar.php): Exibem campos específicos conforme a categoria selecionada (VEICULAR exibe veículo/placa;
      PREDIAL exibe local/setor; EQUIPAMENTO exibe equipamento/setor) e permitem adicionar/remover múltiplas linhas de peças e
      serviços com cálculo automático de subtotais e total geral.
