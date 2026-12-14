<?php

namespace Tests\Domain\Socle;

use App\Domain\Socle\NotificationService;
use App\Exceptions\RegleMetierException;
use App\Models\Socle\NotificationModel;
use App\Models\Socle\UtilisateurModel;
use CodeIgniter\Test\CIUnitTestCase;

class FakeNotificationModel extends NotificationModel
{
    public array $rows = [];
    private int $nextId = 1;
    private array $whereCond = [];

    public function __construct() {}
    public function find($id = null) { return $this->rows[(int) $id] ?? null; }
    public function findAll(?int $limit = null, int $offset = 0) { return array_values($this->rows); }
    public function insert($data = null, bool $returnID = true) { $id = $this->nextId++; $data['id_notification'] = $id; $this->rows[$id] = $data; return $id; }
    public function update($id = null, $row = null): bool { if (isset($this->rows[(int) $id])) $this->rows[(int) $id] = array_merge($this->rows[(int) $id], (array) $row); return true; }
    
    public function where($key, $value = null, ?bool $escape = null) { $this->whereCond[] = [$key, $value]; return $this; }
    public function orderBy(string $orderBy, string $direction = '', ?bool $escape = null) { return $this; }
    public function countAllResults(bool $reset = true, bool $test = false) { return count($this->rows); }
    public function set($key, $value = '', ?bool $escape = null) { return $this; }
}

class FakeUtilisateurModelNotif extends UtilisateurModel
{
    private array $users = [];
    public function __construct() {}
    public function tousActifsDeRole(string $role, int $sauf = 0): array { return $this->users; }
    public function seedRole(array $users) { $this->users = $users; }
}

/**
 * @internal
 */
final class NotificationServiceTest extends CIUnitTestCase
{
    private FakeNotificationModel $notifModel;
    private FakeUtilisateurModelNotif $userModel;
    private NotificationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->notifModel = new FakeNotificationModel();
        $this->userModel  = new FakeUtilisateurModelNotif();
        $this->service    = new NotificationService($this->notifModel, $this->userModel);
    }

    public function testNotifierCreeUneNotification(): void
    {
        $this->service->notifier(1, 'INFO', 'Test');
        $this->assertCount(1, $this->notifModel->rows);
        $this->assertSame('Test', $this->notifModel->rows[1]['message']);
    }

    public function testNotifierRoleCreeUneNotificationParUtilisateur(): void
    {
        $this->userModel->seedRole([
            ['id_utilisateur' => 10],
            ['id_utilisateur' => 20],
        ]);

        $this->service->notifierRole('FINANCE', 'INFO', 'Alerte');

        $this->assertCount(2, $this->notifModel->rows);
    }

    public function testMarquerLueRefuseLaNotificationDunAutre(): void
    {
        $this->service->notifier(1, 'INFO', 'Pour User 1');
        
        $this->expectException(RegleMetierException::class);
        $this->service->marquerLue(1, 2); // User 2 essaie de lire la notif de User 1
    }

    public function testMarquerLueAccepteSaPropreNotification(): void
    {
        $this->service->notifier(1, 'INFO', 'Pour User 1');
        $this->service->marquerLue(1, 1);
        
        $this->assertTrue($this->notifModel->rows[1]['est_lu']);
    }
}