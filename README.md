# Caf-Finance_MatheusValente

Projeto CafeFinance com frontend Angular, API PHP, API Python, PostgreSQL, PgAdmin e Nginx, organizado na copia com arquitetura Vertical Slice.

## Estrutura

- `frontend/cafefinance`: aplicacao Angular.
- `php-api/cafefinance-php`: API principal em PHP.
- `php-api/cafefinance-php/src/Features`: fatias verticais do backend.
- `python-api/cafefinance-python`: API auxiliar em Python/FastAPI.
- `database`: scripts SQL e migrations.
- `nginx`: proxy reverso.
- `docker-compose.yml`: orquestracao dos containers.

## Subir o projeto

```powershell
docker compose up -d --build
```

## URLs da copia

- App via Nginx: http://localhost:8180
- Angular direto: http://localhost:4300
- PHP API direto: http://localhost:8182
- PgAdmin: http://localhost:5051
- PostgreSQL: localhost:5434

## Tecnologias

- Angular
- TypeScript
- PHP
- Python/FastAPI
- PostgreSQL
- Docker
- Nginx
