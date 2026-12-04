<?php

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\EmployeeDiploma;
use App\Models\EmployeeType;
use App\Models\LeaveType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('employee can upload pdf diploma only and hrd api exposes download', function () {
    Storage::fake('public');
    config(['app.hrd_api_token' => 'test_token']);

    $type = EmployeeType::firstOrCreate(['code' => 'teacher'], ['name' => 'Guru']);
    $employee = Employee::factory()->create([
        'name' => 'Budi Santoso',
        'employee_type_id' => $type->id,
    ]);
    $user = User::factory()->create([
        'role' => 'employee',
        'employee_id' => $employee->id,
    ]);

    // Non-PDF rejected
    $this->actingAs($user)
        ->post(route('my-employee-profile.diplomas.store'), [
            'level' => 's1',
            'file' => UploadedFile::fake()->image('scan.jpg'),
        ])
        ->assertSessionHasErrors('file');

    // PDF accepted (SD s/d S3)
    $this->actingAs($user)
        ->post(route('my-employee-profile.diplomas.store'), [
            'level' => 's1',
            'institution_name' => 'Universitas Malang',
            'graduation_year' => '2018',
            'file' => UploadedFile::fake()->create('ijazah_s1.pdf', 150, 'application/pdf'),
        ])
        ->assertRedirect(route('my-employee-profile.edit'));

    $diploma = EmployeeDiploma::where('employee_id', $employee->id)->where('level', 's1')->firstOrFail();
    Storage::disk('public')->assertExists($diploma->file_path);

    $this->getJson('/api/v1/hrd/employees', ['X-API-TOKEN' => 'test_token'])
        ->assertOk()
        ->assertJsonPath('data.0.diplomas.0.level', 's1');

    $this->get('/api/v1/hrd/diplomas/' . $diploma->id . '/download', ['X-API-TOKEN' => 'test_token'])
        ->assertOk();
});

test('sso-hrd route allows leadership roles and denies regular employees', function () {
    $kepsek = User::factory()->create(['role' => 'kepala_sekolah']);
    $manajemen = User::factory()->create(['role' => 'manajemen']);
    $pimpinan = User::factory()->create(['role' => 'pimpinan']);
    $employee = User::factory()->create(['role' => 'employee']);

    $this->actingAs($employee)->get(route('sso-hrd'))->assertStatus(403);

    foreach ([$kepsek, $manajemen, $pimpinan] as $u) {
        $resp = $this->actingAs($u)->get(route('sso-hrd'));
        $resp->assertStatus(302);
        $this->assertStringContainsString('/sso/login?data=', $resp->headers->get('Location'));
        $this->assertStringContainsString('&signature=', $resp->headers->get('Location'));
    }
});

test('hrd api receives leave requests from hrd portal and updates attendance if approved', function () {
    config(['app.hrd_api_token' => 'test_token']);

    $type = EmployeeType::firstOrCreate(['code' => 'management'], ['name' => 'Manajemen']);
    $employee = Employee::factory()->create([
        'name' => 'Kepala Unit',
        'employee_type_id' => $type->id,
    ]);
    LeaveType::firstOrCreate(['status_code' => 'C'], [
        'name' => 'Cuti',
        'requires_attendance' => false,
        'gets_presence_bonus' => false,
        'requires_approval' => true,
    ]);

    $this->postJson('/api/v1/hrd/leave-requests/from-hrd', [
        'employee_id' => $employee->id,
        'type' => 'Cuti',
        'status_code' => 'C',
        'start_date' => '2026-12-12',
        'end_date' => '2026-12-12',
        'reason' => 'Urusan keluarga',
        'status' => 'Approved',
        'notes' => 'Auto approved',
    ], ['X-API-TOKEN' => 'test_token'])
        ->assertOk()
        ->assertJsonPath('success', true);

    $this->assertDatabaseHas('leave_requests', [
        'employee_id' => $employee->id,
        'type' => 'Cuti',
        'status' => 'Approved',
    ]);

    $this->assertTrue(
        Attendance::where('employee_id', $employee->id)
            ->whereDate('date', '2026-12-12')
            ->where('status', 'Leave')
            ->exists()
    );
});
