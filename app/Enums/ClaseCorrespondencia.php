<?php

namespace App\Enums;

enum ClaseCorrespondencia: string
{
    case Memo = 'Memo';
    case Oficio = 'Oficio';

    public function plural(): string
    {
        return match ($this) {
            self::Memo => 'memos',
            self::Oficio => 'oficios',
        };
    }
}
