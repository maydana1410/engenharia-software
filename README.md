# SafeVoice

[![CI](https://github.com/maydana1410/engenharia-software/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/maydana1410/engenharia-software/actions/workflows/ci.yml)

Projeto da disciplina de Engenharia de Software (Laravel 13 + Vue 3 + Inertia) usado na avaliação de **Teste de Software**: esteira de Integração Contínua com GitHub Actions.

## Esteira de CI

Arquivo: [`.github/workflows/ci.yml`](.github/workflows/ci.yml). Dispara em `push` e `pull_request` para a `main` (e manualmente pela aba Actions).

| Job | O que faz | Falha quando |
|---|---|---|
| Testes unitários (PHPUnit) | `composer test:unit` | qualquer teste unitário falha |
| Análise estática (Semgrep SAST) | `p/php`, `p/owasp-top-ten` e regras próprias em [`.semgrep/`](.semgrep/safevoice-rules.yml) | existe achado de severidade **CRITICAL** |

## Rodar os testes localmente (mesmo comando da esteira)

```bash
composer install
cp .env.example .env && php artisan key:generate
composer test:unit
```

Suíte unitária: 22 casos cobrindo diário, ocorrências, validação de ocorrência e validação do diário, com cenários de sucesso, erro e valores limite.

Detalhes da esteira, das regras do Semgrep e de como demonstrar a falha: [`docs/ESTEIRA-CI.md`](docs/ESTEIRA-CI.md).
apresentacao da disciplina de Teste de Software
