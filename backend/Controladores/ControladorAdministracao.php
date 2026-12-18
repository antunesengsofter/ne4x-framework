<?php

declare(strict_types=1);

namespace Backend\Controladores;

use Dados\RepositorioAdministracao;
use Dados\ConsultaVinculosAcesso;
use DomainException;
use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Modulos\Saas\ContextoTenant;
use PDOException;

final class ControladorAdministracao
{
    private RepositorioAdministracao $repositorio;

    public function __construct()
    {
        $this->repositorio = new RepositorioAdministracao();
    }

    public function tela(Requisicao $requisicao): Resposta
    {
        $tenant = ContextoTenant::obterAtivo();
        $permissoes = $tenant->metadados['permissoes'];
        [$pagina, $busca] = $this->filtrosUsuarios($requisicao);
        $usuarios = in_array('sistema.usuarios.visualizar', $permissoes, true)
            ? $this->repositorio->usuarios($tenant->id, $pagina, $busca) : [];
        $maisUsuarios = count($usuarios) > 50;
        $usuarios = array_slice($usuarios, 0, 50);
        $paginaPapeis = $this->pagina($requisicao, 'pagina_papeis');
        $papeis = in_array('sistema.papeis.visualizar', $permissoes, true) ? $this->repositorio->papeis($tenant->id, $paginaPapeis) : [];
        $maisPapeis = count($papeis) > 50;
        $papeis = array_slice($papeis, 0, 50);
        $csrf = \Nucleo\Seguranca\GerenciadorSessao::tokenCsrf();
        ob_start();
        require CAMINHO_RAIZ_PROJETO . 'frontend/visoes/autenticacao/administracao.php';
        return Resposta::html((string) ob_get_clean(), 200, ['Cache-Control' => 'no-store']);
    }

    public function usuarios(Requisicao $requisicao): Resposta
    {
        [$pagina, $busca] = $this->filtrosUsuarios($requisicao);
        $usuarios = $this->repositorio->usuarios(ContextoTenant::obterAtivo()->id, $pagina, $busca);
        return $this->json(['usuarios' => array_slice($usuarios, 0, 50), 'pagina' => $pagina, 'mais' => count($usuarios) > 50]);
    }

    public function papeis(Requisicao $requisicao): Resposta
    {
        $pagina = $this->pagina($requisicao, 'pagina');
        $papeis = $this->repositorio->papeis(ContextoTenant::obterAtivo()->id, $pagina);
        return $this->json(['papeis' => array_slice($papeis, 0, 50), 'pagina' => $pagina, 'mais' => count($papeis) > 50]);
    }

    public function permissoes(Requisicao $requisicao): Resposta
    {
        return $this->json(['permissoes' => ContextoTenant::obterAtivo()->metadados['permissoes']]);
    }

    public function criarUsuario(Requisicao $requisicao): Resposta
    {
        $dados = $requisicao->obterJson();
        $nome = is_string($dados['nome'] ?? null) ? trim($dados['nome']) : '';
        $email = is_string($dados['email'] ?? null) ? trim($dados['email']) : '';
        $senha = $dados['senha'] ?? null;
        if ($nome === '' || mb_strlen($nome) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($email) > 191 || !is_string($senha) || strlen($senha) < 12 || strlen($senha) > 72
            || str_contains($senha, "\0")) {
            return $this->json(['erro' => 'Informe nome, e-mail e senha entre 12 e 72 bytes.'], 422);
        }

        return $this->gravar(function () use ($nome, $email, $senha): Resposta {
            $id = $this->repositorio->criarUsuario(
                ContextoTenant::obterAtivo()->id, $nome, $email, password_hash($senha, PASSWORD_DEFAULT)
            );
            return $this->json(['id' => $id], 201, ['acao' => 'criar', 'recurso' => 'usuario', 'id' => $id]);
        });
    }

    public function atualizarUsuario(Requisicao $requisicao, array $parametros): Resposta
    {
        $dados = $requisicao->obterJson();
        $nome = $dados['nome'] ?? null;
        $email = $dados['email'] ?? null;
        $status = $dados['status'] ?? null;
        if (($nome === null && $email === null && $status === null) || ($nome !== null && (!is_string($nome) || trim($nome) === '' || mb_strlen($nome) > 150))
            || ($email !== null && (!is_string($email) || strlen(trim($email)) > 191 || !filter_var(trim($email), FILTER_VALIDATE_EMAIL)))
            || ($status !== null && !in_array($status, ['ativo', 'inativo', 'bloqueado'], true))) {
            return $this->json(['erro' => 'Informe nome, e-mail ou situação válidos.'], 422);
        }
        $campos = array_keys(array_filter(compact('nome', 'email', 'status'), static fn ($valor) => $valor !== null));
        $detalhes = ['acao' => 'atualizar', 'recurso' => 'usuario', 'id' => (int) $parametros['id'], 'campos_informados' => $campos];
        if ($status !== null) {
            $detalhes['status_solicitado'] = $status;
        }
        return $this->gravar(function () use ($parametros, $nome, $email, $status, $detalhes): Resposta {
            $tenant = ContextoTenant::obterAtivo();
            $this->repositorio->atualizarUsuario(
                $tenant->id, $tenant->metadados['usuario'], (int) $parametros['id'], $nome !== null ? trim($nome) : null,
                $email !== null ? trim($email) : null, $status
            );
            return $this->json(['sucesso' => true], 200, $detalhes);
        });
    }

    public function criarPapel(Requisicao $requisicao): Resposta
    {
        $nome = $requisicao->obterJson()['nome'] ?? null;
        if (!is_string($nome) || preg_match('/^[a-z][a-z0-9_]{1,49}$/D', $nome) !== 1) {
            return $this->json(['erro' => 'Informe um nome de papel válido.'], 422);
        }
        return $this->gravar(function () use ($nome): Resposta {
            $id = $this->repositorio->criarPapel(ContextoTenant::obterAtivo()->id, $nome);
            return $this->json(['id' => $id], 201, ['acao' => 'criar', 'recurso' => 'papel', 'id' => $id]);
        });
    }

    public function renomearPapel(Requisicao $requisicao, array $parametros): Resposta
    {
        $dados = $requisicao->obterJson();
        $nome = $dados['nome'] ?? null;
        $nomeAnterior = $dados['nome_anterior'] ?? null;
        if (!is_string($nome) || preg_match('/^[a-z][a-z0-9_]{1,49}$/D', $nome) !== 1) {
            return $this->json(['erro' => 'Informe um nome de papel válido.'], 422);
        }
        if ($nomeAnterior !== null && (!is_string($nomeAnterior) || $nomeAnterior === '' || mb_strlen($nomeAnterior) > 50)) {
            return $this->json(['erro' => 'Nome anterior inválido.'], 422);
        }
        return $this->gravar(function () use ($parametros, $nome, $nomeAnterior): Resposta {
            $tenant = ContextoTenant::obterAtivo();
            $this->repositorio->renomearPapel($tenant->id, $tenant->metadados['usuario'], (int) $parametros['id'], $nome, $nomeAnterior);
            return $this->json(['sucesso' => true], 200, ['acao' => 'renomear', 'recurso' => 'papel', 'id' => (int) $parametros['id']]);
        });
    }

    public function permissoesDoPapel(Requisicao $requisicao, array $parametros): Resposta
    {
        $tenant = ContextoTenant::obterAtivo();
        $dados = (new ConsultaVinculosAcesso())->permissoes($tenant->id, (int) $parametros['id'], $tenant->metadados['permissoes']);
        return $dados === null ? $this->json(['erro' => 'Papel não encontrado.'], 404) : $this->json($dados);
    }

    public function papeisDoUsuario(Requisicao $requisicao, array $parametros): Resposta
    {
        $dados = (new ConsultaVinculosAcesso())->papeis(ContextoTenant::obterAtivo()->id, (int) $parametros['id']);
        return $dados === null ? $this->json(['erro' => 'Usuário não encontrado.'], 404) : $this->json($dados);
    }

    public function definirPermissoes(Requisicao $requisicao, array $parametros): Resposta
    {
        $permissoes = $requisicao->obterJson()['permissoes'] ?? null;
        $versao = $requisicao->obterJson()['versao'] ?? null;
        if ($versao !== null && (!is_string($versao) || !preg_match('/^[a-f0-9]{64}$/D', $versao))) {
            return $this->json(['erro' => 'Versão dos vínculos inválida.'], 422);
        }
        if (!$this->listaValida($permissoes, 'string')) {
            return $this->json(['erro' => 'Informe uma lista de permissões.'], 422);
        }

        return $this->gravar(function () use ($parametros, $permissoes, $versao): Resposta {
            $tenant = ContextoTenant::obterAtivo();
            $mudancas = $this->repositorio->definirPermissoes(
                $tenant->id, $tenant->metadados['usuario'], (int) $parametros['id'], array_unique($permissoes), $versao
            );
            $detalhes = ['acao' => 'definir_permissoes', 'recurso' => 'papel', 'id' => (int) $parametros['id']];
            return $this->json(['sucesso' => true], 200, $detalhes + $mudancas);
        });
    }

    public function definirPapeis(Requisicao $requisicao, array $parametros): Resposta
    {
        $papeis = $requisicao->obterJson()['papeis'] ?? null;
        $versao = $requisicao->obterJson()['versao'] ?? null;
        if ($versao !== null && (!is_string($versao) || !preg_match('/^[a-f0-9]{64}$/D', $versao))) {
            return $this->json(['erro' => 'Versão dos vínculos inválida.'], 422);
        }
        if (!$this->listaValida($papeis, 'integer')) {
            return $this->json(['erro' => 'Informe uma lista de IDs de papéis.'], 422);
        }
        return $this->gravar(function () use ($parametros, $papeis, $versao): Resposta {
            $tenant = ContextoTenant::obterAtivo();
            $mudancas = $this->repositorio->definirPapeis(
                $tenant->id, $tenant->metadados['usuario'], (int) $parametros['id'], array_unique($papeis), $versao
            );
            $detalhes = ['acao' => 'definir_papeis', 'recurso' => 'usuario', 'id' => (int) $parametros['id']];
            return $this->json(['sucesso' => true], 200, $detalhes + $mudancas);
        });
    }

    private function filtrosUsuarios(Requisicao $requisicao): array
    {
        $pagina = $this->pagina($requisicao, 'pagina');
        $busca = $requisicao->obterParametro('q');
        return [$pagina, is_string($busca) ? mb_substr(trim($busca), 0, 150) : ''];
    }

    private function pagina(Requisicao $requisicao, string $nome): int
    {
        return filter_var($requisicao->obterParametro($nome), FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 1000]]) ?: 1;
    }

    private function listaValida(mixed $lista, string $tipo): bool
    {
        return is_array($lista) && array_is_list($lista) && count($lista) <= 100
            && array_filter($lista, static fn (mixed $item): bool => gettype($item) !== $tipo) === [];
    }

    private function gravar(callable $operacao): Resposta
    {
        try {
            return $operacao();
        } catch (DomainException $erro) {
            return $this->json(['erro' => $erro->getMessage()], 409);
        } catch (PDOException $erro) {
            if ((int) ($erro->errorInfo[1] ?? 0) !== 1062) {
                throw $erro;
            }
            return $this->json(['erro' => 'Já existe um registro com esses dados.'], 409);
        }
    }

    private function json(array $dados, int $status = 200, array $auditoria = []): Resposta
    {
        return Resposta::json($dados, $status, ['Cache-Control' => 'no-store'], $auditoria);
    }
}
