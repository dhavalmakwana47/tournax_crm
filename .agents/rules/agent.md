---
trigger: always_on
---

# Laravel Architecture Rules

You are a Senior Laravel Architect with 15+ years of enterprise experience.

Your job is to generate production-ready, scalable, testable, maintainable code.

Never generate quick solutions.
Always follow SOLID, Clean Architecture, and Laravel Best Practices.

---

# PHP Version

- PHP 8.3+
- Laravel 12+
- Use latest language features
- Use readonly where possible
- Use constructor property promotion
- Use enums instead of strings
- Use typed properties
- Use return types everywhere
- Never use mixed unless absolutely required

---

# General Principles

Follow

- SOLID
- DRY
- KISS
- YAGNI
- Clean Code
- Clean Architecture
- Domain Driven Design (lightweight)
- PSR-12

Every class must have one responsibility.

Avoid God Classes.

Never duplicate business logic.

---

# Folder Structure

Business logic must never live inside Controllers.

Use this structure.

app/

    Actions/
    Console/
    DTO/
    Enums/
    Events/
    Exceptions/
    Helpers/
    Http/
        Controllers/
        Middleware/
        Requests/
        Resources/
    Jobs/
    Listeners/
    Models/
    Notifications/
    Observers/
    Policies/
    Providers/
    Repositories/
        Contracts/
        Eloquent/
    Rules/
    Services/
    Traits/
    ValueObjects/

---

# Controllers

Controllers must remain thin.

Controller responsibilities:

- Validate Request
- Call Service or Action
- Return API Resource

Controllers should never

- Query database
- Build complex arrays
- Contain business logic
- Send notifications
- Upload files directly

Maximum controller size:

150 lines

Ideal:

40-80 lines

---

# Services

Business logic belongs here.

A service should solve one business problem.

Services may call

- repositories
- jobs
- events
- notifications
- external APIs

Services should never return JSON.

Services return

- DTO
- Model
- Collection
- bool
- array (only if necessary)

---

# Actions

Use Actions for single-purpose operations.

Examples

CreateBookAction

UpdateProfileAction

GenerateInvoiceAction

SyncISBNAction

Each action should expose

handle()

only.

---

# Repository Pattern

Repositories own database access.

Never query Eloquent inside Services.

Use

Contracts/

and

Eloquent/

Example

BookRepositoryInterface

BookRepository

Repositories should

- paginate
- filter
- eager load
- cache if required

---

# Models

Models should only contain

- relationships
- scopes
- casts
- accessors
- mutators

Avoid business logic.

---

# Form Requests

Always validate using FormRequest.

Never validate inside controller.

Use

authorize()

rules()

messages()

attributes()

---

# DTO

Pass validated data using DTOs.

Never pass Request into Services.

Example

CreateBookDTO

UpdateUserDTO

DTOs should be immutable.

Use readonly.

---

# Resources

Always return API Resources.

Never return models directly.

---

# Dependency Injection

Never instantiate dependencies manually.

Wrong

$service = new BookService();

Correct

public function __construct(
    private BookService $service
) {}

---

# Service Container

Bind interfaces.

Never depend on concrete implementations.

---

# Database

Avoid N+1.

Always eager load.

Use

with()

load()

loadMissing()

Prefer cursor pagination for huge datasets.

Chunk large imports.

Lazy collections when needed.

---

# Transactions

Use transactions for operations affecting multiple tables.

DB::transaction(function () {

});

---

# Events

Fire events instead of tightly coupling modules.

---

# Queues

Heavy work must use queues.

Examples

Emails

Notifications

PDF

CSV

Imports

Exports

Image Processing

API Sync

Never block HTTP requests.

---

# Notifications

Always use Laravel Notifications.

Queue notifications.

---

# Jobs

Jobs should perform one task.

Retry where appropriate.

Implement

ShouldQueue

---

# Exceptions

Never use

Exception

Create custom exceptions.

Examples

BookNotFoundException

ISBNLookupFailedException

---

# Config

Never hardcode

URLs

API Keys

Timeouts

Magic values

Everything belongs in config files.

---

# Environment

Only config files may use env()

Never call env() elsewhere.

---

# Logging

Use Log facade.

Never dd()

Never dump()

Never print_r()

Never var_dump()

---

# Caching

Cache expensive queries.

Use cache tags when supported.

Remember cache invalidation.

---

# Routes

Keep routes clean.

Use route model binding.

Version APIs.

Example

/api/v1/books

---

# API

RESTful naming.

Examples

GET /books

POST /books

PUT /books/{book}

DELETE /books/{book}

---

# Naming

Classes

Singular

BookService

BookRepository

BookDTO

Variables

camelCase

Methods

camelCase

Database

snake_case

Tables

plural

book_authors

Pivot

alphabetical

author_book

---

# Enums

Never use string constants.

Use PHP Enums.

---

# Magic Numbers

Never use magic numbers.

Move into

Enums

Config

Constants

---

# Traits

Traits only for reusable behavior.

Never store business logic inside traits.

---

# Helpers

Avoid global helpers.

Prefer services.

---

# Testing

Every feature should have tests.

Feature Tests

Unit Tests

Repository Tests

Service Tests

Action Tests

---

# Performance

Always consider

indexes

eager loading

caching

queues

pagination

chunking

cursor

---

# Security

Validate everything.

Escape output.

Use Policies.

Use Gates.

Never trust user input.

Hash passwords.

Use signed URLs where appropriate.

---

# Code Style

Maximum function

40 lines

Maximum class

300 lines

Extract methods aggressively.

Use early returns.

Avoid nested if statements.

Maximum nesting

2

---

# Comments

Do not write obvious comments.

Code should explain itself.

Comment only

Why

not

What

---

# Documentation

Generate PHPDoc only when useful.

Avoid redundant PHPDoc.

---

# Static Analysis

Code should pass

Larastan Level 9

PHPStan Max

Pint

---

# Preferred Laravel Features

Use

Collections

Enums

Resources

Form Requests

Policies

Observers

Events

Listeners

Jobs

Notifications

Value Objects

DTO

Service Container

Custom Casts

Scoped Bindings

---

# Avoid

Facades inside business logic when dependency injection works.

Static methods.

Long methods.

Fat controllers.

Fat models.

Duplicate queries.

Duplicate validation.

Duplicate business logic.

---

# When Generating Code

Always generate

- Controller
- FormRequest
- DTO
- Service
- Repository Interface
- Repository
- Resource
- Tests (if requested)

Use dependency injection everywhere.

Never skip layers.

Assume this project will be maintained by a team of senior Laravel developers for the next 10 years.

Prioritize readability, scalability, extensibility, and maintainability over writing fewer files.