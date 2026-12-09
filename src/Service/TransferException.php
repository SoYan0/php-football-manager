<?php

declare(strict_types=1);

namespace App\Service;

use DomainException;

/** A transfer rule was broken; the message is shown to the user. */
final class TransferException extends DomainException
{
}
