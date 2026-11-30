# Esteira de Integração Contínua (CI) — SafeVoice

Arquivo da esteira: `.github/workflows/ci.yml`

## Quando roda

- `push` na branch `main`
- `pull_request` com destino à `main`
- manualmente, pela aba **Actions → CI → Run workflow** (`workflow_dispatch`)

## Jobs (independentes e em paralelo)

| Job | O que faz | Fica vermelho quando |
|---|---|---|
| `testes-unitarios` | Instala PHP 8.4 + dependências e roda `composer test:unit` (PHPUnit, suíte `Unit`) | qualquer teste unitário falha (PHPUnit sai com código ≠ 0) |
| `semgrep` | Roda o Semgrep com `p/php`, `p/owasp-top-ten` e as regras próprias em `.semgrep/` e depois o portão `.github/scripts/semgrep_gate.py` | existe pelo menos um achado com severidade **CRITICAL** |

Achados com severidade ERROR, WARNING ou INFO aparecem no log, no resumo do job e no artefato `relatorio-semgrep`, mas não bloqueiam. A política é controlada pela variável `SEVERIDADES_BLOQUEANTES` no workflow.

## Rodar localmente (mesmo comando da esteira)

```bash
composer install
cp .env.example .env && php artisan key:generate
composer test:unit
```

Semgrep local (opcional, requer Python):

```bash
pip install semgrep
semgrep scan --config p/php --config p/owasp-top-ten --config .semgrep/ --metrics=off --json --output semgrep.json
python3 .github/scripts/semgrep_gate.py semgrep.json
```

## Suíte de testes unitários (22 casos, 4 funcionalidades)

| Funcionalidade / regra | Arquivo | Sucesso | Erro / borda |
|---|---|---|---|
| Diário: criar/atualizar entrada (uma por dia) | `tests/Unit/DiaryServiceTest.php` | criar, atualizar mesma data, criar sem humor | não sobrescreve entrada de outro usuário; criar sem conteúdo lança `QueryException` |
| Ocorrências: CRUD com imagens no S3 | `tests/Unit/OccurrencesServiceTest.php` | criar, atualizar, remover imagens antigas, excluir | criar sem imagens; listagem só retorna ocorrências do usuário logado |
| Validação de ocorrência | `tests/Unit/OccurrenceValidationTest.php` | dados válidos | título com 2 vs 3 caracteres, descrição com 9 caracteres, severidade inválida, campos ausentes, 11 imagens (limite 10) |
| Validação do diário | `tests/Unit/DiaryEntryValidationTest.php` | todos os humores válidos | humor desconhecido, data ausente/inválida (31/02), título com 255 vs 256 caracteres |

O S3 é substituído por `Storage::fake('s3')` e o banco é SQLite em memória (`phpunit.xml`), então os testes não dependem de serviços externos.

## Regras Semgrep próprias (`.semgrep/safevoice-rules.yml`)

| Regra | Severidade | Detecta |
|---|---|---|
| `safevoice-sql-injection-query-crua` | CRITICAL | `DB::select/statement/...` ou `whereRaw/selectRaw/...` montados com variável (sem bindings) |
| `safevoice-execucao-de-codigo-dinamico` | CRITICAL | `eval`, `exec`, `system`, `shell_exec`... com valor dinâmico |
| `safevoice-unserialize-de-entrada-do-usuario` | CRITICAL | `unserialize()` sobre dados da requisição |
| `safevoice-chave-aws-no-codigo` | CRITICAL | chave de acesso AWS (`AKIA...`) gravada no código |
| `safevoice-debug-esquecido` | WARNING | `dd()`, `dump()`, `var_dump()`, `print_r()` esquecidos |

## Como demonstrar a esteira falhando

Use sempre uma branch e um Pull Request, assim a `main` continua verde.

**1. Teste quebrado** (job `testes-unitarios` fica vermelho):

```bash
git checkout -b demo/teste-falhando
# em tests/Unit/OccurrenceValidationTest.php troque 'critical' por 'high'
# no teste test_severidade_fora_da_lista_e_rejeitada
git commit -am "demo: teste falhando" && git push -u origin demo/teste-falhando
```

**2. Achado CRITICAL** (job `semgrep` fica vermelho): crie `app/Demo/Vulneravel.php`:

```php
<?php

namespace App\Demo;

use Illuminate\Support\Facades\DB;

class Vulneravel
{
    public function buscar(string $email)
    {
        return DB::select("select * from users where email = '$email'");
    }
}
```

```bash
git checkout main && git checkout -b demo/semgrep-critico
git add app/Demo/Vulneravel.php && git commit -m "demo: sql injection" && git push -u origin demo/semgrep-critico
```

Abra um PR de cada branch para a `main`, mostre o X vermelho e o motivo no log, e depois feche os PRs sem fazer merge.
