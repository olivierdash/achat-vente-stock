<?php

declare(strict_types=1);

namespace Tests\Domain\Demande;

use App\Domain\Demande\ValidationService;
use App\Domain\Socle\AuditService;
use App\Domain\Socle\NotificationService;
use App\Exceptions\NonAutoriseException;
use App\Exceptions\RegleMetierException;
use App\Models\Demande\DemandeAchatModel;
use App\Models\Demande\EtapeValidationModel;
use App\Models\Demande\StatutDemandeAchatModel;
use App\Models\Socle\UtilisateurModel;
use CodeIgniter\Database\BaseConnection;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class ValidationServiceTest extends TestCase
{
    public function testRefusSansCommentaireEstRefuse(): void
    {
        $service = $this->serviceDeBase();

        $this->expectException(RegleMetierException::class);
        try {
            $service->deciderEtape(10, 5, 'REFUSEE', null);
        } catch (RegleMetierException $e) {
            $this->assertSame('COMMENTAIRE_REFUS_OBLIGATOIRE', $e->codeErreur());
            throw $e;
        }
    }

    public function testDemandeurNePeutPasSeValider(): void
    {
        $service = $this->serviceDeBase();

        $this->expectException(NonAutoriseException::class);
        $service->deciderEtape(10, 3, 'VALIDEE', null); // utilisateur 3 = demandeur
    }

    public function testDeuxiemeDecisionSurEtapeDonne409(): void
    {
        // L'étape est encore "EN_ATTENTE" en lecture, mais la mise à jour conditionnelle
        // n'affecte aucune ligne (quelqu'un a décidé entre-temps) => 409.
        $db = $this->createMock(BaseConnection::class);
        $db->method('transBegin');
        $db->method('transRollback');
        $db->method('transCommit');
        $db->method('affectedRows')->willReturn(0);

        $service = $this->serviceDeBase($db);

        $this->expectException(RegleMetierException::class);
        try {
            $service->deciderEtape(10, 5, 'VALIDEE', null);
        } catch (RegleMetierException $e) {
            $this->assertSame('ETAPE_DEJA_TRAITEE', $e->codeErreur());
            $this->assertSame(409, $e->statutHttp());
            throw $e;
        }
    }

    public function testEtapeDejaTraiteeDonne409(): void
    {
        $etapes = new class extends EtapeValidationModel {
            public function find($id = null): ?array
            {
                return [
                    'id_etape' => 10,
                    'id_demande_achat' => 1,
                    'ordre' => 1,
                    'id_validateur_attendu' => 5,
                    'id_role_attendu' => null,
                    'decision' => 'VALIDEE',
                ];
            }
        };

        $service = $this->serviceDeBase(null, $etapes);

        $this->expectException(RegleMetierException::class);
        try {
            $service->deciderEtape(10, 5, 'VALIDEE', null);
        } catch (RegleMetierException $e) {
            $this->assertSame('ETAPE_DEJA_TRAITEE', $e->codeErreur());
            throw $e;
        }
    }

    private function serviceDeBase(?BaseConnection $db = null, ?EtapeValidationModel $etapes = null): ValidationService
    {
        $demandes = new class extends DemandeAchatModel {
            public function find($id = null): ?array
            {
                return [
                    'id_demande_achat' => 1,
                    'reference' => 'DA-001',
                    'id_demandeur' => 3,
                    'id_statut' => 7,
                ];
            }
            public function where($field = null, $value = null): static { return $this; }
            public function set($key, $value = '', $escape = null): static { return $this; }
            public function update($id = null, $row = null): bool { return true; }
        };

        $statuts = new class extends StatutDemandeAchatModel {
            public function find($id = null): ?array
            {
                if ($id === 7) {
                    return ['id_statut' => 7, 'libelle' => 'EN_VALIDATION'];
                }
                if ($id === 8) {
                    return ['id_statut' => 8, 'libelle' => 'VALIDEE'];
                }
                if ($id === 9) {
                    return ['id_statut' => 9, 'libelle' => 'REJETEE'];
                }
                return null;
            }
            public function where($field = null, $value = null): static { return $this; }
            public function first(): ?array
            {
                return ['id_statut' => 8, 'libelle' => 'VALIDEE'];
            }
        };

        $etapes ??= new class extends EtapeValidationModel {
            public function find($id = null): ?array
            {
                return [
                    'id_etape' => 10,
                    'id_demande_achat' => 1,
                    'ordre' => 1,
                    'id_validateur_attendu' => 5,
                    'id_role_attendu' => null,
                    'decision' => 'EN_ATTENTE',
                ];
            }
            public function where($field = null, $value = null): static { return $this; }
            public function set($key, $value = '', $escape = null): static { return $this; }
            public function update($id = null, $row = null): bool { return true; }
            public function orderBy($orderBy, $direction = '', $escape = null): static { return $this; }
            public function first(): ?array { return null; }
        };

        $utilisateurs = new class extends UtilisateurModel {
            public function find($id = null): ?array
            {
                $map = [
                    3 => ['id_utilisateur' => 3, 'nom' => 'Jean', 'email' => 'jean@test.com', 'id_role' => 1, 'role' => 'EMPLOYE'],
                    5 => ['id_utilisateur' => 5, 'nom' => 'Rakoto', 'email' => 'rakoto@test.com', 'id_role' => 1, 'role' => 'EMPLOYE'],
                ];
                return $map[(int) $id] ?? null;
            }
            public function where($field = null, $value = null): static { return $this; }
            public function first(): ?array { return null; }
        };

        $audit = $this->getMockBuilder(AuditService::class)->disableOriginalConstructor()->getMock();
        $notifications = $this->getMockBuilder(NotificationService::class)->disableOriginalConstructor()->getMock();

        $db ??= $this->createMock(BaseConnection::class);
        $db->method('transBegin');
        $db->method('transRollback');
        $db->method('transCommit');

        return new ValidationService($demandes, $statuts, $utilisateurs, $etapes, $audit, $notifications, $db);
    }
}
