<?php

namespace App\Services;

class CommentModerationService
{
    public function inspect(string $body): array
    {
        $score = 0;
        $reasons = [];
        $plain = trim(strip_tags($body));

        if (preg_match_all('~https?://|www\.~iu', $plain) > 2) {
            $score += 65;
            $reasons[] = 'Çok sayıda bağlantı';
        }
        if (preg_match('/(.)\1{8,}/u', $plain)) {
            $score += 25;
            $reasons[] = 'Tekrarlanan karakterler';
        }
        if (mb_strlen($plain) > 80 && preg_match_all('/[A-ZÇĞİÖŞÜ]/u', $plain) > mb_strlen($plain) * 0.65) {
            $score += 20;
            $reasons[] = 'Aşırı büyük harf kullanımı';
        }
        foreach (config('moderation.blocked_terms', []) as $term) {
            if ($term !== '' && str_contains(mb_strtolower($plain), mb_strtolower($term))) {
                $score += 70;
                $reasons[] = 'Yasaklı ifade eşleşmesi';
                break;
            }
        }

        return ['status' => $score >= 60 ? 'pending' : 'approved', 'score' => min(100, $score), 'reason' => $reasons === [] ? null : implode(', ', $reasons)];
    }
}
