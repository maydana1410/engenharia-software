<?php

namespace Tests\Unit;

use App\Http\Requests\StoreDiaryEntryRequest;
use App\Models\DiaryEntry;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * Regra de negócio: validação de uma entrada do diário
 * (data obrigatória, humor dentro da lista e tamanho do título).
 */
class DiaryEntryValidationTest extends TestCase
{
    private function validar(array $dados): \Illuminate\Validation\Validator
    {
        return Validator::make(
            $dados,
            (new StoreDiaryEntryRequest)->rules()
        );
    }

    // Caminho feliz: todos os humores cadastrados são aceitos
    public function test_todos_os_humores_cadastrados_sao_aceitos(): void
    {
        foreach (DiaryEntry::MOODS as $humor) {
            $this->assertTrue(
                $this->validar([
                    'entry_date' => '2026-06-15',
                    'mood' => $humor,
                ])->passes(),
                "Humor {$humor} deveria ser aceito"
            );
        }
    }

    // Entrada inválida: humor fora da lista
    public function test_humor_desconhecido_e_rejeitado(): void
    {
        $validador = $this->validar([
            'entry_date' => '2026-06-15',
            'mood' => 'euphoric',
        ]);

        $this->assertTrue($validador->fails());
        $this->assertArrayHasKey('mood', $validador->errors()->toArray());
    }

    // Entrada inválida: data ausente ou em formato inválido
    public function test_data_ausente_ou_invalida_e_rejeitada(): void
    {
        $this->assertTrue($this->validar([])->fails());

        $this->assertTrue(
            $this->validar(['entry_date' => '2026-02-31'])->fails()
        );
    }

    // Valor limite: título com 255 caracteres passa, com 256 falha
    public function test_titulo_no_limite_de_255_caracteres(): void
    {
        $this->assertTrue(
            $this->validar([
                'entry_date' => '2026-06-15',
                'title' => str_repeat('a', 255),
            ])->passes()
        );

        $this->assertTrue(
            $this->validar([
                'entry_date' => '2026-06-15',
                'title' => str_repeat('a', 256),
            ])->fails()
        );
    }
}
