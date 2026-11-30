<?php

namespace Tests\Unit;

use App\Http\Requests\StoreOccurrenceRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * Regra de negócio: validação dos dados de uma ocorrência (denúncia)
 * antes de ela ser registrada. Testa as regras do StoreOccurrenceRequest
 * de forma isolada, sem HTTP e sem banco de dados.
 */
class OccurrenceValidationTest extends TestCase
{
    private function validar(array $dados): \Illuminate\Validation\Validator
    {
        return Validator::make(
            $dados,
            (new StoreOccurrenceRequest)->rules()
        );
    }

    private function dadosValidos(array $sobrescrever = []): array
    {
        return array_merge([
            'title' => 'Assédio no trabalho',
            'description' => 'Descrição detalhada do ocorrido.',
            'occurred_at' => '2026-06-15',
            'severity' => 'high',
        ], $sobrescrever);
    }

    // Caminho feliz
    public function test_dados_validos_sao_aceitos(): void
    {
        $this->assertTrue(
            $this->validar($this->dadosValidos())->passes()
        );
    }

    // Valor limite: título precisa de no mínimo 3 caracteres
    public function test_titulo_no_limite_minimo_e_aceito_e_abaixo_e_rejeitado(): void
    {
        $this->assertTrue(
            $this->validar($this->dadosValidos(['title' => 'abc']))->passes()
        );

        $validador = $this->validar($this->dadosValidos(['title' => 'ab']));

        $this->assertTrue($validador->fails());
        $this->assertArrayHasKey('title', $validador->errors()->toArray());
    }

    // Valor limite: descrição precisa de no mínimo 10 caracteres
    public function test_descricao_com_9_caracteres_e_rejeitada(): void
    {
        $validador = $this->validar(
            $this->dadosValidos(['description' => '123456789'])
        );

        $this->assertTrue($validador->fails());
        $this->assertArrayHasKey('description', $validador->errors()->toArray());
    }

    // Entrada inválida: severidade fora da lista permitida
    public function test_severidade_fora_da_lista_e_rejeitada(): void
    {
        $validador = $this->validar(
            $this->dadosValidos(['severity' => 'critical'])
        );

        $this->assertTrue($validador->fails());
        $this->assertArrayHasKey('severity', $validador->errors()->toArray());
    }

    // Entrada inválida: campos obrigatórios ausentes
    public function test_campos_obrigatorios_ausentes_sao_rejeitados(): void
    {
        $erros = $this->validar([])->errors()->toArray();

        foreach (['title', 'description', 'occurred_at', 'severity'] as $campo) {
            $this->assertArrayHasKey($campo, $erros);
        }
    }

    // Valor limite: no máximo 10 imagens por ocorrência
    public function test_mais_de_10_imagens_e_rejeitado(): void
    {
        $imagens = [];

        for ($i = 0; $i < 11; $i++) {
            $imagens[] = UploadedFile::fake()->image("foto{$i}.jpg");
        }

        $validador = $this->validar(
            $this->dadosValidos(['images' => $imagens])
        );

        $this->assertTrue($validador->fails());
        $this->assertArrayHasKey('images', $validador->errors()->toArray());
    }
}
