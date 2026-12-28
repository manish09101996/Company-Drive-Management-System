<?php

namespace Tests\Feature;

use App\Models\File;
use App\Models\FileShareLink;
use App\Models\Folder;
use App\Models\MobileAccessToken;
use App\Models\MobileDeviceToken;
use App\Models\MobileNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected User $garima;
    protected User $ishan;
    protected Folder $garimaFolder;
    protected Folder $ishanFolder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::where('email', 'admin@arklehomes.com.au')->firstOrFail();
        $this->garima = User::where('email', 'garima@arklehomes.com.au')->firstOrFail();
        $this->ishan = User::where('email', 'ishan@arklehomes.com.au')->firstOrFail();

        $this->garimaFolder = Folder::where('name', 'Garima Folder')->whereNull('parent_id')->firstOrFail();
        $this->ishanFolder = Folder::where('name', 'Ishan Folder')->whereNull('parent_id')->firstOrFail();
    }

    protected function issueToken(User $user, string $platform = 'android'): string
    {
        return MobileAccessToken::issue($user, 'Test Device', $platform)['plain_token'];
    }

    public function test_mobile_health_endpoint_is_public(): void
    {
        $this->getJson('/api/mobile/v1/health')
            ->assertOk()
            ->assertJson(['success' => true, 'api_version' => '1.0']);
    }

    public function test_mobile_login_me_and_logout_lifecycle(): void
    {
        // Reject unauthenticated access
        $this->getJson('/api/mobile/v1/auth/me')->assertStatus(401);

        // Reject wrong password
        $this->postJson('/api/mobile/v1/auth/login', [
            'email' => $this->admin->email,
            'password' => 'wrong-password',
        ])->assertStatus(401);

        // Issue token via model helper & verify /me and logout
        $token = $this->issueToken($this->garima, 'ios');
        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/mobile/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', $this->garima->email)
            ->assertJsonPath('user.is_super_admin', false);

        // Logout revokes token
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/mobile/v1/auth/logout')
            ->assertOk();

        // Revoked token is rejected immediately
        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/mobile/v1/auth/me')
            ->assertStatus(401);
    }

    public function test_mobile_drive_respects_employee_folder_isolation(): void
    {
        $garimaToken = $this->issueToken($this->garima);
        $ishanToken = $this->issueToken($this->ishan);

        // Garima only sees her folder at root
        $this->withHeader('Authorization', "Bearer {$garimaToken}")
            ->getJson('/api/mobile/v1/drive')
            ->assertOk()
            ->assertJsonCount(1, 'folders')
            ->assertJsonPath('folders.0.name', 'Garima Folder');

        // Garima cannot open Ishan's folder
        $this->withHeader('Authorization', "Bearer {$garimaToken}")
            ->getJson("/api/mobile/v1/drive?folder_uuid={$this->ishanFolder->uuid}")
            ->assertStatus(403);

        // Ishan (sole Super Admin) sees all 5 main folders with emails
        $res = $this->withHeader('Authorization', "Bearer {$ishanToken}")
            ->getJson('/api/mobile/v1/drive')
            ->assertOk();
        $this->assertGreaterThanOrEqual(5, count($res->json('folders')));
        $this->assertNotEmpty($res->json('folders.0.assigned_user_email'));

        // Ishan can access admin endpoints
        $this->withHeader('Authorization', "Bearer {$ishanToken}")
            ->getJson('/api/mobile/v1/admin/users')
            ->assertOk();

        // Non-Super Admin employees (including Garima and admin@arklehomes.com.au) get 403
        $this->withHeader('Authorization', "Bearer {$garimaToken}")
            ->getJson('/api/mobile/v1/admin/users')
            ->assertStatus(403);
        $this->withHeader('Authorization', "Bearer {$garimaToken}")
            ->getJson('/api/mobile/v1/admin/audit-logs')
            ->assertStatus(403);

        $adminEmpToken = $this->issueToken($this->admin);
        $this->withHeader('Authorization', "Bearer {$adminEmpToken}")
            ->getJson('/api/mobile/v1/admin/users')
            ->assertStatus(403);
    }

    public function test_mobile_upload_notifies_admins_and_returns_signed_preview_url(): void
    {
        Storage::fake('private');
        $garimaToken = $this->issueToken($this->garima);

        $upload = UploadedFile::fake()->create('site-inspection.pdf', 120, 'application/pdf');
        $res = $this->withHeader('Authorization', "Bearer {$garimaToken}")
            ->postJson('/api/mobile/v1/files/upload', [
                'file' => $upload,
                'folder_uuid' => $this->garimaFolder->uuid,
            ])
            ->assertStatus(201)
            ->assertJsonPath('file.name', 'site-inspection.pdf');

        $fileId = $res->json('file.id');

        // Ishan (Super Admin) received notification
        $this->assertDatabaseHas('mobile_notifications', [
            'user_id' => $this->ishan->id,
            'type' => 'file_uploaded',
        ]);

        // Fetch details with signed preview URL
        $detail = $this->withHeader('Authorization', "Bearer {$garimaToken}")
            ->getJson("/api/mobile/v1/files/{$fileId}")
            ->assertOk();

        $previewUrl = $detail->json('file.preview_url');
        $this->assertNotEmpty($previewUrl);

        // Signed URL streams file cleanly for native viewer
        $this->get($previewUrl)->assertOk();

        // Sean (another employee) cannot view Garima's file via API
        $sean = User::where('email', 'sean@arklehomes.com.au')->firstOrFail();
        $seanToken = $this->issueToken($sean);
        $this->withHeader('Authorization', "Bearer {$seanToken}")
            ->getJson("/api/mobile/v1/files/{$fileId}")
            ->assertStatus(403);
    }

    public function test_mobile_public_share_preview_and_unlock_without_login(): void
    {
        Storage::fake('private');
        $path = 'files/test/' . Str::random(24) . '.pdf';
        Storage::disk('private')->put($path, '%PDF-1.4 mobile share');

        $file = File::create([
            'uuid' => (string) Str::uuid(),
            'name' => 'elevation.pdf',
            'folder_id' => $this->garimaFolder->id,
            'storage_disk' => 'private',
            'storage_path' => $path,
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 21,
            'uploaded_by' => $this->garima->id,
        ]);

        $garimaToken = $this->issueToken($this->garima);
        $shareRes = $this->withHeader('Authorization', "Bearer {$garimaToken}")
            ->postJson("/api/mobile/v1/files/{$file->id}/share-link", [
                'access_type' => 'public',
                'allow_download' => false,
                'password' => 'Pass1234',
            ])
            ->assertOk();

        $shareToken = $shareRes->json('share_link.token');

        // Public API indicates password required without leaking URL
        $this->getJson("/api/mobile/v1/public/share/{$shareToken}")
            ->assertOk()
            ->assertJson(['password_required' => true, 'allow_download' => false])
            ->assertJsonMissing(['stream_url']);

        // Wrong password rejected
        $this->postJson("/api/mobile/v1/public/share/{$shareToken}/unlock", ['password' => 'bad'])
            ->assertStatus(403);

        // Correct password returns signed stream_url and null download_url
        $unlock = $this->postJson("/api/mobile/v1/public/share/{$shareToken}/unlock", ['password' => 'Pass1234'])
            ->assertOk()
            ->assertJson(['success' => true, 'download_url' => null]);

        $this->get($unlock->json('stream_url'))->assertOk();
        $this->getJson("/api/mobile/v1/public/share/{$shareToken}/download")->assertStatus(403);
    }

    public function test_mobile_push_device_token_registration(): void
    {
        $token = $this->issueToken($this->garima, 'android');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/mobile/v1/auth/device-token', [
                'push_token' => 'fcm_test_token_123456',
                'platform' => 'android',
                'device_name' => 'Pixel 8',
            ])
            ->assertOk();

        $this->assertDatabaseHas('mobile_device_tokens', [
            'user_id' => $this->garima->id,
            'push_token' => 'fcm_test_token_123456',
            'is_active' => true,
        ]);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson('/api/mobile/v1/auth/device-token', [
                'push_token' => 'fcm_test_token_123456',
            ])
            ->assertOk();

        $this->assertDatabaseHas('mobile_device_tokens', [
            'push_token' => 'fcm_test_token_123456',
            'is_active' => false,
        ]);
    }
}
