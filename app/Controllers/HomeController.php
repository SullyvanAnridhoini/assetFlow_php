<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Models\Asset;
use App\Services\AssetValidator;
use PDOException;

class HomeController extends BaseController
{
    public function index(): void
    {
        $modules = [
            [
                'code' => 'M1',
                'titre' => 'Référencement',
                'description' => 'Enregistrement initial des équipements, caractéristiques techniques, valeur d’achat et génération du code d’inventaire.',
                'route' => 'form',
            ],
            [
                'code' => 'M2',
                'titre' => 'Recherche',
                'description' => 'Recherche multicritère, filtrage par statut ou type, et consultation détaillée de la fiche d’un équipement.',
                'route' => 'assets',
            ],
            [
                'code' => 'M3',
                'titre' => 'Sorties',
                'description' => 'Attribution de matériel aux collaborateurs, date de remise et date prévisionnelle de retour.',
                'route' => 'assignments-create',
            ],
            [
                'code' => 'M4',
                'titre' => 'Restitutions',
                'description' => 'Enregistrement de la restitution du matériel, constat de l’état et remise en disponibilité dans le parc.',
                'route' => 'assignments-return',
            ],
            [
                'code' => 'M5',
                'titre' => 'Maintenance',
                'description' => 'Déclaration de panne, suivi du cycle de vie du ticket d’incident et enregistrement des coûts de réparation.',
                'route' => 'maintenance',
            ],
            [
                'code' => 'M6',
                'titre' => 'Dashboard DSI',
                'description' => 'Tableau de bord décisionnel, volumétrie du parc, valorisation financière globale et disponibilité.',
                'route' => 'dashboard',
            ],
            [
                'code' => 'M7',
                'titre' => 'Alertes de retard',
                'description' => 'Détection automatique des dépassements de date de prêt et génération des alertes de relance.',
                'route' => 'overdue-alerts',
            ],
            [
                'code' => 'M8',
                'titre' => 'Profils & Droits',
                'description' => 'Gestion des habilitations, authentification des utilisateurs et contrôle d’accès selon les rôles DSI.',
                'route' => 'users-roles',
            ],
        ];

        $this->render('home/index', [
            'pageTitle' => 'AssetFlow — Portail DSI',
            'modules' => $modules,
        ]);
    }

    public function assets(): void
    {
        $dbConnected = false;
        $assets = [];

        try {
            if (Database::isConnected()) {
                $dbConnected = true;
                $assetModel = new Asset();
                $assets = $assetModel->findAll();
            }
        } catch (PDOException $e) {
            $dbConnected = false;
        }

        $this->render('assets/index', [
            'pageTitle' => 'Inventaire du Parc Matériel',
            'dbConnected' => $dbConnected,
            'assets' => $assets,
        ]);
    }

    public function view(): void
    {
        $this->renderFiche([], '', isset($_GET['archived']));
    }

    public function archive(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('index.php?route=assets');
        }

        $id = $this->assetId();
        $check = AssetValidator::validateMotif($_POST['motif_rebut'] ?? '');
        $errors = [];

        if ($check['error'] !== null) {
            $errors['motif_rebut'] = $check['error'];
        } else {
            try {
                if ((new Asset())->archive($id, $check['motif'])) {
                    $this->redirect('index.php?route=asset&id=' . $id . '&archived=1');
                }
                $errors['global'] = 'Mise au rebut impossible : le matériel est introuvable, déjà au rebut ou actuellement attribué.';
            } catch (PDOException $e) {
                error_log('[AssetFlow] ' . $e->getMessage());
                $errors['global'] = 'Mise au rebut impossible : base de données indisponible.';
            }
        }

        $this->renderFiche($errors, $check['motif'], false);
    }

    private function assetId(): int
    {
        return (int) filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0, 'min_range' => 1]]);
    }

    private function renderFiche(array $errors, string $motif, bool $archived): void
    {
        $asset = null;

        try {
            $id = $this->assetId();
            $asset = $id > 0 ? (new Asset())->findById($id) : null;
        } catch (PDOException $e) {
            error_log('[AssetFlow] ' . $e->getMessage());
            $errors['global'] = 'Base de données indisponible.';
        }

        if ($asset === null && !isset($errors['global'])) {
            http_response_code(404);
        }

        $this->render('assets/show', [
            'pageTitle' => 'Fiche matériel',
            'asset' => $asset,
            'errors' => $errors,
            'motif' => $motif,
            'archived' => $archived,
        ]);
    }

    public function form(): void
    {
        $errors = [];
        $old = [];
        $created = isset($_GET['created']);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $old = $_POST;

            try {
                $assetModel = null;
                $codeExists = static function (string $code) use (&$assetModel): bool {
                    $assetModel ??= new Asset();
                    return $assetModel->codeExists($code);
                };
                $result = AssetValidator::validate($_POST, $codeExists);
                $errors = $result['errors'];

                if ($errors === []) {
                    $assetModel->create($result['data']);
                    $this->redirect('index.php?route=form&created=1');
                }
            } catch (PDOException $e) {
                error_log('[AssetFlow] ' . $e->getMessage());
                $errors['global'] = 'Enregistrement impossible : base de données indisponible.';
            }
        }

        $this->render('form/index', [
            'pageTitle' => 'Enregistrer un matériel',
            'errors' => $errors,
            'old' => $old,
            'created' => $created,
            'types' => AssetValidator::TYPES,
        ]);
    }
}
