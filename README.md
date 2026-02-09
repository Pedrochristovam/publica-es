# IA Connect (PHP simples)

Frontend + API em PHP puro com Alpine.js/Tailwind. Ajuste o banco no `config/config.php`. Use `database/schema.sql` e `database/seeds.sql` para criar dados iniciais (senha seeds: `password123`).

## Como rodar rápido
1. Copie os arquivos para o servidor PHP (Apache/Nginx) apontando o root para `public/`, ou rode:
   ```bash
   php -S localhost:8000 -t public
   ```
2. Configure variáveis de ambiente (opcional) ou edite `config/config.php`:
   - `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`
3. Importe o schema:
   ```sql
   SOURCE database/schema.sql;
   SOURCE database/seeds.sql;
   ```
4. Acesse `http://localhost:8000` e faça login (`admin@example.com` / `password123`) ou registre um novo usuário.

## Funcionalidades
- Post types: conhecimento, avanço de setor, próxima visita (urgente), solução rápida (fixada).
- Categorias com filtro, busca, abas Feed/Soluções Rápidas.
- Regras: Atendimento exige profissional; next_visit força `is_urgent=1`; quick_solution força `is_pinned=1`.
- Likes/unlikes, comentários, deleção apenas autor/admin.
- UI responsiva com Tailwind CDN + Alpine.js, cards com estados (urgente amarelo, atendimento vermelho).

## Endpoints principais
- `POST /api.php/auth/login`, `POST /auth/register`, `POST /auth/logout`, `GET /auth/me`
- `GET /api.php/posts` (query: `q`, `category`, `tab=quick|feed`)
- `POST /api.php/posts` cria; `PUT /api.php/posts/{id}` atualiza; `DELETE /api.php/posts/{id}` exclui
- `POST /api.php/posts/{id}/like` toggle like
- `GET/POST /api.php/posts/{id}/comments`

## Testes manuais
Exemplos de requisições em `tests/requests.http` (REST Client/Insomnia/Postman).
