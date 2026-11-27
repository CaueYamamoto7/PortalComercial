<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\Core\Configure;
use Cake\Database\Connection;
use Cake\Datasource\ConnectionManager;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

class LeadExportTest extends TestCase
{
    use IntegrationTestTrait;

    private Connection $connection;

    protected function setUp(): void
    {
        parent::setUp();
        Configure::write('App.fullBaseUrl', 'http://localhost');
        $this->connection = ConnectionManager::get('default');
        $this->connection->begin();
        $this->connection->insert('users', [
            'id' => 'us_export_test', 'nome' => 'Exportador Teste', 'email' => 'export.test@example.com',
            'senha_hash' => password_hash('teste-export', PASSWORD_DEFAULT),
            'role' => 'consultor', 'status' => 'ativo', 'auth_version' => 1,
        ]);
        $this->session(['Auth' => [
            'id' => 'us_export_test', 'nome' => 'Exportador Teste', 'email' => 'export.test@example.com',
            'role' => 'consultor', 'status' => 'ativo', 'authVersion' => 1,
        ]]);
        $this->connection->insert('stages', ['id' => 'et_export_test', 'nome' => 'Novo', 'tipo' => 'aberto']);
        $this->connection->insert('leads', [
            'id' => 'ld_export_test', 'nome' => 'Export Teste',
            'telefone' => '5511999998888', 'email' => 'export.teste@example.com',
            'empresa' => 'Empresa Export', 'responsavel' => 'Exportador Teste',
            'etapa_id' => 'et_export_test',
        ]);
    }

    protected function tearDown(): void
    {
        $this->connection->rollback();
        parent::tearDown();
    }

    public function testExportacaoRespeitaColunasSelecionadas(): void
    {
        $this->get('/api/leads/exportar?campos=email,nome,telefone');

        $this->assertResponseOk();
        $this->assertHeaderContains('Content-Type', 'text/csv');
        $linhas = preg_split('/\r?\n/', trim((string)$this->_response->getBody()));
        $this->assertSame("\xEF\xBB\xBFNome;WhatsApp;E-mail", $linhas[0]);
        $this->assertSame('"Export Teste";5511999998888;export.teste@example.com', $linhas[1]);
    }

    public function testExportacaoSemCamposMantemTodasAsColunas(): void
    {
        $this->get('/api/leads/exportar');

        $this->assertResponseOk();
        $linhas = preg_split('/\r?\n/', trim((string)$this->_response->getBody()));
        $this->assertStringContainsString('Nome;Empresa;Cargo;WhatsApp;E-mail', $linhas[0]);
        $this->assertStringContainsString('Observações;"Não contatar"', $linhas[0]);
    }

    public function testExportacaoIgnoraColunasInvalidas(): void
    {
        $this->get('/api/leads/exportar?campos=inexistente');

        $this->assertResponseOk();
        $linhas = preg_split('/\r?\n/', trim((string)$this->_response->getBody()));
        $this->assertStringContainsString('Nome;Empresa;Cargo;WhatsApp;E-mail', $linhas[0]);
    }
}
