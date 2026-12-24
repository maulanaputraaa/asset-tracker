<?php

namespace Tests\Feature;

use App\Models\ApprovalRequest;
use App\Models\ApprovalWorkflow;
use App\Models\ApprovalWorkflowStep;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\DeviceToken;
use App\Models\Site;
use App\Models\Tenant;
use App\Models\User;
use App\Services\FirebasePush;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class DeviceTokenPushTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $a;
    private Tenant $b;
    private User $adminA;
    private User $adminB;
    private User $staffA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->a = Tenant::create(['name' => 'Tenant A', 'slug' => 'tenant-a', 'status' => 'active']);
        $this->b = Tenant::create(['name' => 'Tenant B', 'slug' => 'tenant-b', 'status' => 'active']);
        $this->adminA = $this->user($this->a, 'admin', 'admin-a@test.local');
        $this->adminB = $this->user($this->b, 'admin', 'admin-b@test.local');
        $this->staffA = $this->user($this->a, 'karyawan', 'staff-a@test.local');
    }

    private function user(Tenant $tenant, string $role, string $email): User
    {
        return User::create([
            'tenant_id' => $tenant->id, 'name' => ucfirst($role) . ' ' . $tenant->slug,
            'email' => $email, 'password' => Hash::make('password'),
            'role' => $role, 'is_active' => true,
        ]);
    }

    public function test_device_token_register_update_and_logout(): void
    {
        Sanctum::actingAs($this->adminA);

        $this->postJson('/api/device-tokens', ['token' => 'tok-a-1', 'platform' => 'android'])
            ->assertCreated();
        $this->postJson('/api/device-tokens', ['token' => 'tok-a-1', 'platform' => 'ios'])
            ->assertOk();

        $this->assertDatabaseCount('device_tokens', 1);
        $this->assertDatabaseHas('device_tokens', [
            'user_id' => $this->adminA->id, 'token' => 'tok-a-1', 'platform' => 'ios',
        ]);

        $this->deleteJson('/api/device-tokens', ['token' => 'tok-a-1'])->assertOk();
        $this->assertDatabaseCount('device_tokens', 0);

        $this->postJson('/api/device-tokens', ['platform' => 'android'])
            ->assertStatus(422)->assertJsonValidationErrors('token');
    }

    public function test_device_tokens_require_auth(): void
    {
        $this->postJson('/api/device-tokens', ['token' => 'x', 'platform' => 'android'])->assertUnauthorized();
    }

    public function test_device_token_of_other_user_not_overwritten_or_deleted(): void
    {
        DeviceToken::create(['user_id' => $this->adminA->id, 'token' => 'tok-admin-a', 'platform' => 'android']);

        // User tenant B tidak bisa mengambil alih token tenant A maupun menghapusnya.
        Sanctum::actingAs($this->adminB);
        $this->postJson('/api/device-tokens', ['token' => 'tok-admin-a', 'platform' => 'android'])
            ->assertStatus(409);
        $this->deleteJson('/api/device-tokens', ['token' => 'tok-admin-a'])->assertOk();

        $this->assertDatabaseHas('device_tokens', [
            'user_id' => $this->adminA->id, 'token' => 'tok-admin-a',
        ]);
    }

    public function test_fcm_service_sends_http_v1_message_with_service_account(): void
    {
        // Kunci uji sekali pakai (bukan kredensial asli); tidak butuh openssl.cnf di Windows.
        $pem = <<<'PEM'
-----BEGIN PRIVATE KEY-----
MIIEvAIBADANBgkqhkiG9w0BAQEFAASCBKYwggSiAgEAAoIBAQDWXr4NoudKlybC
Dui5ZamqTssbjqUaHxiuTGjswfh38o325Zjfr/KiUSb56DibZ1kj19EO8AiUHnvg
dol705UMQkOuMOqiuvq9WKi6MHo1hOzUuYueGEqcPHo6rTwT+kEcSSr+pQC6lOld
TvK8Lw0IWNNakHIAK69gRep8cCPfN4RbL1pDWukOYuyW9SwO3QctmgDB1yPLyqiN
cQUp/M85AsfRy1aVLyOT5bwLjYxSPsBm58VL7emMJg/2JRU+jWeJp5Tt5NrsF6DU
g1XvWG6bmjWu+5/q/QsocSx43cuYiwomruS9qC7UlR4IELiSbruZyl6tgnXhUzJV
74si9wTPAgMBAAECggEAR/M3reMB526xEwwm/2cIWcGleSPY9Vn/kizSQLjf+P5f
uMEaHOX0tZcwUkuniD1ZVWbv46gb8P8ES/PtNDLxQVKSXcpMTn8cfmXeB9QSiJkL
VmDKZC86B5Ni4QPY+MmThfdm514hTv6BDxDa9t+B683IboqxwK3o6JK+37JRz+63
/q+C2MTDtHr+nN8kKG6nsAzm+22+gg+adIbpdU2z8XLw/+m2k/iFIkhWfytuWuNk
ouWxiByU9+s+5bBuVtCKFIdDZqlRH+wJ9C6d1ynmljifVi+1aEclOHlZ3f3EVq6c
HWMpMy50nGKqCswUzHE1FdAgaGzAk+pGlRxrlL4P6QKBgQD+uav/UpK9I00+hw+f
M+eOXHq22Y364YfrqgV5AD82J53eFeou5qiWf1uxH221uJt0bXLkKcrC9mXXfouG
RCslKEv99oCfvHSjpUmYmlMJxcVtjqBFncJlv9Pbla9X4xonRqcVC+lIw7f7AAjC
FXnlDz5J2DWl4uRlKeDqeKtNuQKBgQDXcV8eiPNGJGUOqqoejCWlnaU1klFFu8s4
ENKETIZ+cZpTw/upQPBjRy7phUXBW0/2B1ZNBBwBAVIFPIyuNNOX7Rx89i83PmdW
ufDL+zq8F2SDVcsOJC+x0Ef1E0xP0qpFVCFQwJgg3qu6RrgKx3DfPBXwdRXGe8cx
mABlzBdqxwKBgHHmonNcAAOVGoBAMosU0ZEF51WF+Ifbe0S01RejNaDInD3nfL0W
JQKO1nhgPlWIw/KO0lYWHfWJ6kYu7sLODqDh4QEhzagfw+Q9D6iuMT1ocvynTyFy
BrAq09gXmb1p7pLrc+DkX59K7STOghwPMF9troOkq3CPAWP/EvSlmqv5AoGAU9cq
zRc+lO1U5oBD899WRz0yLcbjGeAbFZZ2VkXxkQNkq3R5W0SKSBhLiVTz8Gs4kuYI
D7CptTpuUNtfY+vq7BS6IWcsuLLwRC/YJYl/MfNoijO48afjZ69GUXlRGT9CQ/iZ
fnN0wFXnPnaG6Kr0oesgHpNyBevleMdOYE8sTcECgYBRtz/S54GwIITgDqQPVna5
+r+b226Wc60jSv9bdTIiBRBIzb6i3u4OSLx5X8VMgRQgi2IF5ld33IpO6Owh8bH3
dKjfczk8MR0owMYDW+9GpnKS+xdLt4erCjAIE4aGVSuaimpzBRJhikU+uPWaWthK
ZHA8kwbLuXG0v6dz42KDlQ==
-----END PRIVATE KEY-----
PEM;
        $path = sys_get_temp_dir() . '/aets-fake-firebase-' . uniqid() . '.json';
        file_put_contents($path, json_encode([
            'type' => 'service_account', 'project_id' => 'aets-d6027',
            'client_email' => 'fake@aets-d6027.iam.gserviceaccount.com', 'private_key' => $pem,
        ]));
        putenv("FIREBASE_CREDENTIALS=$path");
        $_ENV['FIREBASE_CREDENTIALS'] = $_SERVER['FIREBASE_CREDENTIALS'] = $path;

        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'ya29.fake', 'expires_in' => 3600]),
            'fcm.googleapis.com/*' => Http::response(['name' => 'projects/aets-d6027/messages/1']),
        ]);

        DeviceToken::create(['user_id' => $this->adminA->id, 'token' => 'tok-admin-a', 'platform' => 'android']);
        (new \App\Jobs\SendPushNotification([$this->adminA->id], 'Judul', 'Isi', ['approval_request_id' => 7]))
            ->handle(app(FirebasePush::class));

        Http::assertSent(fn ($req) => str_contains($req->url(), 'oauth2.googleapis.com/token')
            && $req['grant_type'] === 'urn:ietf:params:oauth:grant-type:jwt-bearer');
        Http::assertSent(fn ($req) => str_ends_with($req->url(), '/v1/projects/aets-d6027/messages:send')
            && $req->hasHeader('Authorization', 'Bearer ya29.fake')
            && $req['message']['fid'] === 'tok-admin-a'
            && $req['message']['data']['approval_request_id'] === '7');

        app(FirebasePush::class)->send(['tok-admin-a'], 'Tanpa data', 'Isi');
        Http::assertSent(fn ($req) => str_ends_with($req->url(), '/messages:send')
            && ! isset($req['message']['data']));

        // Token registrasi lama (mengandung ':') tetap dikirim lewat field `token`.
        app(FirebasePush::class)->send(['legacy:apa91b-abc'], 'Judul', 'Isi');
        Http::assertSent(fn ($req) => str_ends_with($req->url(), '/messages:send')
            && ($req['message']['token'] ?? null) === 'legacy:apa91b-abc');

        @unlink($path);
        putenv('FIREBASE_CREDENTIALS');
        unset($_ENV['FIREBASE_CREDENTIALS'], $_SERVER['FIREBASE_CREDENTIALS']);
    }

    public function test_new_approval_pushes_only_approvers_in_same_tenant(): void
    {
        DeviceToken::create(['user_id' => $this->adminA->id, 'token' => 'tok-admin-a', 'platform' => 'android']);
        DeviceToken::create(['user_id' => $this->adminB->id, 'token' => 'tok-admin-b', 'platform' => 'android']);
        DeviceToken::create(['user_id' => $this->staffA->id, 'token' => 'tok-staff-a', 'platform' => 'android']);

        $site = Site::create(['tenant_id' => $this->a->id, 'name' => 'Site A', 'code' => 'SITE-A']);
        $category = AssetCategory::create(['tenant_id' => $this->a->id, 'name' => 'Cat A']);
        $asset = Asset::create([
            'tenant_id' => $this->a->id, 'category_id' => $category->id, 'site_id' => $site->id,
            'asset_code' => 'AST-A1', 'name' => 'Aset A1', 'status' => 'Available',
        ]);

        $workflow = ApprovalWorkflow::create([
            'tenant_id' => $this->a->id, 'request_type' => 'Asset', 'name' => 'Approval Aset', 'is_active' => true,
        ]);
        ApprovalWorkflowStep::create([
            'workflow_id' => $workflow->id, 'step_order' => 1, 'approver_type' => 'role', 'approver_value' => 'admin',
        ]);

        // Sejajar notifikasi Reverb: openFor memicu job push; hanya token approver admin tenant A.
        $push = Mockery::mock(FirebasePush::class);
        $push->shouldReceive('send')->once()
            ->with(['tok-admin-a'], 'Approval baru', Mockery::type('string'), Mockery::type('array'));
        $this->app->instance(FirebasePush::class, $push);

        $request = ApprovalRequest::openFor($asset, $workflow, $this->staffA);

        $this->assertSame($request->tenant_id, $this->a->id);
    }
}
