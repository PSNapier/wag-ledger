<?php

use App\Models\CsvImport;
use App\Models\CsvRow;
use App\Models\Location;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

test('csv upload page requires authentication', function () {
    $this->get(route('admin.csv-upload'))->assertRedirect(route('login'));
});

test('csv upload page can be rendered', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('admin.csv-upload'))->assertOk();
});

test('shows message when no location selected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.csv-upload'))
        ->assertOk()
        ->assertSee('Please select a location');
});

test('can upload csv and create import with rows', function () {
    $user = User::factory()->create();
    $location = Location::factory()->create();

    $csvContent = "dog_name,compatibility,owner_name,start_date,end_date,notes,lodging_number\n"
        ."Rex,Large,John Doe,2025-01-01,2025-01-15,Good boy,R-101\n"
        ."Buddy,Small,Jane Smith,2025-02-01,2025-02-10,,R-102";

    $file = UploadedFile::fake()->createWithContent('dogs.csv', $csvContent);

    $this->actingAs($user)->session(['current_location_id' => $location->id]);

    Livewire::actingAs($user)
        ->test('pages::admin.csv-upload.index')
        ->set('csvFile', $file)
        ->call('upload');

    $this->assertDatabaseHas('csv_imports', [
        'location_id' => $location->id,
        'original_filename' => 'dogs.csv',
        'uploaded_by' => $user->id,
        'row_count' => 2,
    ]);

    $import = CsvImport::where('original_filename', 'dogs.csv')->first();
    expect($import)->not->toBeNull();

    $this->assertDatabaseHas('csv_rows', [
        'csv_import_id' => $import->id,
        'dog_name' => 'Rex',
        'compatibility_text' => 'Large',
        'owner_name' => 'John Doe',
        'lodging_number' => 'R-101',
    ]);
    $this->assertDatabaseHas('csv_rows', [
        'csv_import_id' => $import->id,
        'dog_name' => 'Buddy',
        'compatibility_text' => 'Small',
        'owner_name' => 'Jane Smith',
        'lodging_number' => 'R-102',
    ]);
});

test('can view import and filter rows by search', function () {
    $user = User::factory()->create();
    $location = Location::factory()->create();
    $import = CsvImport::factory()->for($location)->for($user, 'uploader')->create();
    CsvRow::factory()->for($import)->create(['dog_name' => 'Rex', 'owner_name' => 'John']);
    CsvRow::factory()->for($import)->create(['dog_name' => 'Buddy', 'owner_name' => 'Jane']);

    $this->actingAs($user)->session(['current_location_id' => $location->id]);

    Livewire::actingAs($user)
        ->test('pages::admin.csv-upload.index')
        ->call('viewImport', $import->id)
        ->assertSet('selectedImportId', $import->id)
        ->assertSee('Rex')
        ->assertSee('Buddy')
        ->set('search', 'Rex')
        ->assertSee('Rex')
        ->assertDontSee('Buddy');
});

test('can delete import', function () {
    $user = User::factory()->create();
    $location = Location::factory()->create();
    $import = CsvImport::factory()->for($location)->for($user, 'uploader')->create();
    CsvRow::factory()->for($import)->create();

    $this->actingAs($user)->session(['current_location_id' => $location->id]);

    Livewire::actingAs($user)
        ->test('pages::admin.csv-upload.index')
        ->call('viewImport', $import->id)
        ->call('deleteImport', $import->id);

    $this->assertModelMissing($import);
    $this->assertDatabaseMissing('csv_rows', ['csv_import_id' => $import->id]);
});

test('validates csv file is required', function () {
    $user = User::factory()->create();
    $location = Location::factory()->create();

    $this->actingAs($user)->session(['current_location_id' => $location->id]);

    Livewire::actingAs($user)
        ->test('pages::admin.csv-upload.index')
        ->set('csvFile', null)
        ->call('upload')
        ->assertHasErrors(['csvFile' => 'required']);
});
