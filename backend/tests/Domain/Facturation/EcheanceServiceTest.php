<?php

namespace Tests\Domain\Facturation;

use App\Domain\Facturation\EcheanceService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use DateTimeImmutable;
use DateTimeZone;

final class EcheanceServiceTest extends CIUnitTestCase
{
    private BaseConnection $connection;
    private EcheanceService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->connection = \Config\Database::connect();
        $this->creerTablesUtilisees();
        $this->viderTablesUtilisees();
        $this->service = new EcheanceService();
    }

    public function testRappelAuMilieuDuDelaiNotifieLeDestinataireEtJournaliseLaudit(): void
    {
        $source = new FausseSourceSurveillable();
        $source->rappelAutorise = true;

        $this->service->traiterEcheance($this->elementAutourDeMaintenant(), $source);

        $notification = $this->connection->table('notification')->get()->getRowArray();
        $audit = $this->connection->table('audit_log')->get()->getRowArray();

        $this->assertSame(1, $this->connection->table('notification')->countAllResults());
        $this->assertSame(42, (int) $notification['id_destinataire']);
        $this->assertSame('RAPPEL', $notification['type']);
        $this->assertSame(17, (int) $notification['id_cible']);
        $this->assertSame('RAPPEL_AUTOMATIQUE', $audit['action']);
        $this->assertSame(1, $source->appelsRappel);
        $this->assertSame(0, $source->appelsEscalade);
    }

    public function testUnRappelDejaMarqueNeCreePasDeNotificationSupplementaire(): void
    {
        $source = new FausseSourceSurveillable();
        $source->rappelAutorise = true;
        $element = $this->elementAutourDeMaintenant();

        $this->service->traiterEcheance($element, $source);
        $source->rappelAutorise = false;
        $this->service->traiterEcheance($element, $source);

        $this->assertSame(1, $this->connection->table('notification')->countAllResults());
        $this->assertSame(1, $this->connection->table('audit_log')->countAllResults());
        $this->assertSame(2, $source->appelsRappel);
    }

    public function testDelaiDepasseEnvoieUneEscaladeALaCibleEtJournaliseLaudit(): void
    {
        $source = new FausseSourceSurveillable();
        $source->escaladeAutorisee = true;

        $this->service->traiterEcheance($this->elementAvecLimite(
            (new DateTimeImmutable('now', $this->fuseau()))->modify('-1 minute')->format('Y-m-d H:i:s')
        ), $source);

        $notification = $this->connection->table('notification')->get()->getRowArray();
        $audit = $this->connection->table('audit_log')->get()->getRowArray();

        $this->assertSame(1, $this->connection->table('notification')->countAllResults());
        $this->assertSame(99, (int) $notification['id_destinataire']);
        $this->assertSame('ESCALADE', $notification['type']);
        $this->assertSame('ESCALADE_AUTOMATIQUE', $audit['action']);
        $this->assertSame(1, $source->appelsEscalade);
        $this->assertSame(0, $source->appelsRappel);
    }

    public function testUneLimiteSansHeureNestPasDepasseeAvantMinuitLeLendemain(): void
    {
        $source = new FausseSourceSurveillable();
        $element = $this->elementAvecLimite(
            (new DateTimeImmutable('now', $this->fuseau()))->format('Y-m-d')
        );

        $this->service->traiterEcheance($element, $source);

        $this->assertSame(0, $source->appelsEscalade);
        $this->assertSame(0, $this->connection->table('notification')->countAllResults());
    }

    private function elementAutourDeMaintenant(): array
    {
        $maintenant = new DateTimeImmutable('now', $this->fuseau());

        return $this->elementAvecLimite(
            $maintenant->modify('+2 hours')->format('Y-m-d H:i:s'),
            $maintenant->modify('-2 hours')->format('Y-m-d H:i:s')
        );
    }

    private function elementAvecLimite(string $dateLimite, ?string $dateDebut = null): array
    {
        return [
            'id'               => 17,
            'date_debut'       => $dateDebut ?? '2026-01-01 08:00:00',
            'date_limite'      => $dateLimite,
            'id_destinataire'  => 42,
            'id_escalade'      => 99,
            'type_piece'       => 'ETAPE_VALIDATION',
        ];
    }

    private function fuseau(): DateTimeZone
    {
        return new DateTimeZone('Indian/Antananarivo');
    }

    private function creerTablesUtilisees(): void
    {
        $this->connection->query(
            'CREATE TABLE IF NOT EXISTS db_notification (
                id_notification INTEGER PRIMARY KEY AUTOINCREMENT,
                id_destinataire INTEGER NOT NULL,
                type VARCHAR(30) NOT NULL,
                message VARCHAR(255) NOT NULL,
                type_cible VARCHAR(30),
                id_cible INTEGER,
                est_lu INTEGER NOT NULL DEFAULT 0,
                date_creation DATETIME NOT NULL
            )'
        );
        $this->connection->query(
            'CREATE TABLE IF NOT EXISTS db_audit_log (
                id_audit INTEGER PRIMARY KEY AUTOINCREMENT,
                id_utilisateur INTEGER,
                action VARCHAR(50) NOT NULL,
                type_cible VARCHAR(30) NOT NULL,
                id_cible INTEGER NOT NULL,
                details TEXT,
                date_action DATETIME NOT NULL
            )'
        );
    }

    private function viderTablesUtilisees(): void
    {
        $this->connection->table('notification')->emptyTable();
        $this->connection->table('audit_log')->emptyTable();
    }
}

final class FausseSourceSurveillable
{
    public bool $rappelAutorise = false;
    public bool $escaladeAutorisee = false;
    public int $appelsRappel = 0;
    public int $appelsEscalade = 0;

    public function marquerRappel(int $id): bool
    {
        $this->appelsRappel++;

        return $this->rappelAutorise;
    }

    public function marquerEscalade(int $id): bool
    {
        $this->appelsEscalade++;

        return $this->escaladeAutorisee;
    }
}
