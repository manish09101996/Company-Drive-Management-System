<?php

namespace Tests\Feature;

use App\Models\File;
use App\Models\FileUserPermission;
use App\Models\Folder;
use App\Models\MobileAccessToken;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class IshanSuperAdminRbacTest extends TestCase
{
    use DatabaseTransactions;

    protected User $ishan;
    protected User $adminAccount;
    protected User $garima;
    protected User $sean;
    protected User $skmann;

    protected Folder $ishanFolder;
    protected Folder $adminFolder;
    protected Folder $garimaFolder;
    protected Folder $seanFolder;
    protected Folder $skmannFolder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ishan = User::where('email', 'ishan@arklehomes.com.au')->firstOrFail();
        $this->adminAccount = User::where('email', 'admin@arklehomes.com.au')->firstOrFail();
        $this->garima = User::where('email', 'garima@arklehomes.com.au')->firstOrFail();
        $this->sean = User::where('email', 'sean@arklehomes.com.au')->firstOrFail();
        $this->skmann = User::where('email', 'skmann@arklehomes.com.au')->firstOrFail();

        $this->ishanFolder = Folder::where('name', 'Ishan Folder')->whereNull('parent_id')->firstOrFail();
        $this->adminFolder = Folder::where('name', 'Admin Folder')->whereNull('parent_id')->firstOrFail();
        $this->garimaFolder = Folder::where('name', 'Garima Folder')->whereNull('parent_id')->firstOrFail();
        $this->seanFolder = Folder::where('name', 'Sean Folder')->whereNull('parent_id')->firstOrFail();
        $this->skmannFolder = Folder::where('name', 'SK Mann Folder')->whereNull('parent_id')->firstOrFail();
    }

    public function test_only_ishan_is_super_admin_and_all_others_are_employees(): void
    {
        $this->assertTrue($this->ishan->isSuperAdmin());
        $this->assertSame(['super-admin'], $this->ishan->roles->pluck('slug')->all());

        foreach ([$this->adminAccount, $this->garima, $this->sean, $this->skmann] as $emp) {
            $this->assertFalse($emp->isSuperAdmin(), "{$emp->email} must NOT be Super Admin");
            $this->assertSame(['employee'], $emp->roles->pluck('slug')->all(), "{$emp->email} must only have employee role");
        }
    }

    public function test_ishan_sees_admin_dashboard_and_all_employee_drives_with_emails(): void
    {
        $this->actingAs($this->ishan)->get('/dashboard')
            ->assertOk()
            ->assertSee('Employee Drives')
            ->assertSee('admin@arklehomes.com.au')
            ->assertSee('garima@arklehomes.com.au')
            ->assertSee('ishan@arklehomes.com.au')
            ->assertSee('sean@arklehomes.com.au')
            ->assertSee('skmann@arklehomes.com.au');

        $this->actingAs($this->ishan)->get('/drive')
            ->assertOk()
            ->assertSee('Admin Folder')
            ->assertSee('Garima Folder')
            ->assertSee('Ishan Folder')
            ->assertSee('Sean Folder')
            ->assertSee('SK Mann Folder')
            ->assertSee('garima@arklehomes.com.au')
            ->assertSee('sean@arklehomes.com.au')
            ->assertSee('skmann@arklehomes.com.au');

        $this->actingAs($this->ishan)->get('/users')->assertOk();
        $this->actingAs($this->ishan)->get('/roles')->assertOk();
        $this->actingAs($this->ishan)->get('/audit-logs')->assertOk();
    }

    public function test_every_other_employee_is_blocked_from_admin_routes_and_other_drives(): void
    {
        $matrix = [
            [$this->adminAccount, 'Admin Folder', [$this->garimaFolder, $this->ishanFolder, $this->seanFolder, $this->skmannFolder]],
            [$this->garima, 'Garima Folder', [$this->adminFolder, $this->ishanFolder, $this->seanFolder, $this->skmannFolder]],
            [$this->sean, 'Sean Folder', [$this->adminFolder, $this->garimaFolder, $this->ishanFolder, $this->skmannFolder]],
            [$this->skmann, 'SK Mann Folder', [$this->adminFolder, $this->garimaFolder, $this->ishanFolder, $this->seanFolder]],
        ];

        foreach ($matrix as [$user, $ownFolderName, $otherFolders]) {
            // Root redirects cleanly to Drive (never exposes Admin Dashboard)
            $this->actingAs($user)->get('/')->assertRedirect(route('drive.index'));

            // Strict 403 on ALL admin endpoints
            $this->actingAs($user)->get('/dashboard')->assertStatus(403);
            $this->actingAs($user)->get('/users')->assertStatus(403);
            $this->actingAs($user)->get('/roles')->assertStatus(403);
            $this->actingAs($user)->get('/departments')->assertStatus(403);
            $this->actingAs($user)->get('/audit-logs')->assertStatus(403);
            $this->actingAs($user)->get('/login-events')->assertStatus(403);
            $this->actingAs($user)->get('/recycle-bin')->assertStatus(403);
            $this->actingAs($user)->get('/imports')->assertStatus(403);
            $this->actingAs($user)->postJson('/pwa/admin/announce', ['title' => 'X', 'body' => 'Y'])->assertStatus(403);

            // Sees ONLY own drive on /drive
            $driveRes = $this->actingAs($user)->get('/drive')->assertOk();
            $driveRes->assertSee($ownFolderName);
            foreach ($otherFolders as $otherFolder) {
                $driveRes->assertDontSee($otherFolder->name);
                // Direct URL access returns 403
                $this->actingAs($user)->get('/drive/' . $otherFolder->uuid)->assertStatus(403);
            }

            // Mobile API enforces identical strict isolation & 403 on admin endpoints
            $token = MobileAccessToken::issue($user, 'Test Phone', 'android')['plain_token'];
            $this->withHeader('Authorization', "Bearer {$token}")
                ->getJson('/api/mobile/v1/admin/users')->assertStatus(403);
            $this->withHeader('Authorization', "Bearer {$token}")
                ->getJson('/api/mobile/v1/admin/audit-logs')->assertStatus(403);

            $apiDrive = $this->withHeader('Authorization', "Bearer {$token}")
                ->getJson('/api/mobile/v1/drive')->assertOk();
            $this->assertCount(1, $apiDrive->json('folders'), "{$user->email} must see only 1 root folder in API");
            $this->assertSame($ownFolderName, $apiDrive->json('folders.0.name'));

            foreach ($otherFolders as $otherFolder) {
                $this->withHeader('Authorization', "Bearer {$token}")
                    ->getJson('/api/mobile/v1/drive?folder_uuid=' . $otherFolder->uuid)
                    ->assertStatus(403);
            }
        }
    }

    public function test_explicitly_shared_file_is_visible_only_to_authorized_employee(): void
    {
        Storage::fake('private');
        $path = 'files/test/' . Str::random(24) . '.pdf';
        Storage::disk('private')->put($path, '%PDF-1.4 shared doc');

        $uniqueName = 'SharedQuote-' . Str::random(8) . '.pdf';
        $file = File::create([
            'uuid' => (string) Str::uuid(),
            'name' => $uniqueName,
            'folder_id' => $this->ishanFolder->id,
            'storage_disk' => 'private',
            'storage_path' => $path,
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 19,
            'uploaded_by' => $this->ishan->id,
        ]);

        // Share ONLY with Garima
        FileUserPermission::create([
            'file_id' => $file->id,
            'user_id' => $this->garima->id,
            'can_view' => true,
            'can_download' => false,
            'can_edit' => false,
            'can_delete' => false,
            'can_share' => false,
        ]);

        // Garima can preview it, cannot download or delete it, and cannot open Ishan Folder
        $this->actingAs($this->garima)->get('/drive')->assertOk()->assertSee($uniqueName);
        $this->actingAs($this->garima)->get("/files/{$file->id}/preview")->assertOk();
        $this->actingAs($this->garima)->get("/files/{$file->id}/download")->assertStatus(403);
        $this->actingAs($this->garima)->delete("/files/{$file->id}")->assertStatus(403);
        $this->actingAs($this->garima)->get('/drive/' . $this->ishanFolder->uuid)->assertStatus(403);

        // Sean cannot see, search, preview, or download it
        $this->actingAs($this->sean)->get('/drive')->assertOk()->assertDontSee($uniqueName);
        $seanSearch = $this->actingAs($this->sean)->get("/drive?search={$uniqueName}")->assertOk();
        $this->assertTrue($seanSearch->viewData('files')->isEmpty());
        $this->actingAs($this->sean)->get("/files/{$file->id}/preview")->assertStatus(403);
        $this->actingAs($this->sean)->get("/files/{$file->id}/download")->assertStatus(403);
    }

    public function test_ishan_can_search_across_all_employee_drives(): void
    {
        $uniqueName = 'CrossDriveSearch-' . Str::random(8) . '.pdf';
        File::create([
            'uuid' => (string) Str::uuid(),
            'name' => $uniqueName,
            'folder_id' => $this->seanFolder->id,
            'storage_disk' => 'private',
            'storage_path' => 'files/test/dummy.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 1024,
            'uploaded_by' => $this->sean->id,
        ]);

        // Ishan finds Sean's file
        $this->actingAs($this->ishan)->get("/drive?search={$uniqueName}")
            ->assertOk()
            ->assertSee($uniqueName);

        // Garima does NOT find Sean's file
        $garimaSearch = $this->actingAs($this->garima)->get("/drive?search={$uniqueName}")->assertOk();
        $this->assertTrue($garimaSearch->viewData('files')->isEmpty());
    }
}
