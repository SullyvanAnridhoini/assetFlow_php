<?php
declare(strict_types=1);

namespace App\Services;

final class AssetValidator
{
    public const TYPES = ['laptop', 'ecran', 'smartphone', 'accessoire'];
    public const CODE_PATTERN = '/^AST-[0-9]{5}$/';
    private const VALEUR_MAX = 99999999.99;

    public const MOTIF_MIN = 5;
    public const MOTIF_MAX = 255;

    public static function validateMotif(mixed $motif): array
    {
        $motif = trim((string) $motif);
        $longueur = mb_strlen($motif);

        if ($longueur < self::MOTIF_MIN) {
            return ['error' => 'Le motif de mise au rebut est obligatoire (' . self::MOTIF_MIN . ' caractères minimum).', 'motif' => $motif];
        }
        if ($longueur > self::MOTIF_MAX) {
            return ['error' => 'Le motif ne doit pas dépasser ' . self::MOTIF_MAX . ' caractères.', 'motif' => $motif];
        }

        return ['error' => null, 'motif' => $motif];
    }

    public static function validate(array $input, ?callable $codeExists = null): array
    {
        $errors = [];

        $code = strtoupper(trim((string) ($input['code_inventaire'] ?? '')));
        $designation = trim((string) ($input['designation'] ?? ''));
        $type = (string) ($input['type'] ?? '');
        $dateAchat = trim((string) ($input['date_achat'] ?? ''));
        $valeurBrute = trim((string) ($input['valeur_achat'] ?? ''));

        if (preg_match(self::CODE_PATTERN, $code) !== 1) {
            $errors['code_inventaire'] = 'Le code doit respecter le format AST-00000 (5 chiffres).';
        } elseif ($codeExists !== null && $codeExists($code)) {
            $errors['code_inventaire'] = 'Ce code d\'inventaire existe déjà.';
        }

        if ($designation === '') {
            $errors['designation'] = 'La désignation est obligatoire.';
        } elseif (mb_strlen($designation) > 150) {
            $errors['designation'] = 'La désignation ne doit pas dépasser 150 caractères.';
        }

        if (!in_array($type, self::TYPES, true)) {
            $errors['type'] = 'Le type doit être laptop, ecran, smartphone ou accessoire.';
        }

        if (!self::isValidDate($dateAchat)) {
            $errors['date_achat'] = 'La date d\'achat est invalide (format AAAA-MM-JJ).';
        }

        $valeur = str_replace(',', '.', $valeurBrute);
        if ($valeur === '' || !is_numeric($valeur) || (float) $valeur <= 0) {
            $errors['valeur_achat'] = 'La valeur d\'achat doit être un nombre strictement positif.';
        } elseif ((float) $valeur > self::VALEUR_MAX) {
            $errors['valeur_achat'] = 'La valeur d\'achat est trop élevée.';
        }

        return [
            'errors' => $errors,
            'data' => [
                'code_inventaire' => $code,
                'designation' => $designation,
                'type' => $type,
                'date_achat' => $dateAchat,
                'valeur_achat' => is_numeric($valeur) ? round((float) $valeur, 2) : 0.0,
            ],
        ];
    }

    private static function isValidDate(string $date): bool
    {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }
}
