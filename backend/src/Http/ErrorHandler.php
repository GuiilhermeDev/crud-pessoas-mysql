<?php

declare(strict_types=1);

namespace App\Http;

use App\Exception\HttpException;
use App\Exception\MethodNotAllowedException;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Service\PessoaService;
use PDOException;
use Throwable;

/**
 * Traduz exceções em respostas HTTP.
 * É o único lugar que conhece o formato JSON de erro: as exceções de negócio
 * (NotFoundException, ValidationException) carregam apenas dados semânticos e
 * não sabem qual status HTTP lhes corresponde. Também é aqui que a recusa do
 * banco (SQLSTATE classe 23) vira 409 — e só vira cpf_conflict quando a restrição
 * violada é realmente a do CPF.
 */
final class ErrorHandler
{
    public function toResponse(Throwable $exception): Response
    {
        if ($exception instanceof ValidationException) {
            return $this->validationResponse($exception);
        }

        if ($exception instanceof NotFoundException) {
            return $this->notFoundResponse($exception);
        }

        if ($exception instanceof PDOException && $this->isIntegrityViolation($exception)) {
            return $this->integrityResponse($exception);
        }

        if (!$exception instanceof HttpException) {
            error_log(sprintf('[api] %s: %s', $exception::class, $exception->getMessage()));

            return Response::json([
                'error' => [
                    'code' => 'internal_error',
                    'message' => 'Erro interno do servidor.',
                ],
            ], 500);
        }

        return Response::json(
            ['error' => $this->payload($exception)],
            $exception->status(),
            $this->headersFor($exception),
        );
    }

    private function validationResponse(ValidationException $exception): Response
    {
        return Response::json([
            'error' => [
                'code' => 'validation_error',
                'message' => $exception->getMessage(),
                'fields' => $exception->fields(),
            ],
        ], 422);
    }

    private function notFoundResponse(NotFoundException $exception): Response
    {
        return Response::json([
            'error' => [
                'code' => 'not_found',
                'message' => $exception->getMessage(),
            ],
        ], 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(HttpException $exception): array
    {
        return [
            'code' => $exception->errorCode(),
            'message' => $exception->getMessage(),
        ];
    }

    /**
     * A classe SQLSTATE 23 cobre qualquer violação de integridade (UNIQUE,
     * NOT NULL, FOREIGN KEY, CHECK). MySQL e SQLite usam 23000; PostgreSQL usa
     * códigos específicos (23505, 23503...). Comparar só com '23000' fazia
     * esses erros virarem 500 em outro banco — por isso o prefixo.
     * Só a UNIQUE de cpf tem tradução específica; as demais recebem uma
     * mensagem genérica, em vez de culpar o CPF.
     */
    private function isIntegrityViolation(PDOException $exception): bool
    {
        return str_starts_with((string) $exception->getCode(), '23');
    }

    private function integrityResponse(PDOException $exception): Response
    {
        if ($this->isCpfUniqueViolation($exception)) {
            return $this->cpfConflictResponse();
        }

        error_log(sprintf('[api] integridade: %s', $exception->getMessage()));

        return Response::json([
            'error' => [
                'code' => 'integrity_conflict',
                'message' => 'A operação viola uma restrição de integridade do banco de dados.',
            ],
        ], 409);
    }

    /**
     * A restrição UNIQUE falando: o CPF chegou duas vezes ao banco.
     * O serviço já barra o caso comum com 422; este ramo cobre a corrida
     * entre a consulta de CPF e o INSERT.
     */
    private function isCpfUniqueViolation(PDOException $exception): bool
    {
        $mensagem = strtolower($exception->getMessage());

        // Procura o NOME da restrição, não a palavra "cpf" solta: a mensagem do
        // MySQL inclui o valor repetido ("Duplicate entry 'joao.cpf@x.com' for
        // key ..."), e qualquer valor contendo "cpf" seria confundido com o CPF.
        //   MySQL/MariaDB: ... for key 'pessoas.uq_pessoas_cpf'
        //   SQLite:        UNIQUE constraint failed: pessoas.cpf
        $restricaoDoCpf = str_contains($mensagem, 'uq_pessoas_cpf')
            || preg_match('/\bpessoas\.cpf\b/', $mensagem) === 1;

        return $restricaoDoCpf
            && (str_contains($mensagem, 'unique') || str_contains($mensagem, 'duplicate'));
    }

    private function cpfConflictResponse(): Response
    {
        return Response::json([
            'error' => [
                'code' => 'cpf_conflict',
                'message' => PessoaService::MENSAGEM_CPF_DUPLICADO,
                'fields' => ['cpf' => PessoaService::MENSAGEM_CPF_DUPLICADO],
            ],
        ], 409);
    }

    /**
     * @return array<string, string>
     */
    private function headersFor(HttpException $exception): array
    {
        if ($exception instanceof MethodNotAllowedException) {
            return ['Allow' => implode(', ', $exception->allowedMethods())];
        }

        return [];
    }
}
