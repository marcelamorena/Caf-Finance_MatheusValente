# CafeFinance Matheus - Vertical Slice

Esta pasta e uma copia isolada do projeto original. O projeto raiz em `TCC Projeto\cafefinace_ready` nao foi alterado.

## Estrutura aplicada

Frontend Angular:

- `src/app/core/auth`: autenticacao compartilhada, guard e service.
- `src/app/features/auth/login`: tela de login.
- `src/app/features/auth/cadastro`: tela de cadastro.
- `src/app/features/dashboard/home`: tela principal/perfil/movimentacoes.
- `src/app/features/economias`: tela e fluxo de economias.

Backend PHP:

- `src/Features/Auth`: controller e model de usuarios/autenticacao.
- `src/Features/Movimentacoes`: controller e model de movimentacoes.
- `src/Features/Economias`: controller e model de economias/metas.
- `src/Shared/Database`: conexao e factory de banco.

## Portas da copia

- App via Nginx: http://localhost:8180
- Angular direto: http://localhost:4300
- PHP API direto: http://localhost:8182
- PostgreSQL: localhost:5434
- PgAdmin: http://localhost:5051

## Como subir

Abra o Docker Desktop e execute nesta pasta:

```powershell
docker compose up -d --build
```

Para derrubar a copia:

```powershell
docker compose down
```


