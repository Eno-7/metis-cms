<?php

declare(strict_types=1);

/**
 * {{theme:year}} gibi alanlar düz metin olarak gösterilir.
 * contact_recipient ile formun alıcısını değiştirebilirsiniz.
 * contact_saved, mesaj kaydedildikten sonra çağrılır.
 */
return [
    'fields' => static function (array $context): array {
        return [
            'year' => date('Y'),
            'company' => $context['site']['company'] ?? $context['name'],
        ];
    },
    'contact_recipient' => static function (string $recipient, array $submission): string {
        return $recipient;
    },
    'contact_saved' => static function (array $submission): void {
        // $submission alanları: id, sender, email, message, lang.
    },
];
