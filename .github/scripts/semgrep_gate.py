#!/usr/bin/env python3
"""Portão de qualidade do Semgrep.

Lê o relatório JSON gerado pelo Semgrep, mostra todos os achados agrupados
por severidade e encerra com código 1 (esteira vermelha) se houver algum
achado com severidade bloqueante. Por padrão só CRITICAL bloqueia; para
endurecer a política, defina SEVERIDADES_BLOQUEANTES="CRITICAL,ERROR".

Uso: python3 .github/scripts/semgrep_gate.py semgrep.json
"""
import json
import os
import sys
from collections import Counter

ORDEM = ["CRITICAL", "ERROR", "HIGH", "WARNING", "MEDIUM", "INFO", "LOW"]


def main() -> int:
    caminho = sys.argv[1] if len(sys.argv) > 1 else "semgrep.json"
    bloqueantes = {
        s.strip().upper()
        for s in os.environ.get("SEVERIDADES_BLOQUEANTES", "CRITICAL").split(",")
        if s.strip()
    }

    with open(caminho, encoding="utf-8") as arquivo:
        relatorio = json.load(arquivo)

    achados = relatorio.get("results", [])
    achados.sort(key=lambda r: ORDEM.index(r["extra"]["severity"])
                 if r["extra"]["severity"] in ORDEM else len(ORDEM))

    contagem = Counter(r["extra"]["severity"] for r in achados)
    bloqueados = [r for r in achados if r["extra"]["severity"] in bloqueantes]

    print(f"Severidades bloqueantes: {', '.join(sorted(bloqueantes))}")
    print(f"Arquivos analisados: {len(relatorio.get('paths', {}).get('scanned', []))}")
    print(f"Total de achados: {len(achados)} -> {dict(contagem) or 'nenhum'}\n")

    linhas_md = [
        "## Resultado do Semgrep (SAST)",
        "",
        f"Severidades bloqueantes: **{', '.join(sorted(bloqueantes))}**",
        "",
        "| Severidade | Regra | Arquivo:linha | Bloqueia? |",
        "|---|---|---|---|",
    ]

    for r in achados:
        sev = r["extra"]["severity"]
        regra = r["check_id"].split(".")[-1]
        local = f"{r['path']}:{r['start']['line']}"
        bloqueia = "SIM" if sev in bloqueantes else "não"
        print(f"[{sev:8}] {regra} ({local}) bloqueia={bloqueia}")
        print(f"           {r['extra']['message'].strip()[:200]}")
        linhas_md.append(f"| {sev} | `{regra}` | `{local}` | {bloqueia} |")

    if not achados:
        linhas_md.append("| - | nenhum achado | - | - |")

    resumo = os.environ.get("GITHUB_STEP_SUMMARY")
    if resumo:
        with open(resumo, "a", encoding="utf-8") as arquivo:
            arquivo.write("\n".join(linhas_md) + "\n")

    if bloqueados:
        print(f"\nFALHA: {len(bloqueados)} achado(s) bloqueante(s). Corrija antes do merge.")
        return 1

    print("\nOK: nenhum achado bloqueante.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
