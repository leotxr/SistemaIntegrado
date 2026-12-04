# docs/architecture.md - Arquitetura Atual e Desejada

## 1. Visão Geral do Sistema

### 1.1 Stack Tecnológica

```
Backend:        Laravel 9.19+
Module System:  nwidart/laravel-modules 9.x
Frontend:       Livewire 2.11+ | Alpine.js | TailwindCSS
Auth/Permissions: Spatie Permission 5.8+
Database:       MySQL
Server:         Apache HTTP Server
PHP:            8.0+
```

### 1.1.1 Tratamento de exceções

- Services sinalizam falhas por exceções e não retornam sucesso após uma falha. Criar
  exceções específicas para situações de negócio que precisem de tratamento próprio.
- Usar `try/catch` apenas quando houver uma ação útil: recuperação, limpeza, tradução
  preservando a causa, ou resposta específica. `DB::transaction()` já reverte o banco
  quando uma exceção escapa; não é necessário capturá-la apenas para fazer rollback.
- Controllers e componentes Livewire tratam exceções específicas quando precisam
  adaptar a resposta. Validação e autorização seguem o tratamento normal do Laravel.
- Exceções inesperadas devem chegar ao handler central, que registra a falha e fornece
  uma resposta apropriada. Não duplicar o registro nem expor mensagens técnicas ao
  usuário; em produção, manter `APP_DEBUG=false`.
- Capturar `Throwable` apenas em fronteiras justificadas, por exemplo para limpar
  arquivos após falha, e propagar a falha original. Se a limpeza falhar, reportá-la
  separadamente. Não registrar senhas, tokens ou dados pessoais desnecessários.
- Logs técnicos de erros e logs de auditoria são distintos. Tentativas negadas e falhas
  não são automaticamente cobertas pela auditoria de operações bem-sucedidas.

### 1.2 Módulos Principais

| Módulo | Propósito | Status | Controllers | Livewire | Entities |
|--------|-----------|--------|-------------|----------|----------|
| **Administrativo** | Gestão administrativa geral | Ativo | 4 | 15 | 5 |
| **Autorizacao** | Protocolos e autorizações | Ativo | 7 | 12 | 7 |
| **Estoque** | Controle de estoque | Minimal | 1 | 0 | 0 |
| **Gestao** | Gestão geral e Laudo | Ativo | 1 | 13 | 0 |
| **HelpDesk** | Sistema de tickets | Ativo | 7 | 32 | 10 |
| **Laudo** | Gestão de laudos | Ativo | 1 | 9 | 0 |
| **NC** | Não Conformidades | Ativo | 1 | 18 | 5 |
| **Orcamento** | Orçamentos | Ativo | 1 | 15 | 7 |
| **Recepcao** | Recepção | Minimal | 1 | 7 | 0 |
| **Triagem** | Triagem de demandas | Ativo | 10 | 25 | 6 |

**Total: 693 arquivos PHP distribuídos em 10 módulos**

---

## 2. Arquitetura Atual (AS-IS)

### 2.1 Problemas Identificados

#### A. Controllers (Responsabilidade Excessiva)

**Padrão encontrado:**

```php
// ❌ PROBLEMA: Lógica de negócio no controller
public function store(Request $request)
{
    $request->validate(['name' => 'required']);
    
    $customer = Customer::create($request->all());
    
    // Lógica misturada no controller
    if ($customer->email_exists()) {
        $customer->sendWelcome();
    }
    
    return redirect()->route('customers.show');
}
```

**Impacto:** 
- Dificuldade de testes
- Código duplicado entre Controllers e Livewire
- Acoplamento alto

---

#### B. Livewire Components (Responsabilidade Excessiva)

**Padrão encontrado:**

```php
// ❌ PROBLEMA: Queries diretas no Livewire
class Dashboard extends Component
{
    public function render()
    {
        return view('dashboard', [
            'tickets' => Ticket::where('status_id', 1)
                ->join('users', 'users.id', '=', 'tickets.created_by')
                ->select('tickets.*')
                ->paginate(10)
        ]);
    }
}
```

**Impacto:**
- N+1 Queries
- Lógica de UI ligada a lógica de dados
- Reutilização limitada
- Testes complexos

---

#### C. Ausência de Service Layer

**Situação atual:**
- ❌ Nenhum diretório Services/ encontrado em nenhum módulo
- ❌ Lógica espalhada entre Controllers e Livewire
- ❌ Regras de negócio duplicadas
- ❌ Sem orquestração centralizada

**Exemplo da falta:**

```php
// Mesmo código repetido em múltiplos lugares:
// 1. TicketController::store()
// 2. TicketLivewire::create()
// 3. TicketAPI::createViaAPI()

// Resultado: Duplicação e inconsistência
```

---

#### D. Ausência de Repository Pattern

**Situação atual:**
- ❌ Nenhum diretório Repositories/ encontrado
- ❌ Queries espalhadas em Controllers e Livewire
- ❌ Sem centralização de acesso a dados
- ❌ Difícil de testar

**Exemplo do problema:**

```php
// Mesma query em múltiplos lugares:
Ticket::where('status_id', 1)
    ->join('users', 'users.id', '=', 'tickets.created_by')
    ->select('tickets.*')
    ->get();

// Sem Repository, cada mudança no schema quebra múltiplos lugares
```

---

#### E. Models com Responsabilidades Mistas

**Padrão encontrado:**

```php
// ❌ PROBLEMA: Model chamando métodos estáticos com lógica
class Ticket extends Model
{
    public static function getTicketsByDate($data, $type)
    {
        // Lógica de negócio no Model
        $query = static::where('status_id', 1);
        
        if ($data['type'] === 'active') {
            // Regra de negócio aqui
        }
        
        return $query->get();
    }
}
```

**Impacto:**
- Modelos enchados de lógica
- Difícil reutilizar em diferentes contextos
- Testes do Model acoplados à lógica
- Violação de Single Responsibility Principle

---

#### F. Validação Inline (Form Requests Ausentes)

**Padrão encontrado:**

```php
// ❌ PROBLEMA: Validação no controller
public function store(Request $request)
{
    $request->validate([
        'name' => 'required',
        'email' => 'email'
    ]);
    
    $customer = Customer::create($request->all()); // Mass assignment perigoso!
}
```

**Impacto:**
- Validações espalhadas
- Sem autorização no Form Request
- Reutilização limitada
- Fácil esquecer de validar

---

#### G. Ausência de Policies

**Situação atual:**
- ❌ Nenhum diretório Policies/ encontrado em nenhum módulo
- ❌ Autorização feita com Gate/middleware manual
- ❌ Lógica de permissão espalhada
- ⚠️ Risco de autorização inconsistente

**Exemplo do problema:**

```php
// Sem Policy centralizada:
// - Cada controller verifica permissão manualmente
// - Sem garantia de consistência
// - Difícil de auditar
```

---

#### H. Duplicação de Código

**Áreas com duplicação encontradas:**

1. **Laudo/Gestao:** Mesma funcionalidade em dois módulos
2. **Report Components:** Lógica similar em múltiplos Livewire
3. **Dashboard Filters:** Componentes similares em HelpDesk, NC, Orcamento
4. **Export Classes:** Padrão repetido em múltiplos módulos

**Exemplos:**

```php
// Gestao/Livewire/Reports/LaudoReport.php
// Laudo/Livewire/Reports/LaudoReport.php
// Código praticamente idêntico!

// Resultado: Manutenção 2x mais cara
```

---

#### I. Problemas de Performance (N+1 Queries)

**Padrão encontrado:**

```php
// ❌ PROBLEMA: N+1 Query
$tickets = Ticket::all(); // Query 1

foreach ($tickets as $ticket) {
    echo $ticket->user->name; // Query 2+N (uma por ticket)
    echo $ticket->category->name; // Query 3+N
}
```

**Impacto:**
- Se 100 tickets: 1 + 100 + 100 = 201 queries!
- Lentidão em dashboards e relatórios
- Sem eager loading consistente

---

#### J. Acoplamento Inter-módulos

**Padrão encontrado:**

```php
// Usuario.php em App\Models
public function budgets() { return $this->hasMany(Budget::class); }
public function tickets() { return $this->hasMany(Ticket::class); }
public function ncs() { return $this->belongsToMany(NonConformity::class); }
// ... mais 10 relacionamentos cruzados

// Resultado: Mudança em um módulo quebra outro
```

---

### 2.2 Padrão Arquitetural Atual

```
┌─────────────────────────────────────────┐
│          HTTP Layer                     │
│  Routes → Controllers → Requests        │
└────────────┬────────────────────────────┘
             │ Direct Queries & Logic
┌────────────▼────────────────────────────┐
│          Livewire Components            │
│  (UI + Logic + Queries misturados)      │
└────────────┬────────────────────────────┘
             │ Direct Queries
┌────────────▼────────────────────────────┐
│       Models/Entities                   │
│  (Lógica de negócio + Relacionamentos)  │
└────────────┬────────────────────────────┘
             │
┌────────────▼────────────────────────────┐
│          Database                       │
└─────────────────────────────────────────┘

PROBLEMAS:
❌ Sem camada de Services
❌ Sem camada de Repositories
❌ Sem centralização de lógica
❌ Sem separação de concerns
```

---

## 3. Arquitetura Desejada (TO-BE)

### 3.1 Clean Architecture com Camadas

```
┌─────────────────────────────────────────┐
│          Presentation Layer             │
│  Routes → Controllers → Form Requests   │
│  Livewire Components → Views            │
└────────────┬────────────────────────────┘
             │ Chama Services
┌────────────▼────────────────────────────┐
│          Application Layer              │
│  Services (Orquestração)                │
│  - Casos de uso                         │
│  - Regras de negócio                    │
│  - Eventos                              │
└────────────┬────────────────────────────┘
             │ Chama Repositories
┌────────────▼────────────────────────────┐
│          Domain Layer                   │
│  Entities/Models (Domínio puro)         │
│  Policies (Autorização)                 │
│  Value Objects                          │
└────────────┬────────────────────────────┘
             │ Chama Repositories
┌────────────▼────────────────────────────┐
│          Data Access Layer              │
│  Repositories                           │
│  - CRUD                                 │
│  - Queries complexas                    │
│  - Eager loading                        │
└────────────┬────────────────────────────┘
             │
┌────────────▼────────────────────────────┐
│          Database Layer                 │
│  MySQL                                  │
└─────────────────────────────────────────┘

BENEFÍCIOS:
✅ Separação clara de concerns
✅ Testabilidade
✅ Reutilização de código
✅ Manutenção facilitada
✅ Escalabilidade
```

---

## 4. Mapeamento de Dependências Entre Módulos

### 4.1 Dependências Atuais

```
Administrativo
    ├─ HelpDesk
    ├─ Gestao
    ├─ Laudo
    └─ Autorizacao

Autorizacao
    └─ (Independente)

Estoque
    └─ (Independente - Minimal)

Gestao
    └─ Autorizacao

HelpDesk
    ├─ (Independente)
    └─ App\Models\User

Laudo
    ├─ Autorizacao
    └─ Gestao

NC
    └─ Gestao

Orcamento
    └─ App\Models\User

Recepcao
    └─ Administrativo

Triagem
    └─ HelpDesk
```

### 4.2 Problemas de Dependência

**❌ Acoplamento direto:**
- Modelos compartilhados (User) usado por múltiplos módulos
- Cross-module relationships sem abstração
- Mudanças em um módulo quebram outro

**✅ Desejado:**
- Interfaces/Contracts para comunicação
- Apenas agregados raiz compartilhados
- Event-driven communication

---

## 5. Estratégia de Modernização Incremental

### 5.1 Fases de Implementação

**Fase 1 - Fundação (Semanas 1-2)**
- [ ] Criar AGENTS.md (padrão obrigatório)
- [ ] Setup de estrutura de diretórios
- [ ] Criar base de Services e Repositories
- [ ] Implementar Service Provider pattern

**Fase 2 - Módulo Piloto (Semanas 3-4)**
- [ ] Escolher módulo menor (Estoque ou Recepcao)
- [ ] Refatorar completamente seguindo padrão
- [ ] Adicionar testes
- [ ] Documentar

**Fase 3 - Modernização de Módulos Core (Meses 2-3)**
- [ ] HelpDesk
- [ ] Autorizacao
- [ ] NC
- [ ] Orcamento

**Fase 4 - Limpeza e Otimização (Mês 4+)**
- [ ] Gestao/Laudo (consolidar)
- [ ] Administrativo
- [ ] Triagem
- [ ] Performance tuning

### 5.2 Regra de Compatibilidade

**Todas as refatorações devem:**
1. Manter compatibilidade com código legado
2. Permitir coexistência de novo e velho padrão
3. Fornecer caminho de migração
4. Ter testes de regressão

---

## 6. Métricas de Evolução

### 6.1 Métricas de Arquitetura

| Métrica | Atual | Desejado | Status |
|---------|-------|----------|--------|
| Módulos com Services | 0 | 10 | ⏳ |
| Módulos com Repositories | 0 | 10 | ⏳ |
| Módulos com Policies | 0 | 10 | ⏳ |
| Cobertura de Testes | ~20% | >80% | ⏳ |
| Controllers simples (<100 linhas) | 25% | >90% | ⏳ |
| Queries em Repository apenas | 10% | >95% | ⏳ |
| N+1 Queries resolvedas | 30% | <5% | ⏳ |
| Duplicação de código | Alto | Mínimo | ⏳ |

### 6.2 Métricas de Segurança

| Aspecto | Status | Alvo |
|---------|--------|------|
| Mass Assignment | ⚠️ Parcial | ✅ 100% |
| SQL Injection Prevention | ⚠️ Parcial | ✅ 100% |
| XSS Prevention | ✅ Bom | ✅ Manter |
| Autorização | ⚠️ Manual | ✅ Policies |
| Validação centralizada | ❌ Falta | ✅ Form Requests |
| CSRF Protection | ✅ Bom | ✅ Manter |

---

**Atualizado:** 2026-11-28  
**Status:** Em Modernização Contínua  
**Próxima Revisão:** 2026-12-28

---

## 7. Gap de Arquitetura: Módulos Laravel e Assets Frontend

**Decisão temporária registrada em 2026-11-28:** o ambiente Docker deve compilar apenas os assets de módulos referenciados por `module_vite` nas views Blade. Atualmente, esses módulos são `Administrativo` e `Gestao`; os demais devem continuar disponíveis para o backend, mas não serão incluídos no pipeline de assets Docker enquanto não tiverem uma configuração frontend válida e uma decisão de uso.

**Evidência observada:**
- A maioria dos módulos usa o Vite raiz e não referencia `module_vite`.
- Alguns `vite.config.js` apontam para arquivos inexistentes ou usam bootstrap e dependências NPM não declaradas.
- O build Docker anterior tentava compilar todos os módulos com `package.json`, independentemente de serem utilizados pelas views.

**Recomendação:** não remover ou unir os módulos agora. Manter a separação backend existente até concluir um inventário funcional de cada módulo. Depois, escolher uma destas opções:
1. Consolidar o frontend em uma única aplicação Vite, mantendo os módulos Laravel apenas no backend.
2. Padronizar assets por módulo com manifests, dependências declaradas e lockfiles válidos.

Para a solução recomendada #1, definir um único ponto de entrada em `resources/` e eliminar `vite.config.js`, manifests e builds específicos dos módulos após confirmar que nenhum layout Blade os consome.
