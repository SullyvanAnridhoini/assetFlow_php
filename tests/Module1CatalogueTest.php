<?php
declare(strict_types=1);

final class CatalogueService
{
    private const TYPES_VALIDES = ['laptop', 'ecran', 'smartphone', 'accessoire'];

    public static function validerCode(string $code): bool
    {
        return preg_match('/^AST-[0-9]{5}$/', $code) === 1;
    }

    /**
     * @param array{code: string, type: string, date_achat: string, valeur: float|int} $data
     * @throws InvalidArgumentException
     */
    public static function validerCreationAsset(array $data): bool
    {
        if (!self::validerCode((string) ($data['code'] ?? ''))) {
            throw new InvalidArgumentException('Code équipement invalide (attendu : AST-00000).');
        }

        if (!in_array((string) ($data['type'] ?? ''), self::TYPES_VALIDES, true)) {
            throw new InvalidArgumentException('Type équipement invalide.');
        }

        if (strtotime((string) ($data['date_achat'] ?? '')) === false) {
            throw new InvalidArgumentException('Date d\'achat invalide.');
        }

        if (!isset($data['valeur']) || !is_numeric($data['valeur']) || (float) $data['valeur'] <= 0) {
            throw new InvalidArgumentException('La valeur d\'achat doit être strictement positive.');
        }

        return true;
    }

    public static function verifierMiseAuRebut(?string $motifRebut): string
    {
        $motifNettoye = trim((string) $motifRebut);
        if ($motifNettoye === '') {
            throw new InvalidArgumentException('Le motif de mise au rebut est obligatoire.');
        }

        return 'rebut';
    }
}

function assertTrue(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException("ÉCHEC : " . $message);
    }
}

function assertSame(mixed $attendu, mixed $reel, string $message): void
{
    if ($attendu !== $reel) {
        $attenduStr = var_export($attendu, true);
        $reelStr = var_export($reel, true);
        throw new RuntimeException("ÉCHEC ($message) : attendu $attenduStr, obtenu $reelStr.");
    }
}

function assertThrows(callable $callback, string $expectedExceptionClass, string $message): void
{
    try {
        $callback();
    } catch (Throwable $e) {
        if ($e instanceof $expectedExceptionClass) {
            return;
        }
        throw new RuntimeException("ÉCHEC ($message) : exception " . $e::class . " levée au lieu de $expectedExceptionClass.");
    }
    throw new RuntimeException("ÉCHEC ($message) : aucune exception levée.");
}


$codeOk = 'AST-00101';


$estValide = CatalogueService::validerCode($codeOk);


assertTrue($estValide === true, 'AST-00101 doit correspondre à ^AST-[0-9]{5}$.');


$codeKo = 'AST-12';


$estInvalide = CatalogueService::validerCode($codeKo);


assertTrue($estInvalide === false, 'AST-12 doit être rejeté.');


$payloadValide = [
    'code' => 'AST-00010',
    'type' => 'laptop',
    'date_achat' => '2026-11-15',
    'valeur' => 1199.99,
];


$creationOk = CatalogueService::validerCreationAsset($payloadValide);


assertTrue($creationOk === true, 'Un équipement valide doit passer la validation.');


$payloadValeurInvalide = [
    'code' => 'AST-00011',
    'type' => 'ecran',
    'date_achat' => '2026-11-15',
    'valeur' => 0,
];


assertThrows(
    static fn() => CatalogueService::validerCreationAsset($payloadValeurInvalide),
    InvalidArgumentException::class,
    'Une valeur d\'achat nulle ou négative doit lever InvalidArgumentException.'
);


$motif = 'Écran fissuré irréparable';


$statutFinal = CatalogueService::verifierMiseAuRebut($motif);


assertSame('rebut', $statutFinal, 'Le statut doit passer à rebut lorsqu\'un motif est fourni.');


$motifVide = '   ';


assertThrows(
    static fn() => CatalogueService::verifierMiseAuRebut($motifVide),
    InvalidArgumentException::class,
    'Une mise au rebut sans motif doit lever InvalidArgumentException.'
);

echo "OK : Tous les tests unitaires du Module 1 ont réussi.\n";
