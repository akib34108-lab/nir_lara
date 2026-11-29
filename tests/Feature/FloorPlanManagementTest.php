<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Floor;
use App\Models\FloorCommonArea;
use App\Models\FloorFlat;
use App\Models\FloorFlatRoom;
use App\Models\FloorPlan;
use App\Models\Sites;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FloorPlanManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/test-dashboard', fn () => response()->noContent())->name('dashboard');
    }

    public function test_upload_uses_private_randomized_storage_and_protected_preview_download(): void
    {
        Storage::fake('local');
        $user = $this->createUserWithRole('Super Admin');
        $building = $this->createBuilding();
        $floor = $this->createFloor($building);

        $this->actingAs($user)
            ->get(route('floor-plans.create', ['building_id' => $building->id, 'floor_id' => $floor->id]))
            ->assertOk()
            ->assertSee('Upload Floor Plan');

        $response = $this->actingAs($user)->post(route('floor-plans.store'), [
            'title' => 'Ground Floor Layout',
            'description' => 'Architectural drawing.',
            'building_id' => $building->id,
            'floor_id' => $floor->id,
            'file' => UploadedFile::fake()->createWithContent('Ground Floor.pdf', "%PDF-1.4\nFloor plan"),
        ]);

        $response->assertRedirect(route('floors.show', $floor));
        $plan = FloorPlan::query()->where('title', 'Ground Floor Layout')->firstOrFail();

        $this->assertStringStartsWith('property/floor-plans/'.$building->id.'/', $plan->file_path);
        $this->assertNotSame('Ground Floor.pdf', basename($plan->file_path));
        $this->assertSame('Ground Floor.pdf', $plan->original_name);
        Storage::disk('local')->assertExists($plan->file_path);

        $this->actingAs($user)
            ->get(route('floor-plans.preview', $plan))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline');

        $this->actingAs($user)
            ->get(route('floor-plans.show', $plan))
            ->assertOk()
            ->assertSee('Floor Plan Information')
            ->assertSee('Site &amp; Building')
            ->assertSee('Floor Details')
            ->assertSee('Architectural drawing.')
            ->assertSee(route('floor-plans.preview', $plan), false);

        $download = $this->actingAs($user)->get(route('floor-plans.download', $plan));
        $download->assertOk()->assertHeader('Content-Disposition');
        $this->assertStringContainsString('Ground Floor.pdf', $download->headers->get('Content-Disposition'));

        $this->actingAs($user)
            ->get(route('floor-plans.index', [
                'search' => 'Ground Floor',
                'site_id' => $building->site_id,
                'building_id' => $building->id,
                'floor_id' => $floor->id,
            ]))
            ->assertOk()
            ->assertSee('Ground Floor Layout');

        $this->actingAs($user)
            ->get(route('buildings.show', $building))
            ->assertOk()
            ->assertSee('Ground Floor Layout');

        $this->actingAs($user)
            ->get(route('floors.show', $floor))
            ->assertOk()
            ->assertSee('Ground Floor Layout');
    }

    public function test_floor_plan_can_be_created_and_managed_without_a_file(): void
    {
        Storage::fake('local');
        $user = $this->createUserWithRole('Super Admin');
        $building = $this->createBuilding('BLD-FP-NO-FILE');
        $floor = (new Floor)->forceFill([
            'building_id' => $building->id,
            'name' => 'Ground Floor',
            'floor_number' => 0,
            'floor_type' => 'ground',
            'floor_area_unit' => 'sqft',
            'status' => 'active',
            'floor_area' => 150,
        ]);
        $floor->save();

        $this->actingAs($user)
            ->get(route('floor-plans.create', ['building_id' => $building->id, 'floor_id' => $floor->id]))
            ->assertOk()
            ->assertSee('Floor Plan File (optional)')
            ->assertDontSee('name="title"', false)
            ->assertDontSee('name="file" type="file" class="form-control-file" accept=".pdf,.jpg,.jpeg,.png" required', false);

        $this->actingAs($user)->post(route('floor-plans.store'), [
            'building_id' => $building->id,
            'floor_id' => $floor->id,
        ])->assertRedirect(route('floors.show', $floor));

        $plan = FloorPlan::query()->where('floor_id', $floor->id)->firstOrFail();
        $this->assertSame($floor->name, $plan->title);
        $this->assertNull($plan->file_path);
        $this->assertNull($plan->original_name);
        $this->assertNull($plan->mime_type);
        $this->assertNull($plan->file_size);
        $this->assertSame([], Storage::disk('local')->allFiles());

        FloorFlat::create(['floor_id' => $floor->id, 'flat_number' => 'A-1']);
        FloorFlat::create(['floor_id' => $floor->id, 'flat_number' => 'A-2']);

        $this->actingAs($user)
            ->get(route('floor-plans.index'))
            ->assertOk()
            ->assertSee('Ground')
            ->assertSee('Active')
            ->assertSee('Total Flat')
            ->assertSee('>2</td>', false);

        $this->actingAs($user)
            ->get(route('floors.show', $floor))
            ->assertOk()
            ->assertSee('>2</td>', false);

        $this->actingAs($user)
            ->get(route('buildings.show', $building))
            ->assertOk()
            ->assertSee('>2</td>', false);

        $this->actingAs($user)
            ->get(route('floor-plans.show', $plan))
            ->assertOk()
            ->assertSee('Ground Floor')
            ->assertSee('150.00 sqft')
            ->assertSee('No File Uploaded');

        $this->actingAs($user)->get(route('floor-plans.preview', $plan))->assertNotFound();
        $this->actingAs($user)->get(route('floor-plans.download', $plan))->assertNotFound();

        $this->actingAs($user)->put(route('floor-plans.update', $plan), [
            'title' => 'Updated Plan Without File',
            'building_id' => $building->id,
            'floor_id' => $floor->id,
        ])->assertRedirect(route('floors.show', $floor));

        $this->actingAs($user)->delete(route('floor-plans.destroy', $plan))
            ->assertRedirect(route('floor-plans.index'));
        $this->assertSoftDeleted('floor_plans', ['id' => $plan->id]);
    }

    public function test_floor_plan_show_displays_uploaded_file_and_full_floor_details(): void
    {
        Storage::fake('local');
        $user = $this->createUserWithRole('Super Admin');
        $building = $this->createBuilding('BLD-FP-SHOW');
        $floor = (new Floor)->forceFill([
            'building_id' => $building->id,
            'name' => 'Show Test Floor',
            'floor_number' => 2,
            'floor_type' => 'residential',
            'floor_area' => 150,
            'floor_area_unit' => 'sqft',
            'common_area' => 20,
            'status' => 'active',
            'description' => 'Floor details for the show page.',
            'notes' => 'Keep these floor notes.',
        ]);
        $floor->save();
        $filePath = 'property/floor-plans/'.$building->id.'/show-test.pdf';
        Storage::disk('local')->put($filePath, "%PDF-1.4\nFloor plan");
        $plan = FloorPlan::create([
            'building_id' => $building->id,
            'floor_id' => $floor->id,
            'title' => 'Show Page Plan',
            'description' => 'Show page plan description.',
            'file_path' => $filePath,
            'original_name' => 'show-test.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
        ]);

        $this->actingAs($user)
            ->get(route('floor-plans.show', $plan))
            ->assertOk()
            ->assertSee('Show Page Plan')
            ->assertSee('Show page plan description.')
            ->assertSee('Floor Plan Preview')
            ->assertSee('Show Test Floor')
            ->assertSee('Floor details for the show page.')
            ->assertSee('Keep these floor notes.')
            ->assertSee('150.00 sqft')
            ->assertSee(route('floor-plans.preview', $plan), false);

        $this->actingAs($user)
            ->get(route('floor-plans.index'))
            ->assertOk()
            ->assertSee(route('floor-plans.show', $plan), false);
    }

    public function test_floor_plan_with_room_details_can_be_saved_without_a_file(): void
    {
        Storage::fake('local');
        $user = $this->createUserWithRole('Super Admin');
        $building = $this->createBuilding('BLD-FP-NO-FILE-ROOM');
        $floor = (new Floor)->forceFill([
            'building_id' => $building->id,
            'name' => 'Ground Floor',
            'floor_number' => 0,
            'floor_type' => 'ground',
            'floor_area_unit' => 'sqft',
            'status' => 'active',
        ]);
        $floor->save();

        $this->actingAs($user)->post(route('floor-plans.store'), [
            'building_id' => $building->id,
            'floor_id' => $floor->id,
            'flats' => [
                [
                    'flat_number' => 'A-101',
                    'area' => 100,
                    'area_unit' => 'sqft',
                    'rooms' => [
                        [
                            'name' => 'Bedroom',
                            'length' => 10,
                            'width' => 10,
                            'area_unit' => 'sqft',
                            'door_count' => 1,
                            'window_count' => 1,
                        ],
                    ],
                ],
            ],
        ])->assertRedirect(route('floors.show', $floor));

        $flat = FloorFlat::query()->where('floor_id', $floor->id)->firstOrFail();
        $this->assertDatabaseHas('floor_flat_rooms', [
            'flat_id' => $flat->id,
            'name' => 'Bedroom',
            'area' => 100,
        ]);
        $this->assertNull(FloorPlan::query()->where('floor_id', $floor->id)->firstOrFail()->file_path);
    }

    public function test_upload_rejects_mismatched_floors_disallowed_mime_types_and_files_over_ten_mb(): void
    {
        Storage::fake('local');
        $user = $this->createUserWithRole('Super Admin');
        $building = $this->createBuilding('BLD-FP-01');
        $otherBuilding = $this->createBuilding('BLD-FP-02');
        $floor = $this->createFloor($building);
        $otherFloor = $this->createFloor($otherBuilding);

        $this->actingAs($user)
            ->post(route('floor-plans.store'), [
                'title' => 'Wrong Building Floor',
                'building_id' => $building->id,
                'floor_id' => $otherFloor->id,
                'file' => UploadedFile::fake()->createWithContent('plan.pdf', "%PDF-1.4\nDrawing"),
            ])
            ->assertSessionHasErrors('floor_id');

        $this->actingAs($user)
            ->post(route('floor-plans.store'), [
                'title' => 'Text File',
                'building_id' => $building->id,
                'floor_id' => $floor->id,
                'file' => UploadedFile::fake()->create('readme.txt', 10, 'text/plain'),
            ])
            ->assertSessionHasErrors('file');

        $this->actingAs($user)
            ->post(route('floor-plans.store'), [
                'title' => 'Oversized File',
                'building_id' => $building->id,
                'floor_id' => $floor->id,
                'file' => UploadedFile::fake()->create('large.pdf', 10241, 'application/pdf'),
            ])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('floor_plans', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());

        $existingPlan = $this->createPlan($building, $floor, 'Existing Plan');
        $this->actingAs($user)
            ->put(route('floor-plans.update', $existingPlan), [
                'title' => 'Attempted Reassignment',
                'building_id' => $building->id,
                'floor_id' => $otherFloor->id,
            ])
            ->assertSessionHasErrors('floor_id');

        $this->assertDatabaseHas('floor_plans', [
            'id' => $existingPlan->id,
            'floor_id' => $floor->id,
        ]);
    }

    public function test_replacing_file_updates_metadata_and_removes_the_previous_file(): void
    {
        Storage::fake('local');
        $user = $this->createUserWithRole('Super Admin');
        $building = $this->createBuilding();
        $floor = $this->createFloor($building);

        $this->actingAs($user)->post(route('floor-plans.store'), [
            'title' => 'Original Drawing',
            'building_id' => $building->id,
            'floor_id' => $floor->id,
            'file' => UploadedFile::fake()->createWithContent('original.pdf', "%PDF-1.4\nOriginal"),
        ])->assertRedirect(route('floors.show', $floor));

        $plan = FloorPlan::query()->firstOrFail();
        $oldPath = $plan->file_path;

        $this->actingAs($user)
            ->get(route('floor-plans.edit', $plan))
            ->assertOk()
            ->assertSee('Edit Floor Plan')
            ->assertSee('Replace File (optional)');

        $this->actingAs($user)
            ->put(route('floor-plans.update', $plan), [
                'title' => 'Revised Drawing',
                'description' => 'Updated plan.',
                'building_id' => $building->id,
                'floor_id' => $floor->id,
                'file' => UploadedFile::fake()->create('revised.png', 10, 'image/png'),
            ])
            ->assertRedirect(route('floors.show', $floor));

        $plan->refresh();
        $this->assertSame('Revised Drawing', $plan->title);
        $this->assertSame('revised.png', $plan->original_name);
        $this->assertSame('image/png', $plan->mime_type);
        $this->assertNotSame($oldPath, $plan->file_path);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($plan->file_path);

        $this->actingAs($user)
            ->get(route('floor-plans.preview', $plan))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_changing_building_moves_the_file_to_its_new_private_folder(): void
    {
        Storage::fake('local');
        $user = $this->createUserWithRole('Super Admin');
        $building = $this->createBuilding('BLD-FP-01');
        $newBuilding = $this->createBuilding('BLD-FP-02');
        $floor = $this->createFloor($building);
        $newFloor = $this->createFloor($newBuilding);
        $plan = $this->createPlan($building, $floor, 'Moved Plan');
        $oldPath = $plan->file_path;
        Storage::disk('local')->put($oldPath, "%PDF-1.4\nMoved");

        $this->actingAs($user)
            ->put(route('floor-plans.update', $plan), [
                'title' => 'Moved Plan',
                'building_id' => $newBuilding->id,
                'floor_id' => $newFloor->id,
            ])
            ->assertRedirect(route('floors.show', $newFloor));

        $plan->refresh();
        $this->assertSame($newBuilding->id, $plan->building_id);
        $this->assertSame($newFloor->id, $plan->floor_id);
        $this->assertStringStartsWith('property/floor-plans/'.$newBuilding->id.'/', $plan->file_path);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($plan->file_path);
    }

    public function test_delete_removes_existing_file_and_handles_already_missing_file(): void
    {
        Storage::fake('local');
        $user = $this->createUserWithRole('Super Admin');
        $building = $this->createBuilding();
        $floor = $this->createFloor($building);

        $this->actingAs($user)->post(route('floor-plans.store'), [
            'title' => 'Delete This Plan',
            'building_id' => $building->id,
            'floor_id' => $floor->id,
            'file' => UploadedFile::fake()->createWithContent('delete.pdf', "%PDF-1.4\nDelete"),
        ])->assertRedirect(route('floors.show', $floor));

        $plan = FloorPlan::query()->firstOrFail();
        $path = $plan->file_path;
        $this->actingAs($user)
            ->delete(route('floor-plans.destroy', $plan))
            ->assertRedirect(route('floor-plans.index'));

        $this->assertSoftDeleted('floor_plans', ['id' => $plan->id]);
        Storage::disk('local')->assertMissing($path);

        $missingFilePlan = $this->createPlan($building, $floor, 'Missing File Plan');
        $this->actingAs($user)
            ->delete(route('floor-plans.destroy', $missingFilePlan))
            ->assertRedirect(route('floor-plans.index'))
            ->assertSessionHas('success', 'Floor plan deleted successfully.');

        $this->assertSoftDeleted('floor_plans', ['id' => $missingFilePlan->id]);
    }

    public function test_floor_plan_upload_saves_floor_wise_flats_rooms_and_common_areas(): void
    {
        Storage::fake('local');
        $user = $this->createUserWithRole('Super Admin');
        $building = $this->createBuilding('BLD-FP-CONFIG');
        $floor = (new Floor)->forceFill([
            'building_id' => $building->id,
            'name' => 'Ground Floor',
            'floor_number' => 0,
            'floor_type' => 'ground',
            'floor_area_unit' => 'sqft',
            'status' => 'active',
        ]);
        $floor->save();

        $this->actingAs($user)->post(route('floor-plans.store'), [
            'title' => 'Configured Ground Floor',
            'building_id' => $building->id,
            'floor_id' => $floor->id,
            'floor_area_summary' => 150,
            'file' => UploadedFile::fake()->createWithContent('configured.pdf', "%PDF-1.4\nConfigured"),
            'flats' => [
                [
                    'flat_number' => 'A-101',
                    'name' => 'Corner Flat',
                    'area' => 100,
                    'area_unit' => 'sqft',
                    'bedroom_count' => 2,
                    'master_bedroom_count' => 1,
                    'bathroom_count' => 2,
                    'balcony_count' => 1,
                    'kitchen_count' => 1,
                    'living_room_count' => 1,
                    'dining_room_count' => 1,
                    'status' => 'planned',
                    'rooms' => [
                        [
                            'name' => 'Master Bedroom',
                            'length' => 12,
                            'width' => 10,
                            'area_unit' => 'sqft',
                            'attached_bathroom' => true,
                            'door_count' => 1,
                            'window_count' => 2,
                        ],
                    ],
                ],
            ],
            'common_areas' => [
                [
                    'name' => 'Main Corridor',
                    'area_type' => 'corridor',
                    'length' => 10,
                    'width' => 5,
                    'area' => 50,
                    'area_unit' => 'sqft',
                ],
            ],
        ])->assertRedirect(route('floors.show', $floor));

        $flat = FloorFlat::query()->where('floor_id', $floor->id)->where('flat_number', 'A-101')->firstOrFail();
        $this->assertDatabaseHas('floor_flat_rooms', [
            'flat_id' => $flat->id,
            'name' => 'Master Bedroom',
            'area' => 120,
        ]);
        $this->assertDatabaseHas('floor_common_areas', [
            'floor_id' => $floor->id,
            'name' => 'Main Corridor',
            'area' => 50,
        ]);
        $commonArea = FloorCommonArea::query()->where('floor_id', $floor->id)->firstOrFail();

        $plan = FloorPlan::query()->firstOrFail();
        $this->actingAs($user)->put(route('floor-plans.update', $plan), [
            'title' => 'Configured Ground Floor Updated',
            'building_id' => $building->id,
            'floor_id' => $floor->id,
            'floor_area_summary' => 150,
            'flats' => [
                [
                    'id' => $flat->id,
                    '_delete' => false,
                    'flat_number' => 'A-101',
                    'name' => 'Updated Flat',
                    'area' => 100,
                    'area_unit' => 'sqft',
                    'status' => 'active',
                    'rooms' => [
                        [
                            'name' => 'Living Room',
                            'length' => 15,
                            'width' => 10,
                            'area_unit' => 'sqft',
                            'door_count' => 1,
                            'window_count' => 2,
                        ],
                    ],
                ],
            ],
            'common_areas' => [
                [
                    'id' => $commonArea->id,
                    '_delete' => false,
                    'name' => 'Main Corridor',
                    'area_type' => 'corridor',
                    'length' => 10,
                    'width' => 5,
                    'area' => 50,
                    'area_unit' => 'sqft',
                ],
            ],
        ])->assertRedirect(route('floors.show', $floor));

        $flat->refresh();
        $this->assertSame('Updated Flat', $flat->name);
        $this->assertSame(2, FloorFlatRoom::query()->where('flat_id', $flat->id)->count());
    }

    public function test_building_and_floor_information_is_available_in_configuration_form(): void
    {
        $user = $this->createUserWithRole('Super Admin');
        $building = $this->createBuilding('BLD-FP-SUMMARY');
        $basement = $building->floors()->create([
            'name' => 'Basement One',
            'floor_number' => -1,
            'floor_type' => 'basement',
            'floor_area_unit' => 'sqft',
            'configuration' => ['parking_spaces' => 3],
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->get(route('floor-plans.create', ['building_id' => $building->id, 'floor_id' => $basement->id]))
            ->assertOk()
            ->assertSee('Building Total Floors')
            ->assertSee('Building Total Flats')
            ->assertSee('Basement Floors')
            ->assertSee('Total Parking Spaces')
            ->assertSee('Configured Parking Spaces')
            ->assertSee('data-total-flats="8"', false)
            ->assertSee('data-parking-spaces="3"', false)
            ->assertSee('Basement One');
    }

    public function test_floor_management_common_area_is_prefilled_and_preserved_without_detail_rows(): void
    {
        Storage::fake('local');
        $user = $this->createUserWithRole('Super Admin');
        $building = $this->createBuilding('BLD-FP-COMMON');
        $floor = (new Floor)->forceFill([
            'building_id' => $building->id,
            'name' => 'Ground Floor',
            'floor_number' => 0,
            'floor_type' => 'ground',
            'floor_area_unit' => 'sqft',
            'status' => 'active',
            'floor_area' => 150,
            'common_area' => 50,
        ]);
        $floor->save();

        $this->actingAs($user)
            ->get(route('floor-plans.create', ['building_id' => $building->id, 'floor_id' => $floor->id]))
            ->assertOk()
            ->assertSee('data-common-area="50.00"', false)
            ->assertSee('<h5 id="summary-common-area">50.00</h5>', false)
            ->assertSee('<h5 id="summary-remaining-area">100.00</h5>', false);

        $this->actingAs($user)->post(route('floor-plans.store'), [
            'title' => 'Common Area Floor Plan',
            'building_id' => $building->id,
            'floor_id' => $floor->id,
            'floor_area_summary' => 150,
            'file' => UploadedFile::fake()->createWithContent('common-area.pdf', "%PDF-1.4\nFloor plan"),
            'flats' => [
                [
                    'flat_number' => 'A-101',
                    'area' => 100,
                    'area_unit' => 'sqft',
                ],
            ],
        ])->assertRedirect(route('floors.show', $floor));

        $this->assertDatabaseHas('floors', [
            'id' => $floor->id,
            'common_area' => 50,
        ]);
    }

    public function test_building_flat_and_basement_parking_limits_are_enforced(): void
    {
        Storage::fake('local');
        $user = $this->createUserWithRole('Super Admin');
        $building = $this->createBuilding('BLD-FP-LIMITS');
        $building->update(['total_flats' => 1, 'parking_capacity' => 8]);
        $floor = $this->createFloor($building);
        $basement = $building->floors()->create([
            'name' => 'Basement One',
            'floor_number' => -1,
            'floor_type' => 'basement',
            'floor_area_unit' => 'sqft',
            'configuration' => ['parking_spaces' => 5],
            'status' => 'active',
        ]);
        $otherBasement = $building->floors()->create([
            'name' => 'Basement Two',
            'floor_number' => -2,
            'floor_type' => 'basement',
            'floor_area_unit' => 'sqft',
            'status' => 'active',
        ]);
        $existingFlat = $floor->flats()->create([
            'flat_number' => 'A-101',
            'area_unit' => 'sqft',
        ]);

        $this->actingAs($user)
            ->post(route('floor-plans.store'), [
                'title' => 'Too Many Flats',
                'building_id' => $building->id,
                'floor_id' => $floor->id,
                'file' => UploadedFile::fake()->createWithContent('too-many.pdf', "%PDF-1.4\nDrawing"),
                'flats' => [
                    [
                        'id' => $existingFlat->id,
                        'flat_number' => 'A-101',
                        'area_unit' => 'sqft',
                    ],
                    [
                        'flat_number' => 'A-102',
                        'area_unit' => 'sqft',
                    ],
                ],
            ])
            ->assertSessionHasErrors('flats');

        $this->assertDatabaseCount('floor_plans', 0);
        $this->assertDatabaseCount('floor_flats', 1);

        $this->actingAs($user)
            ->post(route('floor-plans.store'), [
                'title' => 'Basement Parking Allocation',
                'building_id' => $building->id,
                'floor_id' => $otherBasement->id,
                'parking_spaces' => 3,
                'file' => UploadedFile::fake()->createWithContent('parking.pdf', "%PDF-1.4\nDrawing"),
            ])
            ->assertRedirect(route('floors.show', $otherBasement));

        $this->assertSame(3, $otherBasement->fresh()->configuration['parking_spaces']);
        $plan = FloorPlan::query()->where('floor_id', $otherBasement->id)->firstOrFail();
        $this->actingAs($user)
            ->put(route('floor-plans.update', $plan), [
                'title' => 'Parking Allocation Over Capacity',
                'building_id' => $building->id,
                'floor_id' => $otherBasement->id,
                'parking_spaces' => 4,
            ])
            ->assertSessionHasErrors('parking_spaces');

        $this->assertDatabaseCount('floor_plans', 1);
        $this->assertSame(3, $otherBasement->fresh()->configuration['parking_spaces']);
        $this->assertSame(5, $basement->fresh()->configuration['parking_spaces']);
    }

    public function test_shareholder_can_view_but_not_upload_edit_or_delete_floor_plans(): void
    {
        Storage::fake('local');
        $user = $this->createUserWithRole('Shareholder');
        $building = $this->createBuilding();
        $floor = $this->createFloor($building);
        $plan = $this->createPlan($building, $floor, 'Shareholder Plan');
        Storage::disk('local')->put($plan->file_path, "%PDF-1.4\nPlan");

        $this->actingAs($user)->get(route('floor-plans.index'))->assertOk();
        $this->actingAs($user)->get(route('floor-plans.preview', $plan))->assertOk();
        $this->actingAs($user)->get(route('floor-plans.download', $plan))->assertOk();
        $this->actingAs($user)->get(route('floor-plans.create'))->assertForbidden();
        $this->actingAs($user)->get(route('floor-plans.edit', $plan))->assertForbidden();
        $this->actingAs($user)->put(route('floor-plans.update', $plan), [])->assertForbidden();
        $this->actingAs($user)->delete(route('floor-plans.destroy', $plan))->assertForbidden();
    }

    private function createUserWithRole(string $role): User
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createBuilding(string $code = 'BLD-FP-01'): Building
    {
        $site = Sites::create([
            'project_code' => 'SS-'.$code,
            'project_name' => 'Floor Plan Test Site '.$code,
            'project_status' => 1,
            'address' => 'Test address',
            'city' => 'Dhaka',
            'district' => 'Dhaka',
            'country' => 'Bangladesh',
            'land_area' => 10,
            'land_area_unit' => 1,
        ]);

        return Building::create([
            'site_id' => $site->id,
            'name' => 'Floor Plan Test Building '.$code,
            'code' => $code,
            'building_type' => 'Residential',
            'structure_type' => 'RCC Frame',
            'total_floors' => 4,
            'total_flats' => 8,
            'basement_count' => 0,
            'elevator_count' => 1,
            'parking_capacity' => 8,
            'status' => 'active',
        ]);
    }

    private function createFloor(Building $building): Floor
    {
        return $building->floors()->create([
            'name' => 'Ground Floor',
            'floor_number' => 0,
            'floor_type' => 'ground',
            'floor_area_unit' => 'sqft',
            'status' => 'active',
        ]);
    }

    private function createPlan(Building $building, Floor $floor, string $title): FloorPlan
    {
        return FloorPlan::create([
            'building_id' => $building->id,
            'floor_id' => $floor->id,
            'title' => $title,
            'file_path' => 'property/floor-plans/'.$building->id.'/'.uniqid('test-', true).'.pdf',
            'original_name' => $title.'.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
        ]);
    }
}
