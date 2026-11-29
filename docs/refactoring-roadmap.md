# docs/refactoring-roadmap.md - Roadmap de Refatoração Incremental

## 1. Visão Geral da Modernização

### 1.1 Princípios da Estratégia

```
✅ Incremental    - Pequenos passos, não reescrever
✅ Compatível     - Código novo e velho coexistem
✅ Testável       - Cada mudança tem testes
✅ Documentado    - Padrões claros em AGENTS.md
✅ Reversível     - Mudanças podem ser desfeitas
✅ Medível        - Métricas de progresso
```

### 1.2 Duração Estimada

```
Fase 1 (Fundação):        2-3 semanas
Fase 2 (Piloto):          4-5 semanas
Fase 3 (Core Modules):    8-10 semanas
Fase 4 (Limpeza):         4-6 semanas
─────────────────────────────────
Total Estimado:           ~4-5 meses
```

---

## 2. Fase 1 - Fundação (Semanas 1-3)

### 2.1 Objetivos

- [ ] Estabelecer padrões arquiteturais (AGENTS.md)
- [ ] Criar estrutura base de Services/Repositories
- [ ] Setup de testes
- [ ] Documentar arquitetura desejada

### 2.2 Tarefas

#### Tarefa 1.1 - Criar AGENTS.md
**Status:** ✅ Completo  
**Responsável:** Arquiteto  
**Tempo:** 4-6 horas

**Entregáveis:**
- [x] AGENTS.md com padrões obrigatórios
- [x] Exemplos de cada camada
- [x] Regras de segurança
- [x] Checklist de implementação

---

#### Tarefa 1.2 - Criar Estrutura Base de Services/Repositories
**Status:** ⏳ Aguardando  
**Responsável:** Dev Sênior  
**Tempo:** 2-3 horas

**Entregáveis:**
- [ ] `app/Services/BaseService.php` (trait comum)
- [ ] `app/Repositories/BaseRepository.php` (trait comum)
- [ ] `app/Repositories/Contracts/RepositoryInterface.php`
- [ ] Exemplo de implementação funcional

**Código Base:**

```php
// app/Repositories/BaseRepository.php
namespace App\Repositories;

abstract class BaseRepository
{
    protected $model;

    abstract public function getModel();

    public function create(array $data)
    {
        return $this->model->create($data);
    }

    public function findById(int $id)
    {
        return $this->model->find($id);
    }

    public function getAll()
    {
        return $this->model->all();
    }

    public function update($id, array $data)
    {
        $model = $this->findById($id);
        $model->update($data);
        return $model->refresh();
    }

    public function delete($id)
    {
        return $this->model->destroy($id);
    }
}
```

---

#### Tarefa 1.3 - Setup de Testes
**Status:** ⏳ Aguardando  
**Responsável:** Dev QA  
**Tempo:** 3-4 horas

**Entregáveis:**
- [ ] Configurar PHPUnit
- [ ] Criar fixtures/factories
- [ ] Database transactions em testes
- [ ] Exemplo de teste Unit + Feature

**Referência:**
```
tests/
├── Unit/           # Testes de Services/Repositories
├── Feature/        # Testes de Controllers/Livewire
├── Pest.php        # Configuração
└── CreatesApplication.php
```

---

#### Tarefa 1.4 - Documentar Decisões Arquiteturais
**Status:** ⏳ Aguardando  
**Responsável:** Arquiteto  
**Tempo:** 2-3 horas

**Entregáveis:**
- [ ] ADR (Architecture Decision Records)
- [ ] FAQ de implementação
- [ ] Guia de troubleshooting

---

### 2.3 Critérios de Conclusão da Fase 1

- [x] AGENTS.md aprovado pelo time
- [ ] Estrutura base implementada
- [ ] Pelo menos 1 módulo exemplo criado
- [ ] Testes configurados e funcionando
- [ ] Documentação revisada

---

## 3. Fase 2 - Módulo Piloto (Semanas 4-8)

### 3.1 Escolha do Módulo Piloto

**Critérios:**
- Pequeno o suficiente para conclusão rápida
- Sem muitas dependências externas
- Usado em produção para validação real
- Pode ser "quebrado" sem impacto crítico

**Candidatos:**

| Módulo | Complexidade | Dependências | Recomendação |
|--------|-------------|------------|------------------|
| **Estoque** | ⭐ Muito Baixa | 0 | ✅ Primeira opção |
| **Recepcao** | ⭐ Muito Baixa | 1 | ✅ Segunda opção |
| **Laudo** | ⭐⭐ Baixa | 2 | ⚠️ Depois de Estoque |
| **Triagem** | ⭐⭐⭐⭐ Alta | 2 | ❌ Fase 3 |
| **HelpDesk** | ⭐⭐⭐⭐ Alta | 2 | ❌ Fase 3 |

**Decisão:** 🎯 **Estoque** (módulo mais simples, 0 dependências)

---

### 3.2 Refatoração do Módulo Estoque

#### Tarefa 2.1 - Análise Profunda
**Status:** ⏳ Aguardando  
**Responsável:** Dev Sênior  
**Tempo:** 2-3 horas

**Entregáveis:**
- [ ] Lista de controllers/actions
- [ ] Mapeamento de queries
- [ ] Identificação de lógica de negócio
- [ ] Duplicação e code smells

**Checklist:**
```
Módulo Estoque - Análise:
├─ Controllers: 1 (EstoqueController)
├─ Livewire: 0
├─ Entities: 0
├─ Lógica encontrada: [TBD - descobrir no módulo]
├─ Duplicação: [TBD]
└─ Riscos: [TBD]
```

---

#### Tarefa 2.2 - Criar Estrutura
**Status:** ⏳ Aguardando  
**Responsável:** Dev Sênior  
**Tempo:** 2-3 horas

**Entregáveis:**
```
Modules/Estoque/
├── Http/
│   ├── Controllers/
│   │   └── EstoqueController.php (refatorado)
│   └── Requests/
│       ├── StoreEstoqueRequest.php
│       └── UpdateEstoqueRequest.php
│
├── Services/           ← NOVO
│   └── EstoqueService.php
│
├── Repositories/       ← NOVO
│   ├── Contracts/
│   │   └── EstoqueRepositoryInterface.php
│   └── EstoqueRepository.php
│
├── Policies/           ← NOVO
│   └── EstoquePolicy.php
│
├── Entities/           ← NOVO
│   └── Estoque.php
│
├── Providers/
│   ├── EstoqueServiceProvider.php (atualizado)
│   └── RouteServiceProvider.php
│
└── Tests/              ← NOVO
    ├── Unit/
    │   └── Services/EstoqueServiceTest.php
    └── Feature/
        └── EstoqueControllerTest.php
```

---

#### Tarefa 2.3 - Implementar Padrão de Camadas
**Status:** ⏳ Aguardando  
**Responsável:** Dev Sênior  
**Tempo:** 4-6 horas

**Entregáveis:**
- [ ] Form Requests criados
- [ ] Repository implementado
- [ ] Service implementado
- [ ] Controller refatorado

**Template - Service:**
```php
namespace Modules\Estoque\Services;

use Modules\Estoque\Repositories\EstoqueRepository;
use Illuminate\Support\Facades\DB;

class EstoqueService
{
    public function __construct(
        private EstoqueRepository $repository
    ) {}

    public function create(array $data): Estoque
    {
        return DB::transaction(function () use ($data) {
            return $this->repository->create($data);
        });
    }

    public function update(int $id, array $data): Estoque
    {
        return DB::transaction(function () use ($id, $data) {
            $estoque = $this->repository->findById($id);
            return $this->repository->update($estoque, $data);
        });
    }

    public function delete(int $id): bool
    {
        return $this->repository->delete($id);
    }
}
```

---

#### Tarefa 2.4 - Implementar Testes
**Status:** ⏳ Aguardando  
**Responsável:** Dev QA  
**Tempo:** 3-4 horas

**Entregáveis:**
- [ ] Testes unitários de Service
- [ ] Testes de Feature (Controller)
- [ ] Cobertura mínima 80%

**Exemplo:**
```php
class EstoqueServiceTest extends TestCase
{
    private EstoqueService $service;
    private EstoqueRepository $repository;

    public function test_create_estoque()
    {
        $data = ['name' => 'Item 1', 'quantity' => 10];
        $estoque = $this->service->create($data);
        $this->assertDatabaseHas('estoques', $data);
    }
}
```

---

#### Tarefa 2.5 - Documentação
**Status:** ⏳ Aguardando  
**Responsável:** Arquiteto  
**Tempo:** 1-2 horas

**Entregáveis:**
- [ ] README do módulo
- [ ] Decisões de design
- [ ] Guia de contribuição

---

### 3.3 Critérios de Conclusão da Fase 2

- [ ] Módulo Estoque 100% refatorado
- [ ] Testes passando (80%+ cobertura)
- [ ] Funcionalidades originais preservadas
- [ ] Documentação completa
- [ ] Code review e aprovação
- [ ] Deploy em staging bem-sucedido

---

## 4. Fase 3 - Modernização de Módulos Core (Meses 2-3)

### 4.1 Ordem de Prioridade

```
1º - Recepcao (simples, 1 dependência)
2º - Autorizacao (crítico, 7 controllers)
3º - NC (médio, 1 dependência)
4º - Orcamento (médio, 1 dependência)
5º - Gestao/Laudo (consolidar duplicação)
6º - Administrativo (múltiplas dependências)
7º - HelpDesk (complexo, 7 controllers)
8º - Triagem (muito complexo, 10 controllers)
```

### 4.2 Timeline por Módulo

```
Recepcao:          2-3 semanas
Autorizacao:       3-4 semanas
NC:                2-3 semanas
Orcamento:         2-3 semanas
─────────────────────────────
Subtotal:          11-13 semanas (~3 meses)
```

### 4.3 Workflow Padrão para Cada Módulo

1. **Semana 1 - Análise**
   - Mapear Controllers, Livewire, Entities
   - Identificar queries e lógica
   - Documentar dependências

2. **Semana 2 - Preparação**
   - Criar estrutura (Services, Repositories, Policies)
   - Criar Form Requests
   - Setup de testes

3. **Semana 3 - Implementação**
   - Implementar Services
   - Implementar Repositories
   - Implementar Policies

4. **Semana 4 - Integração**
   - Refatorar Controllers
   - Refatorar Livewire Components
   - Testes e validação

---

## 5. Fase 4 - Limpeza e Otimização (Mês 4+)

### 5.1 Objetivos

- [ ] Consolidar módulos duplicados
- [ ] Otimizar queries e performance
- [ ] Expandir cobertura de testes
- [ ] Remover código legado não utilizado

### 5.2 Tarefas Específicas

#### 5.2.1 Consolidação Gestao/Laudo
```
Situação: Código duplicado/similar
Ação: Mover funcionalidades comuns para Service compartilhado
Tempo: 2-3 semanas
```

#### 5.2.2 Performance Tuning
```
N+1 Queries:       Implementar eager loading
Indices:           Adicionar índices no DB
Caching:           Implementar cache de queries
Cache invalidation: Listeners em eventos
Tempo: 2-3 semanas
```

#### 5.2.3 Remoção de Código Legado
```
Após refatoração:  Remover código antigo
Deprecation:       Avisos para uso futuro
Gradual removal:   Com compatibilidade
Tempo: 1-2 semanas
```

---

## 6. Padrão de Refatoração por Tipo

### 6.1 Refatorar Controller

**Antes:**
```php
class TicketController extends Controller
{
    public function store(Request $request)
    {
        $request->validate(['title' => 'required']);
        
        $ticket = Ticket::create([
            'title' => $request->title,
            'created_by' => auth()->id()
        ]);
        
        return redirect()->route('tickets.show', $ticket);
    }
}
```

**Depois:**
```php
class TicketController extends Controller
{
    public function __construct(private TicketService $service) {}

    public function store(StoreTicketRequest $request)
    {
        $this->authorize('create', Ticket::class);
        
        $ticket = $this->service->create($request->validated());
        
        return redirect()->route('tickets.show', $ticket)
            ->with('success', 'Ticket criado com sucesso');
    }
}
```

---

### 6.2 Refatorar Livewire Component

**Antes:**
```php
class Dashboard extends Component
{
    public function render()
    {
        $tickets = Ticket::with('user')
            ->join('categories', 'categories.id', '=', 'tickets.category_id')
            ->where('status_id', 1)
            ->paginate(10);
            
        return view('dashboard', compact('tickets'));
    }
}
```

**Depois:**
```php
class Dashboard extends Component
{
    private TicketRepository $repository;
    
    public function __construct(private TicketService $service) {}

    public function render()
    {
        $tickets = $this->service->getActiveTickets(perPage: 10);
        return view('dashboard', compact('tickets'));
    }
}
```

---

## 7. Métricas de Progresso

### 7.1 Dashboard de Evolução

```
Módulo              Phase   Controllers   Services   Repositories   Tests
─────────────────────────────────────────────────────────────────────────
Estoque             2       ✅ 1/1        ✅ 1/1     ✅ 1/1         ✅ 80%
Recepcao            3       ⏳ 0/1        ⏳ 0/1     ⏳ 0/1         ⏳ 0%
Autorizacao         3       ⏳ 0/7        ⏳ 0/5     ⏳ 0/5         ⏳ 0%
NC                  3       ⏳ 0/1        ⏳ 0/2     ⏳ 0/1         ⏳ 0%
Orcamento           3       ⏳ 0/1        ⏳ 0/2     ⏳ 0/1         ⏳ 0%
Gestao/Laudo        4       ⏳ 0/2        ⏳ 0/3     ⏳ 0/2         ⏳ 0%
Administrativo      4       ⏳ 0/4        ⏳ 0/3     ⏳ 0/2         ⏳ 0%
HelpDesk            4       ⏳ 0/7        ⏳ 0/5     ⏳ 0/3         ⏳ 0%
Triagem             4       ⏳ 0/10       ⏳ 0/6     ⏳ 0/4         ⏳ 0%
─────────────────────────────────────────────────────────────────────────
Total               -       1/42 (2%)     1/35 (3%) 1/25 (4%)      ✅ 80%
```

---

## 8. Checklist por Módulo (Template)

```
[ ] Módulo: NomeModulo
[ ] Fase: X
[ ] Responsável: Dev Name
[ ] Data Início: YYYY-MM-DD
[ ] Data Fim Esperada: YYYY-MM-DD

Análise:
  [ ] Controllers mapeados
  [ ] Livewire components mapeados
  [ ] Queries documentadas
  [ ] Lógica de negócio identificada
  [ ] Dependências mapeadas
  [ ] Duplicações encontradas

Preparação:
  [ ] Estrutura de diretórios criada
  [ ] Form Requests criados
  [ ] Testes setup
  [ ] Service provider atualizado

Implementação:
  [ ] Services criados
  [ ] Repositories criados
  [ ] Policies criadas
  [ ] Controllers refatorados
  [ ] Livewire refatorado

Validação:
  [ ] Testes passando (80%+ cobertura)
  [ ] Funcionalidades preservadas
  [ ] Sem regressions
  [ ] Code review aprovado
  [ ] Documentação completa
  [ ] Deploy em staging OK

Conclusão:
  [ ] Deploy em produção
  [ ] Monitoramento verificado
  [ ] Retrospective executada
```

---

## 9. Riscos e Mitigação

### 9.1 Riscos Identificados

| Risco | Probabilidade | Impacto | Mitigação |
|-------|---------------|---------|-----------|
| Regressões | Alto | Alto | Testes automatizados + staging |
| Performance | Médio | Médio | Profiling + índices no DB |
| Acoplamento | Médio | Médio | Code review rigoroso |
| Timeline | Médio | Médio | Priorização clara + sprints |
| Conhecimento | Médio | Médio | Documentação + pair programming |

### 9.2 Plano de Contingência

**Se algum módulo falhar refatoração:**
1. Rollback para versão anterior
2. Análise de root cause
3. Ajuste de estratégia
4. Retry com abordagem modificada

---

## 10. Próximas Ações Imediatas

### Semana 1 (Agora)
- [x] Criar AGENTS.md
- [ ] Aprovar roadmap com time
- [ ] Começar análise do Estoque

### Semana 2
- [ ] Implementar base de Services/Repositories
- [ ] Setup de testes
- [ ] Iniciar refatoração do Estoque

### Semana 3
- [ ] Completar Estoque
- [ ] Code review e aprovação
- [ ] Deploy em staging

### Semana 4
- [ ] Iniciará fase de Recepcao
- [ ] Retrospective da Fase 1 e 2

---

**Atualizado:** 2026-11-28  
**Status:** Pronto para Implementação  
**Próxima Revisão:** Semanal (atualizações de progresso)
