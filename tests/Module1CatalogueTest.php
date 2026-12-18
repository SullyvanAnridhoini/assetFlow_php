<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Models/BaseModel.php';
require_once __DIR__ . '/../app/Models/Asset.php';
require_once __DIR__ . '/../app/Services/AssetValidator.php';

use App\Models\Asset;
use App\Services\AssetValidator;

$ok = 0;
$ko = 0;

function verifier(bool $condition, string $nom): void
{
    global $ok, $ko;
    if ($condition) {
        echo "réussi : $nom\n";
        $ok++;
    } else {
        echo "RATÉ   : $nom\n";
        $ko++;
    }
}

function donneesValides(array $surcharge = []): array
{
    return array_merge([
        'code_inventaire' => 'AST-00101',
        'designation' => 'Dell Latitude 7440',
        'type' => 'laptop',
        'date_achat' => '2026-11-15',
        'valeur_achat' => '1199.99',
    ], $surcharge);
}

function erreurs(array $surcharge, ?callable $existe = null): array
{
    return AssetValidator::validate(donneesValides($surcharge), $existe)['errors'];
}

verifier(erreurs([]) === [], 'un matériel valide ne produit aucune erreur');
verifier(isset(erreurs(['code_inventaire' => 'AST-12'])['code_inventaire']), 'code AST-12 rejeté');
verifier(isset(erreurs(['code_inventaire' => 'XXX-00001'])['code_inventaire']), 'mauvais préfixe rejeté');
verifier(isset(erreurs(['code_inventaire' => 'AST-000011'])['code_inventaire']), '6 chiffres rejetés');
verifier(erreurs(['code_inventaire' => ' ast-00101 ']) === [], 'code en minuscules et avec espaces normalisé');
verifier(isset(erreurs([], static fn(string $c): bool => true)['code_inventaire']), 'code déjà en base rejeté');
verifier(isset(erreurs(['type' => 'tablette'])['type']), 'type inconnu rejeté');
foreach (['laptop', 'ecran', 'smartphone', 'accessoire'] as $t) {
    verifier(erreurs(['type' => $t]) === [], "type $t accepté");
}
verifier(isset(erreurs(['date_achat' => '2026-02-30'])['date_achat']), 'date inexistante rejetée');
verifier(isset(erreurs(['date_achat' => ''])['date_achat']), 'date vide rejetée');
verifier(isset(erreurs(['valeur_achat' => '0'])['valeur_achat']), 'valeur 0 rejetée');
verifier(isset(erreurs(['valeur_achat' => '-5'])['valeur_achat']), 'valeur négative rejetée');
verifier(isset(erreurs(['valeur_achat' => 'abc'])['valeur_achat']), 'valeur non numérique rejetée');
verifier(erreurs(['valeur_achat' => '1199,99']) === [], 'virgule décimale acceptée');
verifier(isset(erreurs(['designation' => '   '])['designation']), 'désignation vide rejetée');
verifier(isset(erreurs(['designation' => str_repeat('a', 151)])['designation']), 'désignation trop longue rejetée');

$pdo = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$pdo->exec("CREATE TABLE assets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    code_inventaire TEXT NOT NULL UNIQUE,
    designation TEXT NOT NULL,
    type TEXT NOT NULL,
    statut TEXT NOT NULL DEFAULT 'disponible',
    valeur_achat REAL NOT NULL DEFAULT 0,
    date_achat TEXT NOT NULL
)");

$model = new Asset($pdo);
verifier($model->codeExists('AST-00101') === false, 'code absent avant insertion');

$resultat = AssetValidator::validate(donneesValides(), [$model, 'codeExists']);
$id = $model->create($resultat['data']);
verifier($id > 0, 'create() retourne un identifiant');

$ligne = $pdo->query('SELECT * FROM assets WHERE id = ' . $id)->fetch();
verifier($ligne['statut'] === 'disponible', 'le matériel créé est « disponible »');
verifier($ligne['code_inventaire'] === 'AST-00101' && (float) $ligne['valeur_achat'] === 1199.99, 'les données sont bien persistées');
verifier($model->codeExists('AST-00101') === true, 'code présent après insertion');
verifier(isset(AssetValidator::validate(donneesValides(), [$model, 'codeExists'])['errors']['code_inventaire']), 'un doublon est refusé via la base');

$model->create(AssetValidator::validate(donneesValides([
    'code_inventaire' => 'AST-00102',
    'designation' => "x'); DROP TABLE assets;--",
]))['data']);
verifier((int) $pdo->query('SELECT COUNT(*) FROM assets')->fetchColumn() === 2, 'tentative d\'injection SQL neutralisée');

echo "\n$ok réussis, $ko ratés\n";
exit($ko === 0 ? 0 : 1);
