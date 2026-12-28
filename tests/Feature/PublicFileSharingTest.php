<?php

namespace Tests\Feature;

use App\Models\File;
use App\Models\FileShareLink;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicFileSharingTest extends TestCase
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

    protected function makeTestFile(
        User $owner,
        Folder $folder,
        string $name = 'brochure.pdf',
        string $mime = 'application/pdf',
        string $content = '%PDF-1.4 fake pdf content'
    ): File {
        Storage::fake('private');
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $path = 'files/test/' . Str::random(32) . '.' . ($ext ?: 'bin');
        Storage::disk('private')->put($path, $content);

        return File::create([
            'uuid' => (string) Str::uuid(),
            'name' => $name,
            'folder_id' => $folder->id,
            'storage_disk' => 'private',
            'storage_path' => $path,
            'mime_type' => $mime,
            'extension' => $ext,
            'size_bytes' => strlen($content),
            'checksum_sha256' => hash('sha256', $content),
            'uploaded_by' => $owner->id,
        ]);
    }

    public function test_files_are_private_by_default_and_direct_routes_require_auth(): void
    {
        $file = $this->makeTestFile($this->garima, $this->garimaFolder, 'private-plan.pdf');

        // Direct preview/download still redirect guests to login
        $this->get("/files/{$file->id}/preview")->assertRedirect('/login');
        $this->get("/files/{$file->id}/download")->assertRedirect('/login');

        // Owner sees default Restricted state
        $response = $this->actingAs($this->garima)->getJson("/files/{$file->id}/share-link");
        $response->assertOk()
            ->assertJson([
                'success' => true,
                'share_link' => [
                    'access_type' => 'restricted',
                    'is_enabled' => false,
                    'is_publicly_active' => false,
                ],
            ]);
    }

    public function test_owner_can_enable_public_share_and_guest_can_preview_without_login(): void
    {
        $file = $this->makeTestFile($this->garima, $this->garimaFolder, 'floor-plan.pdf');

        // Create another private file that MUST NOT appear on the public page
        $secretFile = File::create([
            'uuid' => (string) Str::uuid(),
            'name' => 'TOP-SECRET-PAYROLL.pdf',
            'folder_id' => $this->garimaFolder->id,
            'storage_disk' => 'private',
            'storage_path' => 'files/test/secret.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 100,
            'uploaded_by' => $this->garima->id,
        ]);

        // Owner enables public sharing
        $updateRes = $this->actingAs($this->garima)->postJson("/files/{$file->id}/share-link", [
            'access_type' => 'public',
            'allow_download' => true,
        ]);

        $updateRes->assertOk()->assertJson([
            'success' => true,
            'share_link' => [
                'access_type' => 'public',
                'is_enabled' => true,
                'is_publicly_active' => true,
                'allow_download' => true,
            ],
        ]);

        $token = $updateRes->json('share_link.token');
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);

        // Log out so request is strictly unauthenticated
        auth()->logout();

        // Guest previews public page
        $pageRes = $this->get("/s/{$token}");
        $pageRes->assertOk();
        $pageRes->assertSee('floor-plan.pdf');
        $pageRes->assertSee('Download');
        // Must NOT expose sidebar, dashboard, login form, or other private files
        $pageRes->assertDontSee('sidebar-menu');
        $pageRes->assertDontSee('Recycle Bin');
        $pageRes->assertDontSee('Google Takeout');
        $pageRes->assertDontSee('TOP-SECRET-PAYROLL.pdf');
        $pageRes->assertDontSee($this->garima->email);
        $pageRes->assertDontSee('Sign Out');
        // Privacy & security headers
        $pageRes->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $pageRes->assertHeader('X-Content-Type-Options', 'nosniff');
        $pageRes->assertHeader('Referrer-Policy', 'no-referrer');
        $pageRes->assertHeader('X-Frame-Options', 'SAMEORIGIN');

        // Guest can stream inline preview
        $streamRes = $this->get("/s/{$token}/stream");
        $streamRes->assertOk();
        $streamRes->assertHeader('Content-Type', 'application/pdf');
        $streamRes->assertHeader('Content-Disposition', 'inline; filename="floor-plan.pdf"');

        // Guest can download when allow_download is true
        $dlRes = $this->get("/s/{$token}/download");
        $dlRes->assertOk();
        $dlRes->assertHeader('Content-Disposition', 'attachment; filename="floor-plan.pdf"');

        // Verify counters incremented
        $link = FileShareLink::where('token', $token)->firstOrFail();
        $this->assertSame(1, $link->view_count);
        $this->assertSame(1, $link->download_count);

        // Direct ID access remains blocked for unauthenticated visitors
        $this->get("/files/{$secretFile->id}/preview")->assertRedirect('/login');
        $this->get("/files/{$file->id}/preview")->assertRedirect('/login');
    }

    public function test_download_permission_can_be_disabled(): void
    {
        $file = $this->makeTestFile($this->garima, $this->garimaFolder, 'view-only.txt', 'text/plain', 'Hello public viewer');

        $res = $this->actingAs($this->garima)->postJson("/files/{$file->id}/share-link", [
            'access_type' => 'public',
            'allow_download' => false,
        ])->assertOk();

        $token = $res->json('share_link.token');
        auth()->logout();

        $pageRes = $this->get("/s/{$token}");
        $pageRes->assertOk()
            ->assertSee('View Only')
            ->assertSee('Hello public viewer')
            ->assertDontSee(route('public.share.download', ['token' => $token]));

        // Download endpoint strictly rejects with 403
        $this->get("/s/{$token}/download")->assertStatus(403);
    }

    public function test_password_protection_blocks_until_unlocked_and_invalidates_on_change(): void
    {
        $file = $this->makeTestFile($this->garima, $this->garimaFolder, 'protected.txt', 'text/plain', 'Secret text payload');

        $res = $this->actingAs($this->garima)->postJson("/files/{$file->id}/share-link", [
            'access_type' => 'public',
            'allow_download' => true,
            'password' => 'Arkle2026!',
        ])->assertOk();

        $token = $res->json('share_link.token');
        $this->assertTrue($res->json('share_link.has_password'));
        auth()->logout();

        // Locked view shows passcode prompt, not file content
        $this->get("/s/{$token}")
            ->assertOk()
            ->assertSee('Password Required')
            ->assertDontSee('Secret text payload');

        // Stream and download blocked before unlocking
        $this->get("/s/{$token}/stream")->assertStatus(403);
        $this->get("/s/{$token}/download")->assertStatus(403);

        // Wrong password rejected
        $this->post("/s/{$token}/unlock", ['password' => 'wrong-pass'])
            ->assertSessionHasErrors('password');
        $this->get("/s/{$token}/stream")->assertStatus(403);

        // Correct password unlocks session
        $this->post("/s/{$token}/unlock", ['password' => 'Arkle2026!'])
            ->assertRedirect("/s/{$token}");
        $this->get("/s/{$token}")
            ->assertOk()
            ->assertSee('Secret text payload');
        $this->get("/s/{$token}/download")->assertOk();

        // Owner changes password -> prior unlocked session must be invalidated
        $this->actingAs($this->garima)->postJson("/files/{$file->id}/share-link", [
            'access_type' => 'public',
            'allow_download' => true,
            'password' => 'NewSecret99',
        ])->assertOk();
        auth()->logout();

        $this->get("/s/{$token}")
            ->assertOk()
            ->assertSee('Password Required')
            ->assertDontSee('Secret text payload');
        $this->get("/s/{$token}/stream")->assertStatus(403);
    }

    public function test_expired_link_returns_410_gone(): void
    {
        $file = $this->makeTestFile($this->garima, $this->garimaFolder, 'expiring.pdf');

        $link = FileShareLink::create([
            'file_id' => $file->id,
            'token' => FileShareLink::generateUniqueToken(),
            'access_type' => 'public',
            'is_enabled' => true,
            'allow_download' => true,
            'expires_at' => now()->subMinute(),
            'created_by' => $this->garima->id,
        ]);

        $this->get("/s/{$link->token}")->assertStatus(410)->assertSee('Link Expired');
        $this->get("/s/{$link->token}/stream")->assertStatus(410);
        $this->get("/s/{$link->token}/download")->assertStatus(410);
    }

    public function test_past_expiry_rejected_when_enabling_public_share(): void
    {
        $file = $this->makeTestFile($this->garima, $this->garimaFolder, 'bad-expiry.pdf');

        $this->actingAs($this->garima)->postJson("/files/{$file->id}/share-link", [
            'access_type' => 'public',
            'expires_at' => now()->subHour()->format('Y-m-d\TH:i'),
        ])->assertStatus(422)->assertJsonValidationErrors('expires_at');
    }

    public function test_owner_and_admin_can_disable_and_regenerate_share_link(): void
    {
        $file = $this->makeTestFile($this->garima, $this->garimaFolder, 'managed.pdf');

        $res = $this->actingAs($this->garima)->postJson("/files/{$file->id}/share-link", [
            'access_type' => 'public',
            'allow_download' => true,
        ])->assertOk();
        $oldToken = $res->json('share_link.token');

        // Regenerate invalidates old token
        $regen = $this->actingAs($this->garima)->postJson("/files/{$file->id}/share-link/regenerate")->assertOk();
        $newToken = $regen->json('share_link.token');
        $this->assertNotEquals($oldToken, $newToken);

        auth()->logout();
        $this->get("/s/{$oldToken}")->assertStatus(404);
        $this->get("/s/{$newToken}")->assertOk();

        // Super Admin (Ishan) can disable another user's public link
        $this->actingAs($this->ishan)->postJson("/files/{$file->id}/share-link/disable")->assertOk();
        auth()->logout();
        $this->get("/s/{$newToken}")->assertStatus(403)->assertSee('Access Restricted');
    }

    public function test_unauthorized_user_cannot_manage_another_users_share_link(): void
    {
        $file = $this->makeTestFile($this->admin, Folder::where('name', 'Admin Folder')->whereNull('parent_id')->firstOrFail(), 'employee-doc.pdf');

        $this->actingAs($this->garima)->getJson("/files/{$file->id}/share-link")->assertStatus(403);
        $this->actingAs($this->garima)->postJson("/files/{$file->id}/share-link", [
            'access_type' => 'public',
        ])->assertStatus(403);
        $this->actingAs($this->garima)->postJson("/files/{$file->id}/share-link/disable")->assertStatus(403);
        $this->actingAs($this->garima)->postJson("/files/{$file->id}/share-link/regenerate")->assertStatus(403);
    }

    public function test_invalid_token_and_deleted_file_return_404(): void
    {
        $this->get('/s/invalid-short')->assertStatus(404);
        $this->get('/s/' . str_repeat('a', 64))->assertStatus(404);

        $file = $this->makeTestFile($this->garima, $this->garimaFolder, 'deleted.pdf');
        $link = FileShareLink::create([
            'file_id' => $file->id,
            'token' => FileShareLink::generateUniqueToken(),
            'access_type' => 'public',
            'is_enabled' => true,
            'allow_download' => true,
            'created_by' => $this->garima->id,
        ]);

        // Soft-delete file
        $file->delete();
        $this->get("/s/{$link->token}")->assertStatus(404);
        $this->get("/s/{$link->token}/stream")->assertStatus(404);
        $this->get("/s/{$link->token}/download")->assertStatus(404);
    }

    public function test_svg_and_html_streams_are_sandboxed_against_xss(): void
    {
        $file = $this->makeTestFile($this->garima, $this->garimaFolder, 'diagram.html', 'text/html', '<script>alert(1)</script><p>Safe</p>');

        $res = $this->actingAs($this->garima)->postJson("/files/{$file->id}/share-link", [
            'access_type' => 'public',
            'allow_download' => true,
        ])->assertOk();
        $token = $res->json('share_link.token');

        auth()->logout();
        $this->get("/s/{$token}")->assertOk()->assertSee('sandbox=""', false);

        $streamRes = $this->get("/s/{$token}/stream");
        $streamRes->assertOk();
        $this->assertStringContainsString('sandbox', (string) $streamRes->headers->get('Content-Security-Policy'));
    }

    public function test_drive_view_renders_share_and_copy_link_controls_for_files(): void
    {
        $file = $this->makeTestFile($this->garima, $this->garimaFolder, 'shareable-render.pdf');
        $link = FileShareLink::create([
            'file_id' => $file->id,
            'token' => FileShareLink::generateUniqueToken(),
            'access_type' => 'public',
            'is_enabled' => true,
            'allow_download' => true,
            'created_by' => $this->garima->id,
        ]);

        $response = $this->actingAs($this->garima)->get('/drive/' . $this->garimaFolder->uuid);
        $response->assertOk()
            ->assertSee('Share File')
            ->assertSee('Copy Link')
            ->assertSee($link->public_url)
            ->assertSee('Public');
    }
}
