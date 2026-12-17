<?php

use App\Domain\Demande\ReglesValidation;
use App\Exceptions\NonAutoriseException;
use App\Exceptions\RegleMetierException;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class ReglesValidationTest extends CIUnitTestCase
{
    public function testLeDemandeurNePeutPasValiderSaPropreDemande(): void
    {
        $this->expectException(NonAutoriseException::class);

        try {
            ReglesValidation::verifierValidateur(
                ['id_demande_achat' => 10, 'id_demandeur' => 3],
                ['id_utilisateur' => 3]
            );
        } catch (NonAutoriseException $e) {
            $this->assertSame('AUTO_VALIDATION_INTERDITE', $e->codeErreur());

            throw $e;
        }
    }

    public function testUnAutreUtilisateurPeutValider(): void
    {
        ReglesValidation::verifierValidateur(
            ['id_demande_achat' => 10, 'id_demandeur' => 3],
            ['id_utilisateur' => 4]
        );

        $this->addToAssertionCount(1);
    }

    public function testValidateurInconnuRefuse(): void
    {
        $this->expectException(RegleMetierException::class);

        ReglesValidation::verifierValidateur(
            ['id_demande_achat' => 10, 'id_demandeur' => 3],
            ['id_utilisateur' => 0]
        );
    }

    public function testDecisionNormalisee(): void
    {
        $this->assertSame('VALIDEE', ReglesValidation::normaliserDecision(' validee '));
        $this->assertSame('REFUSEE', ReglesValidation::normaliserDecision('refusee'));
    }

    public function testDecisionInconnueRefusee(): void
    {
        $this->expectException(RegleMetierException::class);

        ReglesValidation::normaliserDecision('PEUT_ETRE');
    }

    public function testRefusSansCommentaireRefuse(): void
    {
        $this->expectException(RegleMetierException::class);
        $this->expectExceptionMessage('commentaire');

        ReglesValidation::normaliserCommentaire('REFUSEE', '   ');
    }

    public function testValidationSansCommentaireAcceptee(): void
    {
        $this->assertNull(ReglesValidation::normaliserCommentaire('VALIDEE', null));
        $this->assertSame('Budget vérifié', ReglesValidation::normaliserCommentaire('VALIDEE', '  Budget vérifié '));
    }
}
