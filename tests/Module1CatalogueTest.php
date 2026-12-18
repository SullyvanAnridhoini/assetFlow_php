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
    date_achat TEXT NOT NULL,
    motif_rebut TEXT NULL,
    created_at TEXT NULL
)");

$pdo->exec("CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT, prenom TEXT, email TEXT)");
$pdo->exec("CREATE TABLE assignments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    asset_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    date_debut TEXT,
    date_fin_prevue TEXT,
    date_restitution TEXT NULL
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

verifier(AssetValidator::validateMotif('')['error'] !== null, 'motif vide refusé');
verifier(AssetValidator::validateMotif('   ab ')['error'] !== null, 'motif trop court refusé');
verifier(AssetValidator::validateMotif(str_repeat('a', 256))['error'] !== null, 'motif trop long refusé');
verifier(AssetValidator::validateMotif('  Écran cassé  ') === ['error' => null, 'motif' => 'Écran cassé'], 'motif valide accepté et nettoyé');

verifier($model->archive($id, 'Carte mère hors service') === true, 'archive() met le matériel au rebut');
$ligne = $pdo->query('SELECT * FROM assets WHERE id = ' . $id)->fetch();
verifier($ligne['statut'] === 'rebut' && $ligne['motif_rebut'] === 'Carte mère hors service', 'statut rebut et motif enregistrés');
verifier((int) $pdo->query('SELECT COUNT(*) FROM assets')->fetchColumn() === 2, 'archivage logique : la ligne est conservée');
verifier($model->archive($id, 'Deuxième tentative') === false, 'un matériel déjà au rebut ne peut pas être ré-archivé');
verifier($model->archive(9999, 'Inconnu') === false, 'archivage d\'un id inconnu refusé');
$pdo->exec("UPDATE assets SET statut = 'attribue' WHERE code_inventaire = 'AST-00102'");
$idAttribue = (int) $pdo->query("SELECT id FROM assets WHERE code_inventaire = 'AST-00102'")->fetchColumn();
verifier($model->archive($idAttribue, 'Tentative sur attribué') === false, 'un matériel attribué ne peut pas être mis au rebut');
verifier($model->findById($id)['statut'] === 'rebut', 'findById reflète le statut rebut');

echo "\n$ok réussis, $ko ratés\n";
exit($ko === 0 ? 0 : 1);
