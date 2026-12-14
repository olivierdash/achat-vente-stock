<?php

namespace Tests\Domain\Socle;

use App\Domain\Socle\ParametreService;
use App\Exceptions\RegleMetierException;
use App\Models\Socle\ParametreModel;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class ParametreServiceTest extends CIUnitTestCase
{
    /** Faux modèle : garde les paramètres en mémoire, sans base de données. */
    private function modele(array $lignes): ParametreModel
    {
        return new class ($lignes) extends ParametreModel {
            public function __construct(private array $tableauParametres)
            {
                parent::__construct();
            }

            public function find($id = null)
            {
                return $this->tableauParametres[$id] ?? null;
            }

            public function update($id = null, $row = null): bool
            {
                $this->tableauParametres[$id]['valeur'] = $row['valeur'];

                return true;
            }
        };
    }

    private function service(): ParametreService
    {
        $parametres = [
            'SEUIL_DG'            => ['cle' => 'SEUIL_DG', 'valeur' => '10000000'],
            'SEUIL_ECART_PCT'     => ['cle' => 'SEUIL_ECART_PCT', 'valeur' => '1'],
            'SEUIL_ECART_MONTANT' => ['cle' => 'SEUIL_ECART_MONTANT', 'valeur' => '500000'],
            'TEXTE'               => ['cle' => 'TEXTE', 'valeur' => 'abc'],
        ];

        $categories = [
            1 => ['id_categorie' => 1, 'seuil_ecart_pct' => null, 'seuil_ecart_montant' => null],
            2 => ['id_categorie' => 2, 'seuil_ecart_pct' => '2.50', 'seuil_ecart_montant' => null],
            3 => ['id_categorie' => 3, 'seuil_ecart_pct' => '3.00', 'seuil_ecart_montant' => '800000.00'],
        ];

        return new ParametreService(
            $this->modele($parametres),
            static fn (int $id): ?array => $categories[$id] ?? null
        );
    }

    private function attraper(callable $action): RegleMetierException
    {
        try {
            $action();
        } catch (RegleMetierException $e) {
            return $e;
        }
        $this->fail('Une RegleMetierException était attendue.');
    }

    public function testGetRenvoieLaValeur(): void
    {
        $this->assertSame('10000000', $this->service()->get('SEUIL_DG'));
    }

    public function testGetInconnu(): void
    {
        $e = $this->attraper(fn () => $this->service()->get('INCONNU'));

        $this->assertSame('PARAMETRE_INCONNU', $e->codeErreur());
        $this->assertSame(404, $e->statutHttp());
    }

    public function testGetIntRenvoieUnEntier(): void
    {
        $this->assertSame(10000000, $this->service()->getInt('SEUIL_DG'));
    }

    public function testGetIntRefuseUnTexte(): void
    {
        $e = $this->attraper(fn () => $this->service()->getInt('TEXTE'));

        $this->assertSame('PARAMETRE_INVALIDE', $e->codeErreur());
        $this->assertSame(422, $e->statutHttp());
    }

    public function testSetModifieLaValeur(): void
    {
        $service = $this->service();
        $service->set('SEUIL_DG', '20000000');

        $this->assertSame('20000000', $service->get('SEUIL_DG'));
    }

    public function testSetInconnu(): void
    {
        $e = $this->attraper(fn () => $this->service()->set('INCONNU', '1'));

        $this->assertSame('PARAMETRE_INCONNU', $e->codeErreur());
        $this->assertSame(404, $e->statutHttp());
    }

    public function testSeuilEcartCategorieSansReglage(): void
    {
        $this->assertSame(['pct' => '1', 'montant' => '500000'], $this->service()->seuilEcart(1));
    }

    public function testSeuilEcartAvecPctSeul(): void
    {
        $this->assertSame(['pct' => '2.50', 'montant' => '500000'], $this->service()->seuilEcart(2));
    }

    public function testSeuilEcartAvecLesDeuxReglages(): void
    {
        $this->assertSame(['pct' => '3.00', 'montant' => '800000.00'], $this->service()->seuilEcart(3));
    }

    public function testSeuilEcartCategorieInconnue(): void
    {
        $this->assertSame(['pct' => '1', 'montant' => '500000'], $this->service()->seuilEcart(99));
    }
}