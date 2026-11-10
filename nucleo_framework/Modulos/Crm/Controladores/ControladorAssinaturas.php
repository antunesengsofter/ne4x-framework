<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Crm\Controladores;

use Dados\RepositorioAssinaturas;
use InvalidArgumentException;
use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\I18n\Tradutor;
use Nucleo\Modulos\Saas\ContextoTenant;
use Nucleo\Modulos\Saas\ResolvedorTenant;
use Nucleo\Visao\GerenciadorVisao;
use Regras\ServicoAssinaturasRecorrentes;
use Throwable;

/**
 * Controlador HTTP do Módulo de Gestão de Contratos e Assinaturas Recorrentes.
 *
 * Gerencia as requisições de renderização de telas em Alpine.js e as APIs RESTful
 * multi-tenant para listagem, persistência, exclusão lógica (Soft Delete) e emissão PIX.
 */
class ControladorAssinaturas
{
    private RepositorioAssinaturas $repositorio;
    private ServicoAssinaturasRecorrentes $servico;
    private GerenciadorVisao $gerenciadorVisao;
    private ResolvedorTenant $resolvedorTenant;

    public function __construct(
        ?RepositorioAssinaturas $repositorio = null,
        ?ServicoAssinaturasRecorrentes $servico = null,
        ?GerenciadorVisao $gerenciadorVisao = null,
        ?ResolvedorTenant $resolvedorTenant = null
    ) {
        $this->repositorio = $repositorio ?? new RepositorioAssinaturas();
        $this->servico = $servico ?? new ServicoAssinaturasRecorrentes($this->repositorio);
        $this->gerenciadorVisao = $gerenciadorVisao ?? new GerenciadorVisao();
        $this->resolvedorTenant = $resolvedorTenant ?? new ResolvedorTenant();
    }

    /**
     * Resolve o identificador do tenant da requisição ativa.
     */
    private function obterTenantId(Requisicao $requisicao): ?int
    {
        if (ContextoTenant::temTenantAtivo()) {
            return (int)ContextoTenant::obterAtivo()->id;
        }

        $identificador = $this->resolvedorTenant->resolverIdentificador($requisicao, false);
        if ($identificador !== null && is_numeric($identificador)) {
            return (int)$identificador;
        }

        return null;
    }

    /**
     * Renderiza a visão web reativa em Alpine.js com suporte aos 3 modos de tema.
     */
    public function tela(Requisicao $requisicao): Resposta
    {
        $idioma = $requisicao->obterIdiomaPreferido();
        Tradutor::instancia()->definirIdioma($idioma);

        $idTenant = $this->obterTenantId($requisicao);
        if ($idTenant === null) {
            return Resposta::redirecionar('/login?mensagem=tenant_obrigatorio');
        }

        $assinaturas = $this->repositorio->listar($idTenant);
        $contatos = $this->repositorio->listarContatosDisponiveis($idTenant);

        $html = $this->gerenciadorVisao->renderizar('crm.assinaturas', [
            'titulo' => Tradutor::instancia()->traduzir('assinaturas.titulo_pagina'),
            'assinaturas' => $assinaturas,
            'contatos' => $contatos,
            'idTenant' => $idTenant,
            'idiomaAtual' => $idioma,
        ]);

        return Resposta::html($html);
    }

    /**
     * API REST: Retorna a lista de assinaturas do tenant em formato JSON.
     */
    public function apiListar(Requisicao $requisicao): Resposta
    {
        $idTenant = $this->obterTenantId($requisicao);
        if ($idTenant === null) {
            return Resposta::json([
                'sucesso' => false,
                'erro' => 'Acesso negado: Locatário (tenant) não identificado.',
            ], 401);
        }

        $situacao = $requisicao->obterParametro('situacao');
        $lista = $this->repositorio->listar($idTenant, is_string($situacao) ? $situacao : null);

        return Resposta::json([
            'sucesso' => true,
            'tenant_id' => $idTenant,
            'total' => count($lista),
            'assinaturas' => $lista,
        ]);
    }

    /**
     * API REST: Persiste ou atualiza uma assinatura recorrente.
     */
    public function apiSalvar(Requisicao $requisicao): Resposta
    {
        $idTenant = $this->obterTenantId($requisicao);
        if ($idTenant === null) {
            return Resposta::json([
                'sucesso' => false,
                'erro' => 'Acesso negado: Locatário (tenant) não identificado.',
            ], 401);
        }

        $dados = $requisicao->obterJson() ?: $requisicao->dadosPost;
        if (!is_array($dados) || empty($dados)) {
            return Resposta::json([
                'sucesso' => false,
                'erro' => Tradutor::instancia()->traduzir('assinaturas.erro_salvar'),
            ], 400);
        }

        try {
            $idAssinatura = isset($dados['id']) && is_numeric($dados['id']) ? (int)$dados['id'] : 0;

            if ($idAssinatura > 0) {
                $atualizado = $this->repositorio->atualizar($idAssinatura, $dados, $idTenant);
                if (!$atualizado) {
                    return Resposta::json([
                        'sucesso' => false,
                        'erro' => Tradutor::instancia()->traduzir('assinaturas.erro_salvar'),
                    ], 404);
                }

                return Resposta::json([
                    'sucesso' => true,
                    'mensagem' => Tradutor::instancia()->traduzir('assinaturas.sucesso_atualizar'),
                    'id' => $idAssinatura,
                ]);
            }

            $novoId = $this->repositorio->salvar($dados, $idTenant);
            return Resposta::json([
                'sucesso' => true,
                'mensagem' => Tradutor::instancia()->traduzir('assinaturas.sucesso_salvar'),
                'id' => $novoId,
            ], 201);
        } catch (InvalidArgumentException $e) {
            return Resposta::json([
                'sucesso' => false,
                'erro' => $e->getMessage(),
            ], 422);
        } catch (Throwable $e) {
            return Resposta::json([
                'sucesso' => false,
                'erro' => Tradutor::instancia()->traduzir('assinaturas.erro_salvar') . ': ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * API REST: Executa a exclusão lógica (Soft Delete) de uma assinatura.
     */
    public function apiExcluir(Requisicao $requisicao, array $params = []): Resposta
    {
        $idTenant = $this->obterTenantId($requisicao);
        if ($idTenant === null) {
            return Resposta::json([
                'sucesso' => false,
                'erro' => 'Acesso negado: Locatário (tenant) não identificado.',
            ], 401);
        }

        $id = isset($params['id']) && is_numeric($params['id'])
            ? (int)$params['id']
            : (int)($requisicao->obterParametro('id') ?: ($requisicao->obterJson()['id'] ?? 0));

        if ($id <= 0) {
            return Resposta::json([
                'sucesso' => false,
                'erro' => 'Identificador da assinatura inválido.',
            ], 400);
        }

        $excluido = $this->repositorio->excluirLogicamente($id, $idTenant);
        if (!$excluido) {
            return Resposta::json([
                'sucesso' => false,
                'erro' => Tradutor::instancia()->traduzir('assinaturas.erro_excluir'),
            ], 404);
        }

        return Resposta::json([
            'sucesso' => true,
            'mensagem' => Tradutor::instancia()->traduzir('assinaturas.sucesso_excluir'),
        ]);
    }

    /**
     * API REST: Emite a cobrança com payload "PIX Copia e Cola" para a assinatura.
     */
    public function apiGerarPix(Requisicao $requisicao, array $params = []): Resposta
    {
        $idTenant = $this->obterTenantId($requisicao);
        if ($idTenant === null) {
            return Resposta::json([
                'sucesso' => false,
                'erro' => 'Acesso negado: Locatário (tenant) não identificado.',
            ], 401);
        }

        $id = isset($params['id']) && is_numeric($params['id'])
            ? (int)$params['id']
            : (int)($requisicao->obterParametro('id') ?: ($requisicao->obterJson()['id'] ?? 0));

        if ($id <= 0) {
            return Resposta::json([
                'sucesso' => false,
                'erro' => 'Identificador da assinatura inválido.',
            ], 400);
        }

        $dadosJson = $requisicao->obterJson() ?: $requisicao->dadosPost;
        $chavePix = isset($dadosJson['chave_pix']) && is_string($dadosJson['chave_pix']) ? trim($dadosJson['chave_pix']) : null;

        try {
            $resultado = $this->servico->emitirCobrancaPix($id, $idTenant, $chavePix);
            return Resposta::json([
                'sucesso' => true,
                'mensagem' => Tradutor::instancia()->traduzir('assinaturas.sucesso_pix_gerado'),
                'dados' => $resultado,
            ]);
        } catch (Throwable $e) {
            return Resposta::json([
                'sucesso' => false,
                'erro' => $e->getMessage(),
            ], 400);
        }
    }
}
