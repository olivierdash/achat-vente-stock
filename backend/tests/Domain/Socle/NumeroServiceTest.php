<?php

namespace Tests\Domain\Socle;

use App\Domain\Socle\NumeroService;
use App\Exceptions\RegleMetierException;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Throwable;

/**
 * @internal
 */
final class NumeroServiceTest extends CIUnitTestCase
{
    private BaseConnection $connexion;

    protected function setUp(): void
    {
        parent::setUp();

        try {
            $this->connexion = \Config\Database::connect('default', false);
            $this->connexion->initialize();
            $this->connexion->transBegin();
        } catch (Throwable $e) {
            $this->markTestSkipped('Base de données indisponible : ' . $e->getMessage());
        }
    }

    protected function tearDown(): void
    {
        if (isset($this->connexion)) {
            $this->connexion->transRollback();
            $this->connexion->close();
        }
        parent::tearDown();
    }

    private function service(int $annee): NumeroService
    {
        return new NumeroService($this->connexion, static fn (): int => $annee);
    }

    public function testDeuxAppelsDonnent0001Puis0002(): void
    {
        $this->assertSame('TST-2026-0001', $this->service(2026)->suivant('TST'));
        $this->assertSame('TST-2026-0002', $this->service(2026)->suivant('TST'));
    }

    public function testLeCompteurRepartA1ChaqueAnnee(): void
    {
        $this->assertSame('TST-2026-0001', $this->service(2026)->suivant('TST'));
        $this->assertSame('TST-2027-0001', $this->service(2027)->suivant('TST'));
        $this->assertSame('TST-2026-0002', $this->service(2026)->suivant('TST'));
    }

    public function testLesTypesSontIndependants(): void
    {
        $this->assertSame('TST-2026-0001', $this->service(2026)->suivant('TST'));
        $this->assertSame('TSU-2026-0001', $this->service(2026)->suivant('TSU'));
    }

    public function testUnTypeInvalideEstRefuse(): void
    {
        foreach (['da', 'DA-1', '', 'ABCDEFGHIJK'] as $type) {
            try {
                $this->service(2026)->suivant($type);
                $this->fail("Le type « {$type} » aurait dû être refusé.");
            } catch (RegleMetierException $e) {
                $this->assertSame('TYPE_REFERENCE_INVALIDE', $e->codeErreur());
                $this->assertSame(422, $e->statutHttp());
            }
        }
    }
}