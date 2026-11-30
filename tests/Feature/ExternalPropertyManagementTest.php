<?php

namespace Tests\Feature;

use App\Models\ExternalProperty;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Sites;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExternalPropertyManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_external_property_pages_and_crud_use_the_configured_fields(): void
    {
        Storage::fake('public');
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Super Admin');
        $site = Sites::create([
            'project_code' => 'SITE-EXT-01',
            'project_name' => 'External Property Test Site',
            'project_status' => 1,
            'address' => 'Test Road',
            'city' => 'Dhaka',
            'district' => 'Dhaka',
            'country' => 'Bangladesh',
            'land_area' => 10,
            'land_area_unit' => 1,
        ]);
        $attributes = [
            'site_id' => $site->id,
            'properties' => [
                [
                    'property_code' => 'EXT-001',
                    'property_name' => 'Riverside Plot',
                    'category' => 'Garden',
                    'area' => 125.5,
                    'area_unit' => 'katha',
                    'length' => 25,
                    'width' => 50,
                    'dimension_unit' => 'ft',
                    'location' => 'North side',
                    'status' => 1,
                    'description' => 'Property description.',
                    'document_title' => 'Ownership Paper',
                    'document_type' => 'Ownership',
                    'document' => UploadedFile::fake()->createWithContent('ownership.pdf', "%PDF-1.4\nOwnership"),
                    'details' => [
                        ['field_name' => 'Boundary', 'field_value' => 'River'],
                    ],
                ],
                [
                    'property_code' => 'EXT-002',
                    'property_name' => 'Parking Lot',
                    'category' => 'Parking Area',
                    'area' => 80,
                    'area_unit' => 'katha',
                    'dimension_unit' => 'm',
                    'status' => 1,
                ],
            ],
        ];

        $this->actingAs($user)
            ->get(route('external-properties.create'))
            ->assertOk()
            ->assertSee('Add External Properties')
            ->assertSee('Add Another Property')
            ->assertSee('Garden')
            ->assertSee('Parking Area')
            ->assertSee('Feet (ft)')
            ->assertSee('Meters (m)');

        $tooManyProperties = [
            'site_id' => $site->id,
            'properties' => array_fill(0, 21, []),
        ];
        $this->actingAs($user)
            ->from(route('external-properties.create'))
            ->post(route('external-properties.store'), $tooManyProperties)
            ->assertRedirect(route('external-properties.create'))
            ->assertSessionHasErrors('properties');

        $this->actingAs($user)
            ->post(route('external-properties.store'), $attributes)
            ->assertRedirect(route('external-properties.index'));

        $property = ExternalProperty::query()->where('property_code', 'EXT-001')->firstOrFail();
        $secondProperty = ExternalProperty::query()->where('property_code', 'EXT-002')->firstOrFail();
        $this->assertDatabaseCount('external_properties', 2);
        $this->assertDatabaseHas('external_property_details', [
            'external_property_id' => $property->id,
            'field_name' => 'Boundary',
            'field_value' => 'River',
        ]);
        $this->assertDatabaseHas('external_properties', [
            'id' => $secondProperty->id,
            'document_title' => null,
            'document_type' => null,
            'file_path' => null,
            'dimension_unit' => 'm',
        ]);
        $this->assertDatabaseHas('external_properties', [
            'id' => $property->id,
            'dimension_unit' => 'ft',
        ]);
        Storage::disk('public')->assertExists($property->file_path);

        $building = Building::create([
            'site_id' => $site->id,
            'name' => 'Main Tower',
            'code' => 'BLD-MAIN-TOWER',
            'building_type' => 'Residential',
            'structure_type' => 'RCC Frame',
            'total_floors' => 6,
            'total_flats' => 24,
            'status' => 'active',
        ]);
        $floor = new Floor();
        $floor->building_id = $building->id;
        $floor->name = 'Ground Floor';
        $floor->floor_number = 0;
        $floor->floor_type = 'ground';
        $floor->floor_area = 1200;
        $floor->floor_area_unit = 'sqft';
        $floor->common_area = 120;
        $floor->status = 'completed';
        $floor->save();

        $this->actingAs($user)
            ->get(route('sites.show', $site))
            ->assertOk()
            ->assertSee('Buildings &amp; External Properties', false)
            ->assertSee('Main Tower')
            ->assertSee('Floor Measurements')
            ->assertSee('1,200.00')
            ->assertSee('Riverside Plot')
            ->assertSee('125.50');

        $this->actingAs($user)
            ->get(route('external-properties.index'))
            ->assertOk()
            ->assertSee('Riverside Plot')
            ->assertSee('External Property Test Site')
            ->assertSee('Ownership Paper');

        $this->actingAs($user)
            ->get(route('external-properties.edit', $property))
            ->assertOk()
            ->assertSee('Edit External Property')
            ->assertSee('Riverside Plot')
            ->assertSee('<select id="category"', false)
            ->assertSee('Boundary');

        $this->actingAs($user)
            ->get(route('external-properties.show', $property))
            ->assertOk()
            ->assertSee('Property Information')
            ->assertSee('Riverside Plot')
            ->assertSee('Boundary')
            ->assertSee('Ownership Paper');

        $updatedAttributes = [
            'site_id' => $site->id,
            'property_code' => 'EXT-001',
            'property_name' => 'Updated Riverside Plot',
            'category' => 'Garden',
            'area' => 130,
            'area_unit' => 'katha',
            'dimension_unit' => 'ft',
            'length' => 25,
            'width' => 50,
            'location' => 'North side',
            'status' => 1,
            'description' => 'Updated property description.',
            'document_title' => 'Ownership Paper',
            'document_type' => 'Ownership',
            'details_submitted' => '1',
        ];

        $this->actingAs($user)
            ->put(route('external-properties.update', $property), $updatedAttributes)
            ->assertRedirect(route('external-properties.index'));

        $this->assertDatabaseHas('external_properties', [
            'id' => $property->id,
            'property_name' => 'Updated Riverside Plot',
            'area' => 130,
        ]);
        $this->assertDatabaseMissing('external_property_details', [
            'external_property_id' => $property->id,
            'field_name' => 'Boundary',
        ]);
        Storage::disk('public')->assertExists($property->file_path);
        $this->assertSame('Parking Lot', $secondProperty->fresh()->property_name);
    }
}
