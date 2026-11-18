<?php

namespace App\Exceptions;

use RuntimeException;

class EnrollmentException extends RuntimeException
{
    public static function alreadyEnrolled(): self
    {
        return new self('Účastník je do tohoto kurzu již přihlášen.');
    }

    public static function courseFull(): self
    {
        return new self('Kurz je plně obsazen, není volné místo.');
    }

    public static function cancelledCannotComplete(): self
    {
        return new self('Zrušenou přihlášku nelze označit jako dokončenou. Nejprve účastníka znovu přihlaste.');
    }
}
