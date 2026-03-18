# SortedLinkedList

A type-safe sorted linked list library for PHP that holds either `int` or `string` values, but never both in the same instance. Built with PHPStan generics for compile-time type safety and runtime validation.

Includes a REST API, Doctrine ORM persistence, Next.js frontend, and full Docker development environment.

## Requirements

- Docker & Docker Compose

## Quick Start

```bash
# Start all containers (PHP 8.4 Apache, MySQL 8.0, Node.js)
docker compose up -d

# Install PHP dependencies
docker compose exec web composer install

# Run database migrations
docker compose exec web bin/console doctrine:migrations:migrate --no-interaction

# Install Swagger UI assets
docker compose exec web bin/console assets:install

# Run all quality checks (PHPStan + PHPCS + PHPUnit)
docker compose exec web composer check
```

The application is available at:
- **Frontend**: http://localhost:3001
- **API**: http://localhost:8080/api/lists
- **Swagger UI**: http://localhost:8080/api/doc

## Architecture

```
src/
├── Controller/          # Thin HTTP layer with OpenAPI attributes
├── Dto/                 # Readonly DTOs (ListSummary, ListDetail)
├── Entity/              # Doctrine ORM entities
├── Exception/           # Domain exceptions with named constructors
├── Repository/          # Data access layer (interface + implementation)
├── Service/             # Business logic (SortedListService)
├── Kernel.php
├── Node.php             # Linked list node (@internal)
├── NodeIterator.php     # Lazy Iterator implementation
├── SortedLinkedList.php # Core data structure with @template generics
└── ValueType.php        # Backed enum (int|string)
```

**Design Patterns**: Service Layer, Repository (with interface for testability), DTOs, Domain Exceptions, Dependency Inversion.

## Usage

### In-Memory SortedLinkedList

```php
use ShipMonk\SortedLinkedList\SortedLinkedList;

// Integer list - values are always kept sorted
$integers = SortedLinkedList::ofIntegers();
$integers->add(3)->add(1)->add(2);

$integers->toArray();   // [1, 2, 3]
$integers->first();     // 1
$integers->last();      // 3
$integers->contains(2); // true
$integers->count();     // 3

// String list
$strings = SortedLinkedList::ofStrings();
$strings->add('banana');
$strings->add('apple');
$strings->add('cherry');
$strings->toArray(); // ['apple', 'banana', 'cherry']

// Iteration (lazy via NodeIterator)
foreach ($integers as $value) {
    echo $value; // 1, 2, 3
}

// Filter (returns a new list, O(n))
$even = $integers->filter(fn(int $v) => $v % 2 === 0);

// Merge two sorted lists (O(n+m) algorithm)
$more = SortedLinkedList::ofIntegers();
$more->add(4);
$integers->merge($more); // [1, 2, 3, 4]

// Remove, clear
$integers->remove(2); // true
$integers->clear();
$integers->isEmpty();  // true
```

### Type Safety

The list enforces type constraints both at the PHPStan level (via `@template T of int|string`) and at runtime:

```php
$integers = SortedLinkedList::ofIntegers();
$integers->add('hello'); // throws TypeMismatchException
```

### Database Persistence

```php
use ShipMonk\SortedLinkedList\Repository\SortedListRepository;

$repository->save('my-list', $list);
$loaded = $repository->load('my-list'); // SortedLinkedList<int>|SortedLinkedList<string>|null
$repository->exists('my-list');         // true
$repository->delete('my-list');
```

## REST API

All endpoints are prefixed with `/api`.

| Method | Path | Description |
|--------|------|-------------|
| `GET` | `/api/lists` | Get all lists (name, type, item count) |
| `POST` | `/api/lists` | Create a new list (`{name, valueType}`) |
| `GET` | `/api/lists/{name}` | Get list detail with sorted items |
| `POST` | `/api/lists/{name}/items` | Add item to list (`{value}`) |
| `DELETE` | `/api/lists/{name}/items/{value}` | Remove item from list |
| `DELETE` | `/api/lists/{name}` | Delete a list |

### Swagger / OpenAPI

Interactive API documentation is available at **http://localhost:8080/api/doc** (Swagger UI).

The raw OpenAPI 3.0 spec is at `/api/doc.json`.

### Example

```bash
# Create an integer list
curl -X POST http://localhost:8080/api/lists \
  -H 'Content-Type: application/json' \
  -d '{"name":"scores","valueType":"int"}'

# Add items (inserted in sorted order)
curl -X POST http://localhost:8080/api/lists/scores/items \
  -H 'Content-Type: application/json' \
  -d '{"value":42}'

# View the sorted list
curl http://localhost:8080/api/lists/scores
```

## Docker Services

| Service | Image | Port | Purpose |
|---------|-------|------|---------|
| `web` | PHP 8.4 Apache | `8080` | API server |
| `front` | Node 20 | `3001` | Next.js frontend |
| `db` | MySQL 8.0 | `3307` | Database |

## Testing

The project has three levels of tests:

| Suite | Count | Type | Description |
|-------|-------|------|-------------|
| `SortedLinkedListTest` | 54 | Unit | Core data structure - sorting, types, merge, filter, clone |
| `SortedListServiceTest` | 21 | Unit | Service layer with mocked repository interface |
| `SortedListControllerTest` | 20 | Functional | Full HTTP stack via WebTestCase + SQLite |

```bash
# Run all tests
docker compose exec web composer check:tests

# Run only unit tests
docker compose exec web vendor/bin/phpunit --testsuite Unit

# Run only functional tests
docker compose exec web vendor/bin/phpunit --testsuite Functional
```

## Code Quality

| Tool | Level | Description |
|------|-------|-------------|
| PHPStan | `max` | + strict-rules + shipmonk/phpstan-rules |
| PHPCS | SlevomatCodingStandard | Cognitive complexity 8/10, function length max 30 |
| PHPUnit | 11 | 111 tests, 246 assertions |

```bash
docker compose exec web composer check         # All checks
docker compose exec web composer check:types   # PHPStan only
docker compose exec web composer check:cs      # Code style only
docker compose exec web composer check:tests   # Tests only
docker compose exec web composer fix:cs        # Auto-fix code style
```

## Tech Stack

- **PHP 8.4** with Symfony 7.2
- **Doctrine ORM 3.x** with MySQL 8.0
- **PHPStan** level max with generics (`@template T of int|string`)
- **Next.js 15** + React 19 + MUI 6 + React Query 5
- **Docker Compose** (3 containers)

## License

MIT
