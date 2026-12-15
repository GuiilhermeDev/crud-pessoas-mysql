<?php

declare(strict_types=1);

use App\Domain\Endereco;
use App\Domain\EnderecoValidator;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Repository\EnderecoRepository;
use App\Service\EnderecoService;

/**
 * Dublê de EnderecoRepository: mesma coleção, sem SQL. O nome da pessoa
 * (que no MySQL vem do JOIN) é lido do repositório de pessoas.
 */
final class EnderecoRepositoryEmMemoria implements EnderecoRepository
{
    /** @var array<int, Endereco> */
    private array $enderecos = [];

    private int $proximoId = 1;

    public function __construct(private readonly PessoaRepositoryEmMemoria $pessoas)
    {
    }

    public function todos(): array
    {
        return array_map([$this, 'comNome'], array_values($this->enderecos));
    }

    public function buscar(int $id): ?Endereco
    {
        return isset($this->enderecos[$id]) ? $this->comNome($this->enderecos[$id]) : null;
    }

    public function criar(Endereco $endereco): Endereco
    {
        $gravado = $endereco->comId($this->proximoId++);
        $this->enderecos[(int) $gravado->id()] = $gravado;

        return $gravado;
    }

    public function atualizar(Endereco $endereco): bool
    {
        if (!isset($this->enderecos[(int) $endereco->id()])) {
            return false;
        }

        $this->enderecos[(int) $endereco->id()] = $endereco;

        return true;
    }

    public function remover(int $id): bool
    {
        if (!isset($this->enderecos[$id])) {
            return false;
        }

        unset($this->enderecos[$id]);

        return true;
    }

    private function comNome(Endereco $e): Endereco
    {
        return new Endereco(
            $e->id(),
            $e->pessoaId(),
            $e->cep(),
            $e->logradouro(),
            $e->numero(),
            $e->complemento(),
            $e->bairro(),
            $e->cidade(),
            $e->uf(),
            $this->pessoas->buscar($e->pessoaId())?->nome(),
        );
    }
}

/**
 * @param array<string, mixed> $troca
 * @return array<string, mixed>
 */
function enderecoValido(array $troca = []): array
{
    return $troca + [
        'pessoa_id' => 1,
        'cep' => '01310-100',
        'logradouro' => 'Avenida Paulista',
        'numero' => '1578',
        'complemento' => '',
        'bairro' => 'Bela Vista',
        'cidade' => 'São Paulo',
        'uf' => 'sp',
    ];
}

function testeEndereco(): int
{
    $casos = 0;
    $validador = new EnderecoValidator();

    $ok = $validador->validar(enderecoValido());
    afirmarIgual(true, $ok->valido(), 'aceita um endereço completo');
    $casos++;
    afirmarIgual(['01310100', 'SP'], [$ok->dados()['cep'], $ok->dados()['uf']], 'normaliza CEP e UF');
    $casos++;
    afirmarIgual(true, $validador->validar(enderecoValido(['numero' => 's/n']))->valido(), 'aceita S/N como número');
    $casos++;

    $recusas = [
        'sem pessoa' => [['pessoa_id' => ''], 'pessoa_id', 'Selecione a pessoa dona do endereço.'],
        'pessoa não numérica' => [['pessoa_id' => 'abc'], 'pessoa_id', 'Selecione a pessoa dona do endereço.'],
        'cep vazio' => [['cep' => ''], 'cep', 'O CEP é obrigatório.'],
        'cep curto' => [['cep' => '0131'], 'cep', 'O CEP deve conter 8 dígitos.'],
        'logradouro vazio' => [['logradouro' => ''], 'logradouro', 'O logradouro é obrigatório.'],
        'número vazio' => [['numero' => ''], 'numero', 'O número é obrigatório (use S/N se não houver).'],
        'número com símbolo' => [['numero' => '12#'], 'numero', 'O número contém caracteres inválidos.'],
        'cidade vazia' => [['cidade' => ''], 'cidade', 'A cidade é obrigatória.'],
        'uf inexistente' => [['uf' => 'XX'], 'uf', 'A UF informada é inválida.'],
    ];

    foreach ($recusas as $descricao => [$troca, $campo, $mensagem]) {
        afirmarIgual(
            [$campo => $mensagem],
            $validador->validar(enderecoValido($troca))->erros(),
            "recusa endereço com $descricao",
        );
        $casos++;
    }

    // Serviço com os dois dublês.
    $pessoas = new PessoaRepositoryEmMemoria();
    $enderecos = new EnderecoRepositoryEmMemoria($pessoas);
    $servico = new EnderecoService($enderecos, $pessoas, $validador);

    $semDono = capturar(static fn () => $servico->criar(enderecoValido(['pessoa_id' => 42])));
    afirmarIgual(
        ['pessoa_id' => 'A pessoa selecionada não existe.'],
        $semDono instanceof ValidationException ? $semDono->fields() : [],
        'endereço de pessoa inexistente é recusado no campo pessoa_id',
    );
    $casos++;

    $maria = $pessoas->criar(novaPessoa(null, 'Maria da Silva', '11144477735', 'MG-1', 'Ana Lima'));
    $criado = $servico->criar(enderecoValido(['pessoa_id' => (string) $maria->id()]));
    afirmarIgual(
        [1, 'Maria da Silva', 'SP'],
        [$criado->id(), $criado->pessoaNome(), $criado->uf()],
        'criar devolve o endereço com id e o nome da pessoa',
    );
    $casos++;

    $alterado = $servico->atualizar(1, enderecoValido(['pessoa_id' => 1, 'numero' => '200']));
    afirmarIgual('200', $alterado->numero(), 'atualizar grava o número novo');
    $casos++;

    afirmar(
        'atualizar endereço inexistente vira NotFoundException',
        capturar(static fn () => $servico->atualizar(99, enderecoValido())) instanceof NotFoundException,
    );
    $casos++;

    $servico->remover(1);
    afirmarIgual([], $servico->listar(), 'remover tira o endereço da lista');
    $casos++;

    return $casos;
}
