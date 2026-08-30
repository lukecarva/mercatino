<?php

namespace App\Services;

class MessageFilterService
{
    // Número estruturado (ex: (11) 98765-4321, +55 11 98765-4321)
    private const PHONE_PATTERN = '/(?:\+?55[\s.\-]?)?(?:\(?\d{2}\)?[\s.\-]?)?(?:9[\s.\-]?)?\d{4}[\s.\-]?\d{4}/';

    // Número ofuscado com espaços/pontos/traços entre dígitos (ex: "9 8 7 6 5 4 3 2 1")
    // Exige pelo menos 1 separador entre os primeiros dois dígitos → evita falso positivo em CEPs/SKUs consecutivos
    private const SPACED_PHONE_PATTERN = '/\d[\s.\-\/()]{1,2}\d(?:[\s.\-\/()]{0,2}\d){7,9}/';

    // E-mails, incluindo "@" com espaços ao redor
    private const EMAIL_PATTERN = '/[a-zA-Z0-9._%+\-]+\s*[@＠]\s*[a-zA-Z0-9.\-]+\s*\.\s*[a-zA-Z]{2,}/';

    // Palavras e frases que indicam tentativa de contato externo
    private const OBFUSCATION_PATTERN = '/\b(?:
        arroba | aroba | a\s*r\s*r\s*o\s*b\s*a |
        ponto\s+com | pt\.?\s*com |
        whatsapp | whats\s*app | whats |
        zap\s*zap | zap |
        telegram |
        insta(?:gram)? |
        discord | signal | snapchat | kik |
        me\s+chama | me\s+liga |
        direct | \bdm\b
    )\b/ix';

    public function hasContactInfo(string $text): bool
    {
        return (bool) (
            preg_match(self::PHONE_PATTERN, $text)
            || preg_match(self::SPACED_PHONE_PATTERN, $text)
            || preg_match(self::EMAIL_PATTERN, $text)
            || preg_match(self::OBFUSCATION_PATTERN, $text)
        );
    }
}
