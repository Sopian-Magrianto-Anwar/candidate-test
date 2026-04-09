<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Supplier;
use App\Models\CltLayup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class SupplierIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    #[Test]
    public function a_user_can_create_a_supplier()
    {
        $response = $this->actingAs($this->user)
            ->post(route('suppliers.store'), [
                'name' => 'Test Supplier'
            ]);

        $response->assertRedirect(route('suppliers.index'));
        $this->assertDatabaseHas('suppliers', ['name' => 'Test Supplier']);
    }

    #[Test]
    public function it_can_export_supplier_data_to_json()
    {
        $supplier = Supplier::create(['name' => 'Export Supplier']);
        $layup = $supplier->layups()->create(['name' => 'Test Layup']);
        $layup->layers()->create([
            'layer_order' => 1,
            'thickness' => 20.5,
            'width' => 100,
            'angle' => 0
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('suppliers.export', $supplier));

        $response->assertStatus(200);
        $response->assertJsonPath('name', 'Export Supplier');
        $response->assertJsonCount(1, 'layups');
    }

    #[Test]
    public function it_can_import_json_and_resolve_conflicts_by_overwriting()
    {
        $supplier = Supplier::create(['name' => 'Import Supplier']);
        $layup = $supplier->layups()->create(['name' => 'Existing Layup']);
        
        $layup->layers()->create([
            'layer_order' => 1,
            'thickness' => 10,
            'width' => 100,
            'angle' => 0
        ]);

        $data = [
            'layups' => [
                [
                    'name' => 'Existing Layup',
                    'layers' => [
                        [
                            'layer_order' => 1,
                            'thickness' => 99,
                            'width' => 200,
                            'angle' => 45
                        ]
                    ]
                ]
            ]
        ];

        $file = UploadedFile::fake()->createWithContent('import.json', json_encode($data));

        $response = $this->actingAs($this->user)
            ->post(route('suppliers.import', $supplier), [
                'file' => $file
            ]);

        $response->assertSessionHas('success');
        
        $this->assertDatabaseHas('clt_layers', [
            'layup_id' => $layup->id,
            'thickness' => 99,
            'width' => 200
        ]);

        $this->assertEquals(1, $layup->layers()->count());
    }
}
