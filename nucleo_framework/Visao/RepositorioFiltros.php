<?php

declare(strict_types=1);

namespace Nucleo\Visao;

use DateTimeInterface;
use DateTimeImmutable;
use Throwable;

/**
 * Catálogo e Executor de Filtros de Formatação do Motor de Templates.
 * 
 * Inspirado nas melhores práticas do Symfony Twig e Nette Latte.
 * Oferece encadeamento de filtros com alta performance e suporte a extensões em runtime.
 */
class RepositorioFiltros
{
    private static ?self $instancia = null;

    /**
     * @var array<string, callable> Filtros registrados
     */
    private array $filtros = [];

    public function __construct()
    {
        $this->registrarFiltrosNativos();
    }

    public static function instancia(): self
    {
        if (self::$instancia === null) {
            self::$instancia = new self();
        }
        return self::$instancia;
    }

    /**
     * Registra um novo filtro customizado.
     */
    public function adicionarFiltro(string $nome, callable $funcao): void
    {
        $this->filtros[strtolower($nome)] = $funcao;
    }

    /**
     * Aplica um filtro registrado sobre um valor.
     */
    public function aplicar(mixed $valor, string $nomeFiltro, array $argumentos = []): mixed
    {
        $nomeNormalizado = strtolower(trim($nomeFiltro));
        if (isset($this->filtros[$nomeNormalizado])) {
            return ($this->filtros[$nomeNormalizado])($valor, ...$argumentos);
        }

        // Se o filtro não for encontrado, retorna o valor original sem interromper a tela
        return $valor;
    }

    /**
     * Registra o conjunto completo de filtros utilitários de alta velocidade.
     */
    private function registrarFiltrosNativos(): void
    {
        // 1. Filtros de Texto
        $this->adicionarFiltro('maiusculo', fn(mixed $v) => mb_strtoupper((string)$v, 'UTF-8'));
        $this->adicionarFiltro('upper', fn(mixed $v) => mb_strtoupper((string)$v, 'UTF-8'));

        $this->adicionarFiltro('minusculo', fn(mixed $v) => mb_strtolower((string)$v, 'UTF-8'));
        $this->adicionarFiltro('lower', fn(mixed $v) => mb_strtolower((string)$v, 'UTF-8'));

        $this->adicionarFiltro('capitalizar', fn(mixed $v) => mb_convert_case((string)$v, MB_CASE_TITLE, 'UTF-8'));
        $this->adicionarFiltro('capitalize', fn(mixed $v) => mb_convert_case((string)$v, MB_CASE_TITLE, 'UTF-8'));

        $this->adicionarFiltro('limitar', function (mixed $v, int $limite = 100, string $sufixo = '...'): string {
            $texto = (string)$v;
            if (mb_strlen($texto, 'UTF-8') <= $limite) {
                return $texto;
            }
            return mb_substr($texto, 0, $limite, 'UTF-8') . $sufixo;
        });
        $this->adicionarFiltro('truncate', fn(mixed $v, int $limite = 100, string $sufixo = '...') => 
            $this->aplicar($v, 'limitar', [$limite, $sufixo])
        );

        $this->adicionarFiltro('padrao', function (mixed $v, mixed $padrao = ''): mixed {
            if ($v === null || $v === '' || (is_array($v) && empty($v))) {
                return $padrao;
            }
            return $v;
        });
        $this->adicionarFiltro('default', fn(mixed $v, mixed $padrao = '') => $this->aplicar($v, 'padrao', [$padrao]));

        // 2. Filtros Numéricos e Financeiros
        $this->adicionarFiltro('moeda', function (mixed $v, string $simbolo = 'R$ '): string {
            $num = is_numeric($v) ? (float)$v : 0.0;
            return $simbolo . number_format($num, 2, ',', '.');
        });
        $this->adicionarFiltro('currency', fn(mixed $v, string $simbolo = 'R$ ') => $this->aplicar($v, 'moeda', [$simbolo]));

        $this->adicionarFiltro('numero', function (mixed $v, int $decimais = 2): string {
            $num = is_numeric($v) ? (float)$v : 0.0;
            return number_format($num, $decimais, ',', '.');
        });
        $this->adicionarFiltro('number', fn(mixed $v, int $decimais = 2) => $this->aplicar($v, 'numero', [$decimais]));

        $this->adicionarFiltro('porcentagem', function (mixed $v, int $decimais = 1): string {
            $num = is_numeric($v) ? (float)$v : 0.0;
            return number_format($num, $decimais, ',', '.') . '%';
        });
        $this->adicionarFiltro('percent', fn(mixed $v, int $decimais = 1) => $this->aplicar($v, 'porcentagem', [$decimais]));

        // 3. Filtros Temporais e Datas
        $this->adicionarFiltro('data', function (mixed $v, string $formato = 'd/m/Y H:i'): string {
            if ($v instanceof DateTimeInterface) {
                return $v->format($formato);
            }
            if (is_numeric($v)) {
                return date($formato, (int)$v);
            }
            if (is_string($v) && trim($v) !== '') {
                try {
                    $dt = new DateTimeImmutable($v);
                    return $dt->format($formato);
                } catch (Throwable) {
                    return $v;
                }
            }
            return '';
        });
        $this->adicionarFiltro('date', fn(mixed $v, string $formato = 'd/m/Y H:i') => $this->aplicar($v, 'data', [$formato]));

        $this->adicionarFiltro('tempo_atras', function (mixed $v): string {
            $timestamp = null;
            if ($v instanceof DateTimeInterface) {
                $timestamp = $v->getTimestamp();
            } elseif (is_numeric($v)) {
                $timestamp = (int)$v;
            } elseif (is_string($v) && trim($v) !== '') {
                $ts = strtotime($v);
                if ($ts !== false) {
                    $timestamp = $ts;
                }
            }

            if ($timestamp === null) {
                return '';
            }

            $diferenca = time() - $timestamp;
            if ($diferenca < 60) {
                return 'agora mesmo';
            }
            if ($diferenca < 3600) {
                $minutos = (int)floor($diferenca / 60);
                return "há {$minutos} " . ($minutos === 1 ? 'minuto' : 'minutos');
            }
            if ($diferenca < 86400) {
                $horas = (int)floor($diferenca / 3600);
                return "há {$horas} " . ($horas === 1 ? 'hora' : 'horas');
            }
            $dias = (int)floor($diferenca / 86400);
            return "há {$dias} " . ($dias === 1 ? 'dia' : 'dias');
        });

        // 4. Estruturação e Segurança
        $this->adicionarFiltro('json', fn(mixed $v) => json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $this->adicionarFiltro('br', fn(mixed $v) => nl2br((string)$v));
        $this->adicionarFiltro('cru', fn(mixed $v) => $v);
        $this->adicionarFiltro('raw', fn(mixed $v) => $v);
    }
}
