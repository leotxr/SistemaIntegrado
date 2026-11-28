# IMPLEMENTATION-QUICK-START.md - Começar Implementação

> Este arquivo fornece um guia prático passo-a-passo para começar a modernizar a arquitetura.

## 🎯 Pré-Requisitos

- [ ] Leu `AGENTS.md` completamente
- [ ] Leu `docs/architecture.md`
- [ ] Leu `docs/refactoring-roadmap.md`
- [ ] Leu `docs/security-audit.md` e executou remediações
- [ ] Acesso ao repositório
- [ ] PHP 8.0+, Composer, Laravel CLI

---

## 🚀 Fase 1 - Setup (2-3 horas)

### Passo 1.1 - Criar Estrutura Base

```bash
# Criar diretórios padrão no app
mkdir -p app/{Services,Repositories,Contracts,Policies}

# Criar exemplo de trait base
touch app/Repositories/BaseRepository.php
touch app/Repositories/Contracts/RepositoryInterface.php
```

### Passo 1.2 - Implementar BaseRepository

**Arquivo:** `app/Repositories/BaseRepository.php`

```php
<?php

namespace App\Repositories;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

abstract class BaseRepository
{
    protected Model $model;

    abstract protected function getModel(): string;

    public function __construct()
    {
        $this->model = app($this->getModel());
    }

    public function create(array $data): Model
    {
        return $this->model->create($data);
    }

    public function findById(int $id): ?Model
    {
        return $this->model->find($id);
    }

    public function getAll(): Collection
    {
        return $this->model->all();
    }

    public function update(Model $model, array $data): Model
    {
        $model->update($data);
        return $model->refresh();
    }

    public function delete(int $id): bool
    {
        return $this->model->destroy($id) > 0;
    }

    public function paginate(int $perPage = 15)
    {
        return $this->model->paginate($perPage);
    }
}
```

### Passo 1.3 - Criar RepositoryInterface

**Arquivo:** `app/Repositories/Contracts/RepositoryInterface.php`

```php
<?php

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Model;

interface RepositoryInterface
{
    public function create(array $data): Model;

    public function findById(int $id): ?Model;

    public function getAll();

    public function update(Model $model, array $data): Model;

    public function delete(int $id): bool;

    public function paginate(int $perPage = 15);
}
```

### Passo 1.4 - Testar Setup

```bash
# Verificar estrutura criada
tree app/Repositories/
# Deve mostrar:
# ├── BaseRepository.php
# └── Contracts/
#     └── RepositoryInterface.php

# Executar testes
php artisan tinker
# Testar namespace existe
>>> class_exists('App\Repositories\BaseRepository')
=> true
```

---

## 📋 Fase 2 - Módulo Piloto: Estoque (3-4 dias)

### Passo 2.1 - Análise

```bash
# Explorar módulo Estoque
cd Modules/Estoque

# Ver estrutura atual
find . -name "*.php" | head -20

# Listar files importantes
ls Http/Controllers/
ls Entities/
ls Routes/
```

**Documentar:**
- Controllers encontrados
- Queries e lógica
- Dependências
- O que é Estoque?

### Passo 2.2 - Criar Estrutura

```bash
# Criar diretórios em Estoque
cd Modules/Estoque

mkdir -p Services
mkdir -p Repositories/Contracts
mkdir -p Policies

# Criar arquivo exemplo
touch Services/EstoqueService.php
touch Repositories/EstoqueRepository.php
touch Repositories/Contracts/EstoqueRepositoryInterface.php
touch Policies/EstoquePolicy.php

echo "Estrutura criada"
```

### Passo 2.3 - Criar Entity/Model

**Arquivo:** `Modules/Estoque/Entities/Estoque.php`

```php
<?php

namespace Modules\Estoque\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Estoque extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'quantity',
        'unit_price',
        'active'
    ];

    protected $casts = [
        'active' => 'boolean',
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
    ];

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }
}
```

### Passo 2.4 - Criar Form Request

**Arquivo:** `Modules/Estoque/Http/Requests/StoreEstoqueRequest.php`

```php
<?php

namespace Modules\Estoque\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Estoque\Entities\Estoque;

class StoreEstoqueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Estoque::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'quantity' => ['required', 'integer', 'min:0'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'O nome é obrigatório',
            'quantity.required' => 'A quantidade é obrigatória',
            'unit_price.required' => 'O preço é obrigatório',
        ];
    }
}
```

**Arquivo:** `Modules/Estoque/Http/Requests/UpdateEstoqueRequest.php`

```php
<?php

namespace Modules\Estoque\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Estoque\Entities\Estoque;

class UpdateEstoqueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('estoque'));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'quantity' => ['required', 'integer', 'min:0'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'active' => ['boolean'],
        ];
    }
}
```

### Passo 2.5 - Criar Repository

**Arquivo:** `Modules/Estoque/Repositories/Contracts/EstoqueRepositoryInterface.php`

```php
<?php

namespace Modules\Estoque\Repositories\Contracts;

use App\Repositories\Contracts\RepositoryInterface;
use Modules\Estoque\Entities\Estoque;
use Illuminate\Pagination\Paginator;

interface EstoqueRepositoryInterface extends RepositoryInterface
{
    public function getActiveEstoque(): \Illuminate\Support\Collection;

    public function findByName(string $name): ?Estoque;

    public function getLowStockItems(int $threshold = 10): \Illuminate\Support\Collection;

    public function paginateActive(int $perPage = 15): Paginator;
}
```

**Arquivo:** `Modules/Estoque/Repositories/EstoqueRepository.php`

```php
<?php

namespace Modules\Estoque\Repositories;

use App\Repositories\BaseRepository;
use Modules\Estoque\Entities\Estoque;
use Modules\Estoque\Repositories\Contracts\EstoqueRepositoryInterface;

class EstoqueRepository extends BaseRepository implements EstoqueRepositoryInterface
{
    protected function getModel(): string
    {
        return Estoque::class;
    }

    public function getActiveEstoque(): \Illuminate\Support\Collection
    {
        return $this->model->active()->get();
    }

    public function findByName(string $name): ?Estoque
    {
        return $this->model->where('name', 'like', "%$name%")->first();
    }

    public function getLowStockItems(int $threshold = 10): \Illuminate\Support\Collection
    {
        return $this->model->where('quantity', '<=', $threshold)->get();
    }

    public function paginateActive(int $perPage = 15)
    {
        return $this->model->active()->paginate($perPage);
    }
}
```

### Passo 2.6 - Criar Service

**Arquivo:** `Modules/Estoque/Services/EstoqueService.php`

```php
<?php

namespace Modules\Estoque\Services;

use Modules\Estoque\Repositories\Contracts\EstoqueRepositoryInterface;
use Modules\Estoque\Entities\Estoque;
use Illuminate\Support\Facades\DB;

class EstoqueService
{
    public function __construct(
        private EstoqueRepositoryInterface $repository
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
            if (!$estoque) {
                throw new \Exception('Estoque não encontrado');
            }
            return $this->repository->update($estoque, $data);
        });
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            return $this->repository->delete($id);
        });
    }

    public function getActiveEstoque()
    {
        return $this->repository->getActiveEstoque();
    }

    public function getLowStockAlert()
    {
        return $this->repository->getLowStockItems();
    }
}
```

### Passo 2.7 - Criar Policy

**Arquivo:** `Modules/Estoque/Policies/EstoquePolicy.php`

```php
<?php

namespace Modules\Estoque\Policies;

use App\Models\User;
use Modules\Estoque\Entities\Estoque;

class EstoquePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('view-estoque');
    }

    public function view(User $user, Estoque $estoque): bool
    {
        return $user->hasPermissionTo('view-estoque');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('create-estoque');
    }

    public function update(User $user, Estoque $estoque): bool
    {
        return $user->hasPermissionTo('edit-estoque');
    }

    public function delete(User $user, Estoque $estoque): bool
    {
        return $user->hasPermissionTo('delete-estoque');
    }
}
```

### Passo 2.8 - Registrar Service Provider

**Arquivo:** `Modules/Estoque/Providers/EstoqueServiceProvider.php`

```php
<?php

namespace Modules\Estoque\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Estoque\Repositories\EstoqueRepository;
use Modules\Estoque\Repositories\Contracts\EstoqueRepositoryInterface;

class EstoqueServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->bind(
            EstoqueRepositoryInterface::class,
            EstoqueRepository::class
        );
    }

    public function boot()
    {
        // Register policy
        \Illuminate\Support\Facades\Gate::policy(
            \Modules\Estoque\Entities\Estoque::class,
            \Modules\Estoque\Policies\EstoquePolicy::class
        );
    }
}
```

### Passo 2.9 - Refatorar Controller

**Antes:**
```php
public function store(Request $request)
{
    $request->validate(['name' => 'required']);
    Estoque::create($request->all());
    return redirect('/estoque');
}
```

**Depois:**
```php
<?php

namespace Modules\Estoque\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Estoque\Services\EstoqueService;
use Modules\Estoque\Http\Requests\StoreEstoqueRequest;
use Modules\Estoque\Entities\Estoque;

class EstoqueController extends Controller
{
    public function __construct(private EstoqueService $service) {}

    public function index()
    {
        $this->authorize('viewAny', Estoque::class);
        $estoques = $this->service->getActiveEstoque();
        return view('estoque::index', compact('estoques'));
    }

    public function create()
    {
        $this->authorize('create', Estoque::class);
        return view('estoque::create');
    }

    public function store(StoreEstoqueRequest $request)
    {
        $estoque = $this->service->create($request->validated());
        return redirect()->route('estoque.show', $estoque)
            ->with('success', 'Estoque criado com sucesso!');
    }

    public function show(Estoque $estoque)
    {
        $this->authorize('view', $estoque);
        return view('estoque::show', compact('estoque'));
    }

    public function edit(Estoque $estoque)
    {
        $this->authorize('update', $estoque);
        return view('estoque::edit', compact('estoque'));
    }

    public function update(UpdateEstoqueRequest $request, Estoque $estoque)
    {
        $estoque = $this->service->update($estoque->id, $request->validated());
        return redirect()->route('estoque.show', $estoque)
            ->with('success', 'Estoque atualizado com sucesso!');
    }

    public function destroy(Estoque $estoque)
    {
        $this->authorize('delete', $estoque);
        $this->service->delete($estoque->id);
        return redirect()->route('estoque.index')
            ->with('success', 'Estoque removido com sucesso!');
    }
}
```

### Passo 2.10 - Criar Testes

**Arquivo:** `Modules/Estoque/Tests/Unit/Services/EstoqueServiceTest.php`

```php
<?php

namespace Modules\Estoque\Tests\Unit\Services;

use Tests\TestCase;
use Modules\Estoque\Services\EstoqueService;
use Modules\Estoque\Repositories\Contracts\EstoqueRepositoryInterface;
use Modules\Estoque\Entities\Estoque;

class EstoqueServiceTest extends TestCase
{
    private EstoqueService $service;
    private EstoqueRepositoryInterface $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app(EstoqueRepositoryInterface::class);
        $this->service = new EstoqueService($this->repository);
    }

    public function test_create_estoque()
    {
        $data = [
            'name' => 'Teste Item',
            'quantity' => 10,
            'unit_price' => 99.99,
            'active' => true
        ];

        $estoque = $this->service->create($data);

        $this->assertInstanceOf(Estoque::class, $estoque);
        $this->assertDatabaseHas('estoques', $data);
    }

    public function test_update_estoque()
    {
        $estoque = Estoque::factory()->create();
        $newData = ['name' => 'Updated Name', 'quantity' => 20];

        $updated = $this->service->update($estoque->id, $newData);

        $this->assertEquals('Updated Name', $updated->name);
        $this->assertEquals(20, $updated->quantity);
    }

    public function test_delete_estoque()
    {
        $estoque = Estoque::factory()->create();

        $result = $this->service->delete($estoque->id);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('estoques', ['id' => $estoque->id]);
    }
}
```

### Passo 2.11 - Executar e Verificar

```bash
# Testar autoload
php artisan tinker
>>> class_exists('Modules\Estoque\Services\EstoqueService')
=> true

# Executar migrations (se houver)
php artisan migrate --path=Modules/Estoque/Database/Migrations

# Executar testes
php artisan test Modules/Estoque/Tests/Unit/Services/EstoqueServiceTest

# Verificar routes
php artisan route:list | grep estoque
```

---

## ✅ Próximos Passos

Após completar Estoque:

1. **Code Review** - Revisar com time
2. **Deploy em Staging** - Validar
3. **Deploy em Produção** - Se aprovado
4. **Documentar** - Lições aprendidas
5. **Próximo Módulo** - Seguir com Recepcao

---

## 🆘 Troubleshooting

### Namespace não encontrado

```bash
# Atualizar composer
composer dump-autoload -o
```

### Migration não funciona

```bash
# Verificar se migration existe
ls Modules/Estoque/Database/Migrations/

# Se não existir, criar
php artisan make:migration create_estoques_table --path=Modules/Estoque/Database/Migrations
```

### Service não é injetado

```bash
# Verificar Service Provider está registrado
php artisan tinker
>>> app(EstoqueRepositoryInterface::class)
# Deve instanciar sem erro
```

---

**Versão:** 1.0  
**Atualizado:** 2026-11-28  
**Autor:** Software Architecture Team
