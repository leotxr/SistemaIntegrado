# AGENTS.md - Padrões Arquiteturais e de Desenvolvimento

> Este documento define a fonte oficial de padrões arquiteturais e práticas de desenvolvimento para o projeto **SistemaIntegrado**.
> 
> Toda nova implementação, refatoração ou sugestão **DEVE** obrigatoriamente seguir as regras definidas aqui.

## 1. Princípios Fundamentais

Este projeto segue uma estratégia de **modernização contínua** de uma arquitetura legada, adotando gradualmente:

- **Clean Architecture** - Separação clara de responsabilidades
- **SOLID** - Código simples, testável e manutenível
- **Separation of Concerns** - Cada camada tem uma responsabilidade única
- **Domain Driven Design** (quando aplicável) - Modelagem alinhada com domínio
- **Baixo Acoplamento, Alta Coesão** - Componentes independentes e focados

### Estrutura Tecnológica

```
Stack: Laravel 9 + Livewire 2 + Alpine.js + TailwindCSS
Module System: nwidart/laravel-modules
Auth/Permission: Spatie (Roles & Permissions)
PHP Version: 8.0+
Database: MySQL
```

---

## 1.5 Simplicidade, Funcionalidade e Economia de Recursos

Este projeto preza por **código simples, funcional e econômico**.

### Princípio: Simplicidade é Elegância

```
Simples ≠ Fácil
Código simples é fácil de entender, manter e evoluir.
Código complexo é uma dívida técnica que cresce exponencialmente.
```

**Regras de Ouro:**

- ✅ **Código legível é mais importante que código conciso**
  - Prefira `getName()` a `gN()`
  - Prefira variáveis nomeadas a expressões inline complexas
  - Adicione comentários em lógica não-óbvia

- ✅ **Escolha soluções simples primeiro**
  - Uma query bem escrita é melhor que um ORM complexo
  - Um método simples é melhor que design patterns excessivos
  - Se não entende em 30 segundos, simplifique

- ✅ **Evite sobre-engenharia**
  - Não crie abstrações para casos que ainda não existem
  - YAGNI: You Aren't Gonna Need It
  - Refatore quando a necessidade real aparecer

- ✅ **Código funcional primeiro, otimização depois**
  - Comece simples e funcional
  - Meça performance antes de otimizar
  - 90% dos problemas de performance são N+1 queries e eager loading

**Exemplos:**

```php
// ✅ BOM - Simples e funcional
public function getActiveCustomers()
{
    return Customer::where('active', true)
        ->orderBy('name')
        ->get();
}

// ❌ RUIM - Sobre-engenheirado
public function getActiveCustomers()
{
    return $this->applyFilters(
        $this->applyScopes(
            $this->buildQuery()
        )
    )->execute();
}

// ✅ BOM - Legível
$total = 0;
foreach ($orders as $order) {
    $total += $order->amount;
}

// ❌ RUIM - Conciso demais
$total = array_reduce($orders, fn($sum, $o) => $sum + $o->amount, 0);
```

---

### Economia de Créditos e Tokens

O projeto respeita e valoriza a **economia de recursos computacionais** (tokens/créditos de APIs e processamento).

**Princípios:**

1. **Evite processamento desnecessário**
   - Não processe dados que não serão usados
   - Lazy load apenas o necessário
   - Cancele operações longas quando possível

2. **Optimize queries antes de tudo**
   - N+1 é o problema #1 de performance
   - Use eager loading: `with('relation')`
   - Use índices de banco de dados
   - Avoid Select all columns: `select('id', 'name', 'email')`

3. **Cache de forma inteligente**
   - Cache resultados custosos (cálculos, APIs externas)
   - Invalide cache quando dados mudam
   - Use cache de banco de dados (query caching)
   - Use cache de HTTP (browser/CDN)

4. **Lazy loading em listas grandes**
   - Use paginação obrigatória para dados > 100 items
   - Use search/filters antes de listar
   - Carregue dados sob demanda (scroll infinito com cuidado)

5. **Minimize requisições HTTP**
   - Agrupe múltiplas ações em uma requisição
   - Use GraphQL se tiver muitas consultas diferentes
   - Evite carregamento de recursos não-críticos acima da dobra

6. **Simplifique antes de reutilizar**
   - Uma função simples é melhor que abstração genérica
   - Acople localmente, desacople globalmente
   - Reutilize apenas quando claramente se repetem (3+ usos)

**Padrões Recomendados:**

```php
// ✅ BOM - Economia de tokens
class CustomerRepository
{
    // Selecione apenas colunas necessárias
    public function getList(): Collection
    {
        return Customer::select('id', 'name', 'email')
            ->where('active', true)
            ->paginate(15); // Paginação obrigatória
    }

    // Use eager loading
    public function findWithOrders(int $id): Customer
    {
        return Customer::with('orders:id,customer_id,amount')
            ->findOrFail($id);
    }

    // Cache resultados custosos
    public function getStats(): array
    {
        return Cache::remember('customer_stats', 3600, function () {
            return [
                'total' => Customer::count(),
                'active' => Customer::active()->count(),
                'revenue' => Order::sum('amount'),
            ];
        });
    }
}

// ❌ RUIM - Desperdício de tokens
class CustomerRepository
{
    public function getList(): Collection
    {
        // Carrega todas as colunas + relações
        return Customer::with('orders', 'documents', 'payments')
            ->get(); // Sem paginação, pode carregar milhares
    }

    public function findWithOrders(int $id): Customer
    {
        // Sem eager loading = N+1 query
        $customer = Customer::find($id);
        // Depois vai fazer query para cada order
        return $customer;
    }

    public function getStats(): array
    {
        // Recalcula TODA VEZ
        return [
            'total' => Customer::count(), // Query
            'active' => Customer::active()->count(), // Query
            'revenue' => Order::sum('amount'), // Query
        ];
    }
}
```

**Checklist de Economia:**

- [ ] Queries otimizadas (eager loading, índices, paginação)
- [ ] Sem processamento desnecessário (lazy load)
- [ ] Cache implementado para operações custosas
- [ ] Requisições HTTP minimizadas
- [ ] Código simples e legível (evita retrabalho)
- [ ] Testes passando (evita bugs em produção)

---

## 2. Arquitetura por Camada

### 2.1 Controllers - Extremamente Simples

**Responsabilidades PERMITIDAS:**

- ✅ Receber requisições HTTP
- ✅ Invocar Policies/Gates para autorização
- ✅ Chamar Services para processar lógica
- ✅ Retornar Responses (view, redirect, JSON)
- ✅ Validação via Form Requests

**Responsabilidades PROIBIDAS:**

- ❌ Queries Eloquent diretas
- ❌ Lógica de negócio
- ❌ Cálculos
- ❌ Integrações externas
- ❌ Manipulação de dados complexa
- ❌ $request->validate() (usar Form Requests)
- ❌ DB::table(), DB::query() diretos

**Padrão Esperado:**

```php
// ✅ BOM
public function store(StoreCustomerRequest $request)
{
    $this->authorize('create', Customer::class);
    
    $customer = $this->customerService->create(
        $request->validated()
    );

    return redirect()->route('customers.show', $customer)
        ->with('success', 'Cliente criado com sucesso');
}

// ❌ RUIM
public function store(Request $request)
{
    $request->validate(['name' => 'required']);
    
    $customer = Customer::create([
        'name' => $request->name,
        'email' => $request->email,
    ]);
    
    if ($customer->email_exists()) { // Lógica no controller!
        // ...
    }
}
```

---

### 2.2 Services - Regras de Negócio

**Responsabilidades:**

- ✅ Processos de negócio (casos de uso)
- ✅ Regras corporativas
- ✅ Orquestração entre Repositories
- ✅ Integrações externas
- ✅ Transações em banco
- ✅ Disparos de Eventos
- ✅ Chamadas de APIs externas

**Responsabilidades PROIBIDAS:**

- ❌ Queries diretas ao banco (delegar para Repository)
- ❌ Lógica HTTP/Web
- ❌ Conhecimento de Request/Response
- ❌ Conhecimento de Livewire/Views

**Organização dos métodos de orquestração:**

- ✅ O método público do caso de uso deve narrar o fluxo em alto nível: preparar, persistir,
  finalizar e notificar.
- ✅ Extrair operações coesas para métodos privados quando representarem um conceito de
  negócio ou infraestrutura próprio, como anexos, auditoria, pausa inicial, mensagens,
  limpeza de arquivos ou notificações.
- ✅ Preferir métodos pequenos, com uma responsabilidade e nomes que expliquem a intenção.
- ✅ Manter o conjunto do caso de uso na mesma classe enquanto os métodos não forem
  reutilizados fora dela.
- ✅ Nomear o Service pelo caso de uso quando ele tiver regras e transações próprias
  (`CreateTicketService`, `UpdateTicketService`, `DeleteTicketService`), em vez de
  concentrar fluxos distintos em um `TicketService` genérico.
- ❌ Não extrair métodos apenas por causa de cada `if`, nem criar novos Services para
  trechos usados somente uma vez.
- ❌ Não dividir detalhes relacionados em tantos métodos ou classes que o fluxo deixe de
  ser compreensível.

> Regra: extrair por significado e responsabilidade, não apenas por quantidade de linhas
> ou de condicionais. O método principal deve orquestrar; os métodos privados devem executar
> uma etapa bem definida.

**Padrão Esperado:**

```php
namespace Modules\Customer\Services;

use Modules\Customer\Repositories\CustomerRepository;
use Modules\Customer\Events\CustomerCreated;

class CustomerService
{
    public function __construct(
        private CustomerRepository $repository,
        private NotificationService $notification
    ) {}

    public function create(array $data): Customer
    {
        return DB::transaction(function () use ($data) {
            $customer = $this->repository->create($data);
            
            $this->notification->sendWelcome($customer);
            CustomerCreated::dispatch($customer);
            
            return $customer;
        });
    }

    public function update(int $id, array $data): Customer
    {
        $customer = $this->repository->findById($id);
        
        return $this->repository->update($customer, $data);
    }

    public function delete(int $id): bool
    {
        return $this->repository->delete($id);
    }
}
```

---

### 2.3 Repositories - Acesso a Dados

**Responsabilidades:**

- ✅ CRUD (Create, Read, Update, Delete)
- ✅ Filtros e buscas
- ✅ Paginação
- ✅ Relatórios e agregações
- ✅ Eager loading
- ✅ Queries complexas
- ✅ Cache de queries

**Responsabilidades PROIBIDAS:**

- ❌ Lógica de negócio
- ❌ Transformação de dados (use DTOs/Collections)
- ❌ Conhecimento de requisições HTTP
- ❌ Conhecimento de Views/Livewire

**Padrão Esperado:**

```php
namespace Modules\Customer\Repositories;

interface CustomerRepositoryInterface
{
    public function findById(int $id): ?Customer;
    public function findByEmail(string $email): ?Customer;
    public function getActiveCustomers(): Collection;
    public function getCustomersByDateRange(string $startDate, string $endDate): Collection;
    public function create(array $data): Customer;
    public function update(Customer $customer, array $data): Customer;
    public function delete(int $id): bool;
}

class CustomerRepository implements CustomerRepositoryInterface
{
    public function findById(int $id): ?Customer
    {
        return Customer::with('orders', 'documents')
            ->find($id);
    }

    public function getActiveCustomers(): Collection
    {
        return Customer::where('active', true)
            ->with('orders')
            ->orderBy('name')
            ->get();
    }

    public function create(array $data): Customer
    {
        return Customer::create($data);
    }

    public function update(Customer $customer, array $data): Customer
    {
        $customer->update($data);
        return $customer->refresh();
    }

    public function delete(int $id): bool
    {
        return Customer::destroy($id) > 0;
    }
}
```

---

### 2.4 Models/Entities - Apenas Domínio

**Responsabilidades:**

- ✅ Relacionamentos (hasMany, belongsTo, etc)
- ✅ Scopes simples (whereActive, whereDeleted, etc)
- ✅ Accessors & Mutators (getters/setters)
- ✅ Casts de tipos
- ✅ Regras de mass assignment ($fillable)
- ✅ Soft deletes

**Responsabilidades PROIBIDAS:**

- ❌ Lógica de negócio complexa
- ❌ Integrações externas
- ❌ Queries avançadas (delegar para Repository)
- ❌ Transformação de dados complexa
- ❌ Métodos estáticos com lógica de negócio
- ❌ Conhecimento de HTTP/Web

**Padrão Esperado:**

```php
namespace Modules\Customer\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'email', 'phone', 'active'];

    protected $casts = [
        'active' => 'boolean',
        'created_at' => 'datetime',
    ];

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }

    public function scopeByEmail($query, string $email)
    {
        return $query->where('email', $email);
    }
}
```

---

### 2.5 Form Requests - Validação

**Obrigatório para toda entrada de dados.**

**Padrão:**

```php
namespace Modules\Customer\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Customer::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:customers'],
            'phone' => ['nullable', 'string', 'regex:/^\d{10,}$/'],
            'active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'O nome é obrigatório',
            'email.unique' => 'Este email já está registrado',
        ];
    }
}
```

---

### 2.6 Livewire Components - Interface Interativa

**Responsabilidades:**

- ✅ Renderizar views
- ✅ Reagir a eventos do usuário
- ✅ Validar inputs com rules
- ✅ Chamar Services para lógica
- ✅ Emitir eventos para atualização

**Responsabilidades PROIBIDAS:**

- ❌ Queries diretas ao banco
- ❌ Lógica de negócio complexa (delegar para Services)
- ❌ Manipulação direta de Eloquent
- ❌ Conhecimento de outras views/componentes
- ❌ Estado global (use Store pattern se necessário)

**Padrão Esperado:**

```php
namespace Modules\Customer\Livewire;

use Livewire\Component;
use Modules\Customer\Services\CustomerService;
use Modules\Customer\Entities\Customer;

class CustomerForm extends Component
{
    public Customer $customer;
    public string $name = '';
    public string $email = '';
    
    protected $rules = [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email'],
    ];

    public function __construct(private CustomerService $service) {}

    public function save()
    {
        $this->validate();

        $this->service->create([
            'name' => $this->name,
            'email' => $this->email,
        ]);

        $this->dispatch('customer-saved');
        $this->reset(['name', 'email']);
    }

    public function render()
    {
        return view('customer::livewire.customer-form');
    }
}
```

---

### 2.7 Policies - Autorização

**Padrão com Spatie Permission:**

```php
namespace Modules\Customer\Policies;

use App\Models\User;
use Modules\Customer\Entities\Customer;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('view-customers');
    }

    public function view(User $user, Customer $customer): bool
    {
        return $user->hasPermissionTo('view-customers') 
            && $user->id === $customer->user_id;
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('create-customers');
    }

    public function update(User $user, Customer $customer): bool
    {
        return $user->hasPermissionTo('edit-customers')
            && $user->id === $customer->user_id;
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $user->hasPermissionTo('delete-customers');
    }
}
```

---

## 3. Estrutura Recomendada de Módulos

```
Modules/NomeModulo/
├── Http/
│   ├── Controllers/
│   │   ├── NomeController.php
│   │   └── OutroController.php
│   ├── Livewire/
│   │   ├── Forms/
│   │   ├── Reports/
│   │   ├── Dashboard/
│   │   └── Utils/
│   ├── Requests/
│   │   ├── StoreNomeRequest.php
│   │   └── UpdateNomeRequest.php
│   └── Middleware/
│       └── CheckPermission.php
│
├── Services/
│   ├── NomeService.php
│   └── OutroService.php
│
├── Repositories/
│   ├── Contracts/
│   │   └── NomeRepositoryInterface.php
│   └── NomeRepository.php
│
├── Entities/
│   ├── Nome.php
│   └── Outro.php
│
├── Policies/
│   ├── NomePolicy.php
│   └── OutroPolicy.php
│
├── Events/
│   ├── NomeCriado.php
│   └── NomeAtualizado.php
│
├── Listeners/
│   └── LogNomeCriadoListener.php
│
├── Database/
│   ├── Migrations/
│   ├── Seeders/
│   └── factories/
│
├── Exports/
│   └── NomeExport.php
│
├── View/
│   └── Components/
│       └── NomeComponent.php
│
├── Resources/
│   ├── lang/
│   └── views/
│       ├── layouts/
│       ├── livewire/
│       └── components/
│
├── Routes/
│   ├── web.php
│   └── api.php
│
├── Config/
│   └── config.php
│
├── Providers/
│   ├── NomeServiceProvider.php
│   └── RouteServiceProvider.php
│
├── Tests/
│   ├── Unit/
│   └── Feature/
│
└── README.md
```

---

## 4. Dependency Injection

**Obrigatório em toda nova implementação.**

### Padrão Correto

```php
// ✅ BOM
class CustomerController extends Controller
{
    public function __construct(
        private CustomerService $service,
        private CustomerRepository $repository
    ) {}

    public function store(StoreCustomerRequest $request)
    {
        $customer = $this->service->create($request->validated());
        return redirect()->route('customers.show', $customer);
    }
}

// ❌ RUIM
class CustomerController extends Controller
{
    public function store(Request $request)
    {
        $service = new CustomerService(); // Acoplamento!
        $customer = $service->create($request->all());
    }
}
```

### Registrar Bindings no Service Provider

```php
namespace Modules\Customer\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Customer\Repositories\CustomerRepository;
use Modules\Customer\Repositories\Contracts\CustomerRepositoryInterface;

class CustomerServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->bind(
            CustomerRepositoryInterface::class,
            CustomerRepository::class
        );
    }

    public function boot()
    {
        //
    }
}
```

---

## 5. Segurança

### 5.1 Validação de Inputs

✅ **SEMPRE usar Form Requests:**

```php
class StoreCustomerRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:customers'],
        ];
    }
}
```

❌ **NUNCA usar validação inline:**

```php
// Ruim
$request->validate([...]);
$data = $request->all(); // Mass assignment!
```

### 5.2 Mass Assignment

✅ **SEMPRE usar $fillable ou $guarded:**

```php
protected $fillable = ['name', 'email', 'active'];
// OU
protected $guarded = ['id', 'password'];
```

### 5.3 SQL Injection Prevention

✅ **SEMPRE usar Query Builder ou Eloquent:**

```php
// ✅ BOM - Parametrizado
Customer::where('name', $name)->get();
DB::table('customers')->where('id', $id)->first();

// ❌ RUIM - Concatenação
DB::select("SELECT * FROM customers WHERE id = $id");
DB::raw("SELECT * FROM customers WHERE name = '$name'");
```

### 5.4 XSS Prevention

✅ **SEMPRE usar {{ }} em Blade (escapado):**

```blade
<!-- ✅ BOM - Escapado automaticamente -->
<p>{{ $customer->name }}</p>

<!-- ❌ RUIM - Sem escape -->
<p>{!! $customer->name !!}</p>

<!-- ❌ RUIM - Concatenação direta -->
<p><?php echo $customer->name; ?></p>
```

### 5.5 Autorização com Policies

✅ **SEMPRE verificar permissões:**

```php
// No Controller
$this->authorize('update', $customer);

// No Livewire
public function delete()
{
    $this->authorize('delete', $this->customer);
    $this->service->delete($this->customer->id);
}
```

### 5.6 File Upload Security

✅ **SEMPRE validar tipo e tamanho:**

```php
public function rules(): array
{
    return [
        'document' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        'image' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
    ];
}
```

### 5.7 CSRF Protection

✅ **Livewire e Forms protegem automaticamente**

```blade
<!-- Desnecessário em Livewire -->
<!-- Blade form automático: -->
@csrf
```

---

## 6. Performance

### 6.1 N+1 Query Prevention

❌ **RUIM:**

```php
$customers = Customer::all();
foreach ($customers as $customer) {
    echo $customer->group->name; // Query por cliente!
}
```

✅ **BOM:**

```php
$customers = Customer::with('group')->get();
foreach ($customers as $customer) {
    echo $customer->group->name; // Uma query
}
```

### 6.2 Pagination

✅ **Use paginação em listas grandes:**

```php
// Repository
public function getPaginated(int $perPage = 15)
{
    return Customer::with('group')
        ->paginate($perPage);
}

// Livewire
use Livewire\WithPagination;

class CustomerList extends Component
{
    use WithPagination;
    
    public function render()
    {
        return view('customer::livewire.list', [
            'customers' => $this->repository->getPaginated(15)
        ]);
    }
}
```

### 6.3 Lazy Loading em Livewire

```php
class CustomerList extends Component
{
    use WithPagination;
    
    public function render()
    {
        return view('customer::livewire.list', [
            'customers' => Customer::with('group', 'orders')
                ->paginate(15)
        ]);
    }
}
```

### 6.4 Database Indexing

✅ **Indices em colunas frequentemente buscadas:**

```php
class CreateCustomersTable extends Migration
{
    public function up()
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->index();
            $table->string('email')->unique();
            $table->foreignId('group_id')
                ->constrained('user_groups')
                ->index();
            $table->timestamps();
        });
    }
}
```

---

## 7. Testes

### 7.1 Testes Unitários (Services)

```php
namespace Modules\Customer\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Modules\Customer\Services\CustomerService;
use Modules\Customer\Repositories\CustomerRepository;

class CustomerServiceTest extends TestCase
{
    private CustomerService $service;
    private CustomerRepository $repository;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(CustomerRepository::class);
        $this->service = new CustomerService($this->repository);
    }

    public function test_create_customer()
    {
        $data = ['name' => 'John Doe', 'email' => 'john@example.com'];
        
        $this->repository->expects($this->once())
            ->method('create')
            ->with($data)
            ->willReturn(new Customer($data));

        $customer = $this->service->create($data);

        $this->assertEquals('John Doe', $customer->name);
    }
}
```

### 7.2 Testes de Feature (Integração)

```php
namespace Modules\Customer\Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Modules\Customer\Entities\Customer;

class CreateCustomerTest extends TestCase
{
    public function test_customer_can_be_created()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post('/customers', [
                'name' => 'John Doe',
                'email' => 'john@example.com',
            ]);

        $response->assertRedirect('/customers');
        $this->assertDatabaseHas('customers', ['email' => 'john@example.com']);
    }
}
```

---

## 8. Nomenclatura

### 8.1 Classes

```php
// ✅ BOM - PascalCase
class CustomerService
class CreateCustomerRequest
class CustomerRepository
class CustomerPolicy
class NonConformity  // Exceção: siglas e nomes compostos

// ❌ RUIM
class customer_service
class createCustomer
```

### 8.2 Métodos

```php
// ✅ BOM - camelCase
public function create()
public function findById()
public function getActiveCustomers()
public function markAsDeleted()

// ❌ RUIM
public function Create()
public function find_by_id()
public function get_active_customers()
```

### 8.3 Propriedades

```php
// ✅ BOM - camelCase
private CustomerService $service;
public string $email;
protected array $fillable;

// ❌ RUIM
private $customerService;
public $Email;
```

### 8.4 Constantes

```php
// ✅ BOM - UPPER_SNAKE_CASE
const DEFAULT_PAGE_SIZE = 15;
const MAX_UPLOAD_SIZE = 10485760; // 10MB

// ❌ RUIM
const defaultPageSize = 15;
const max_upload_size = 10485760;
```

---

## 9. Regras para Refatorações

Toda refatoração **DEVE** responder "SIM" para:

1. ✅ O código ficou **mais simples**?
2. ✅ O código ficou **mais seguro**?
3. ✅ O código ficou **mais testável**?
4. ✅ O código ficou **menos acoplado**?
5. ✅ O código segue **SOLID**?
6. ✅ O código está mais próximo de **Clean Architecture**?

Se qualquer resposta for "NÃO", **proponha uma abordagem melhor** antes de implementar.

---

## 10. Checklist de Implementação

Antes de enviar qualquer Pull Request:

- [ ] Seguiu o padrão de camadas (Controller → Service → Repository → Model)
- [ ] Usou Form Requests para validação
- [ ] Implementou Dependency Injection
- [ ] Criou/Atualizou Policies para autorização
- [ ] Sem queries diretas nos Controllers/Livewire
- [ ] Sem lógica complexa nos Models
- [ ] Validou segurança (XSS, SQL Injection, CSRF)
- [ ] Resolveu problemas N+1
- [ ] Escreveu testes (Unit + Feature)
- [ ] Documentação atualizada
- [ ] Responde "SIM" para todos os 6 critérios de refatoração
- [ ] Sem code duplications

---

## 11. Referências

- [Laravel Documentation](https://laravel.com/docs)
- [Spatie Permission](https://github.com/spatie/laravel-permission)
- [Livewire 2 Documentation](https://livewire.laravel.com)
- [Clean Architecture in Laravel](https://stitcher.io/blog/clean-code-laravel)
- [SOLID Principles](https://en.wikipedia.org/wiki/SOLID)
- [PHP PSR Standards](https://www.php-fig.org/psr/)

---

**Última atualização:** 2026-11-28  
**Responsável:** Software Architecture Team  
**Versão:** 1.0 - Initial Definition
