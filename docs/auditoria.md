# Auditoria

A auditoria do sistema central, fora dos módulos, usa a tabela `core_audit_logs`, sem
dependências adicionais. A tabela deve existir antes de disponibilizar as alterações:
as operações auditadas falham e são revertidas se o registro não puder ser gravado.
Caso a tabela seja criada manualmente, reconcilie o histórico de migrations antes de
executá-las.

Nesta etapa, são auditados o cadastro, a edição e a exclusão administrativa de usuários,
bem como a alteração administrativa de grupo e senha. Também são auditados a criação de
cargos, permissões e grupos de usuários; a concessão e revogação de permissões a cargos;
e a concessão e revogação de cargos e permissões diretas a usuários, incluindo as
atribuições iniciais no cadastro. Grupos, cargos e permissões só possuem criação nas
operações de configuração atuais.

Os registros são gravados na mesma transação da alteração no banco. O cadastro público
registra a concessão inicial da permissão, mas o cadastro em si, a edição de perfil,
a recuperação de senha e os CRUDs dos módulos ainda não estão cobertos.

Cada registro identifica categoria, ação, entidade, ID da entidade, ID do usuário autenticado
(nulo quando não houver usuário), valores anteriores e novos, e data/hora em UTC.
Alterações sem diferenças não geram registro. A troca de senha registra apenas a ação,
sem senha ou hash; caminhos e conteúdo de arquivos também não são gravados.

Os registros podem conter dados pessoais, como nome e e-mail. Restrinja o acesso à tabela,
proteja-a contra alterações e exclusões indevidas e defina uma política de retenção.
Tentativas negadas ou operações que falham não são registradas nesta etapa. A auditoria
não substitui backups. Arquivos não participam da transação do banco: o serviço de usuários
tenta removê-los quando sua transação falha e registra falhas de limpeza no log técnico.
Um rollback posterior de uma transação externa não aciona essa limpeza.
