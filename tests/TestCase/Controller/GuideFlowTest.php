<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Application;
use App\Test\Support\TestDatabase;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class GuideFlowTest extends TestCase
{
    use IntegrationTestTrait;

    protected function setUp(): void
    {
        parent::setUp();
        TestDatabase::reset();
        $this->configApplication(Application::class, [CONFIG]);
    }

    public static function workspaces(): array
    {
        return [
            'admin' => [
                1,
                '/',
                ['Resumen', 'Seguimiento', 'Rutinas', 'Ejercicios', 'Usuarios', 'Arquetipos', 'Objetivos', 'Mi cuenta'],
                '/training-audit/athletes/4',
                'Seguimiento del atleta',
            ],
            'trainer' => [
                2,
                '/trainer',
                ['Bandeja', 'Rutinas', 'Ejercicios', 'Evaluaciones', 'Correcciones', 'Demostración', 'Mi cuenta'],
                '/trainer/athletes/4/routines/add',
                'Nueva rutina',
            ],
            'athlete' => [
                4,
                '/athlete',
                ['Entrenar', 'Rutinas', 'Ejercicios', 'Historial', 'Mi cuenta'],
                '/athlete/routines/1',
                'Detalle de rutina',
            ],
        ];
    }

    #[DataProvider('workspaces')]
    public function testGuideMatchesTheAuthenticatedWorkspaceAndCurrentPage(
        int $id,
        string $home,
        array $navigation,
        string $detail,
        string $detailTitle,
    ): void {
        $this->session(['Auth' => ['id' => $id]]);
        $this->get($home);
        $homeGuide = $this->readGuide();
        $this->assertTrue($homeGuide['startWelcome']);
        $this->assertSame($navigation, array_column($homeGuide['tour'], 'title'));
        $this->assertNotEmpty($homeGuide['welcome']);

        $this->get($detail);
        $detailGuide = $this->readGuide();
        $this->assertFalse($detailGuide['startWelcome']);
        $this->assertSame($homeGuide['key'], $detailGuide['key']);
        $this->assertSame($detailTitle, $detailGuide['walkthrough']['title']);
        $this->assertGreaterThan(1, count($detailGuide['walkthrough']['steps']));

        $this->get('/mi-cuenta');
        $accountGuide = $this->readGuide();
        $this->assertSame('Mi cuenta', $accountGuide['walkthrough']['title']);
        $this->assertSame($homeGuide['key'], $accountGuide['key']);
    }

    public function testPublicAccessDoesNotOfferAnAuthenticatedGuide(): void
    {
        $this->get('/users/login');
        $this->assertResponseOk();
        $this->assertResponseNotContains('data-guide-config');
        $this->assertResponseNotContains('style="display:none;"');
    }

    private function readGuide(): array
    {
        $this->assertResponseOk();
        $this->assertResponseContains('data-guide-open');
        preg_match('/data-guide-config="([^"]+)"/', (string)$this->_response->getBody(), $matches);
        $this->assertArrayHasKey(1, $matches);
        $decoded = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return json_decode($decoded, true, flags: JSON_THROW_ON_ERROR);
    }
}
