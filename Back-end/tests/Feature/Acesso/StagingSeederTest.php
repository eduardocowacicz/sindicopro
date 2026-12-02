<?php

namespace Tests\Feature\Acesso;

use App\Models\Usuario;
use Database\Seeders\StagingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class StagingSeederTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_staging_seeder_cria_usuario_sindico_com_acesso_integral(): void
    {
        putenv('STAGING_ADMIN_EMAIL=sindico.staging@pro.com');
        putenv('STAGING_ADMIN_PASSWORD=123');

        try {
            $this->seed(StagingSeeder::class);

            $this->assertSame(1, Usuario::query()->where('email', 'sindico.staging@pro.com')->count());
            $this->assertDatabaseHas('usuarios', [
                'email' => 'sindico.staging@pro.com',
                'ativo' => true,
            ]);

            $this->postJson('/login', [
                'email' => 'sindico.staging@pro.com',
                'senha' => '123',
            ])->assertOk()->assertJsonPath('dados.autenticado', true);

            $this->getJson('/api/sessao')
                ->assertOk()
                ->assertJsonPath('dados.acesso_integral', true);
        } finally {
            putenv('STAGING_ADMIN_EMAIL');
            putenv('STAGING_ADMIN_PASSWORD');
        }
    }
}
