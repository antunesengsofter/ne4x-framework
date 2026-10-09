<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Saas;

use DomainException;

/**
 * Lançada quando um locatário excede os limites de recursos contratados em seu plano.
 */
class ExcecaoLimiteTenant extends DomainException
{
}
