<?php

declare(strict_types=1);

use App\Controllers\HomeController;

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Models/BaseModel.php';
require_once __DIR__ . '/../app/Models/Asset.php';
require_once __DIR__ . '/../app/Controllers/BaseController.php';
require_once __DIR__ . '/../app/Controllers/HomeController.php';

class TestableHomeController extends HomeController
{
    public string $renderedView = '';
    public array $renderedData = [];
    public ?array $fakeAsset = null;

    protected function render(string $view, array $data = []): void
    {
        $this->renderedView = $view;
        $this->renderedData = $data;
    }

    protected function findAsset(int $id): ?array
    {
        return $this->fakeAsset;
    }

    protected function isDatabaseConnected(): bool
    {
        return true;
    }
}

$valide = 0;
$rate = 0;

function verification(bool $condition, string $nomDuTest): void
{
    global $valide, $rate;
    if ($condition) {
        echo "$nomDuTest - réussi\n";
        $valide++;
    } else {
        echo "$nomDuTest - raté\n";
        $rate++;
    }
}

// test numéro 1
$_GET = ['id' => '1'];
$viewController = new TestableHomeController();
$viewController->fakeAsset = ['id' => 1, 'nom' => 'Laptop'];

$viewController->view();

verification(
    $viewController->renderedView === 'view/index',
    "view() appelle bien la vue 'view/index'"
);
verification(
    ($viewController->renderedData['pageTitle'] ?? '') === 'Caractéristiques produit',
    "view() transmet bien le bon titre de la page"
);
verification(
    is_array($viewController->renderedData['asset'] ?? null),
    "view() transmet bien 'asset' à notre vue"
);

// test numéro 2
$_GET = ['id' => '2'];
$_POST = [];
$_SERVER['REQUEST_METHOD'] = 'GET';
$modifyController = new TestableHomeController();
$modifyController->fakeAsset = ['id' => 2, 'designation' => 'Ecran'];


$modifyController->modify();

verification(
    $modifyController->renderedView === 'modify/index',
    "modify() appelle bien la vue 'modify/index'"
);
verification(
    is_array($modifyController->renderedData['asset'] ?? null),
    "modify() transmet bien 'asset' à notre formulaire"
);

// test numéro 3
$_GET = ['id' => '2'];
$_POST = ['motif_rebut' => '   '];
$_SERVER['REQUEST_METHOD'] = 'POST';
$controllerPostVide = new TestableHomeController();
$controllerPostVide->fakeAsset = ['id' => 2, 'designation' => 'Ecran'];

$controllerPostVide->modify();

verification(
    $controllerPostVide->renderedView === 'modify/index',
    "modify() avec un motif vide reste sur le formulaire 'modify/index'"
);
verification(
    !empty($controllerPostVide->renderedData['error'] ?? null),
    "modify() avec un motif vide donne un message d'erreur"
);

echo "$valide tests réussi, $rate tests raté\n";
exit($rate > 0 ? 1 : 0);
