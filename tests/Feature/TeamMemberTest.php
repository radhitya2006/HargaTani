<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\TeamMember;
use App\Models\User;
use Database\Seeders\TeamMemberSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TeamMemberTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Each editor test starts with empty slots; the bundle is tested separately.
        TeamMember::query()->delete();
    }

    public function test_bundled_profiles_have_photos_and_import_without_overwriting_edits(): void
    {
        $this->seed(TeamMemberSeeder::class);
        $this->assertDatabaseCount('team_members', 4);
        foreach (TeamMember::all() as $member) {
            $this->assertStringStartsWith('bundled:', $member->photo_path);
            $this->get(route('team.photo', $member->slot))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        }
        $first = TeamMember::query()->where('slot', 1)->firstOrFail();
        $first->update(['name' => 'Nama lokal tetap']);
        $this->seed(TeamMemberSeeder::class);
        $this->assertDatabaseCount('team_members', 4);
        $this->assertSame('Nama lokal tetap', $first->fresh()->name);
        $this->get(route('home'))->assertOk()->assertSeeText('Nama lokal tetap');
        $first->update(['photo_path' => 'team/upload-not-on-this-computer.jpg']);
        $this->seed(TeamMemberSeeder::class);
        $this->assertStringStartsWith('bundled:', $first->fresh()->photo_path);
        $this->assertSame('Nama lokal tetap', $first->fresh()->name);
    }

    public function test_only_admin_can_edit_the_four_profiles(): void
    {
        $this->get(route('admin.team.index'))->assertRedirect(route('login'));
        foreach ([Role::Petani, Role::Pembeli] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get(route('admin.team.index'))->assertForbidden();
            $this->put(route('admin.team.update', 1), $this->profile())->assertForbidden();
            $this->delete(route('admin.team.destroy', 1))->assertForbidden();
        }
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $this->get(route('admin.team.index'))->assertOk()->assertSeeText('Simpan anggota 4');
        $this->put('/admin/tim/5', $this->profile())->assertNotFound();
        $this->put('/admin/tim/0', $this->profile())->assertNotFound();
        $this->assertDatabaseCount('team_members', 0);
    }

    public function test_admin_can_publish_replace_and_remove_a_photo_without_duplicate_members(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $this->put(route('admin.team.update', 2), $this->profile() + ['photo' => UploadedFile::fake()->image('portrait.jpg', 600, 750)])
            ->assertRedirect(route('admin.team.index').'#anggota-2');
        $member = TeamMember::query()->sole();
        $first = $member->photo_path;
        Storage::disk('local')->assertExists($first);
        $this->get(route('team.photo', 2))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->put(route('admin.team.update', 2), $this->profile() + ['photo' => UploadedFile::fake()->image('new.png')])->assertSessionHasNoErrors();
        $member->refresh();
        $second = $member->photo_path;
        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($second);
        $this->put(route('admin.team.update', 2), $this->profile() + ['remove_photo' => '1'])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($second);
        $this->assertNull($member->fresh()->photo_path);
        $this->get(route('team.photo', 2))->assertNotFound();
        $this->assertDatabaseCount('team_members', 1);
    }

    public function test_validation_preserves_the_existing_profile_and_photo(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $this->put(route('admin.team.update', 1), $this->profile() + ['photo' => UploadedFile::fake()->image('portrait.jpg')]);
        $path = TeamMember::query()->sole()->photo_path;
        $this->put(route('admin.team.update', 1), ['name' => '', 'nim' => str_repeat('0', 41), 'role' => '', 'photo' => UploadedFile::fake()->createWithContent('bad.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>')])
            ->assertSessionHasErrorsIn('member1', ['name', 'nim', 'role', 'photo']);
        $this->assertDatabaseHas('team_members', ['slot' => 1, 'name' => 'Nama Uji', 'photo_path' => $path]);
        Storage::disk('local')->assertExists($path);
        $this->put(route('admin.team.update', 1), $this->profile() + ['photo' => UploadedFile::fake()->create('large.jpg', 5121, 'image/jpeg')])
            ->assertSessionHasErrorsIn('member1', 'photo');
    }

    public function test_deleting_a_profile_cleans_its_photo_and_restores_the_empty_slot(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $this->put(route('admin.team.update', 4), $this->profile() + ['photo' => UploadedFile::fake()->image('portrait.webp')]);
        $path = TeamMember::query()->sole()->photo_path;
        $this->delete(route('admin.team.destroy', 4))->assertRedirect(route('admin.team.index').'#anggota-4');
        $this->assertDatabaseCount('team_members', 0);
        Storage::disk('local')->assertMissing($path);
        $this->get(route('home'))->assertOk()->assertSeeText('Profil belum dilengkapi.');
    }

    public function test_public_profiles_keep_slot_order_and_escape_member_content(): void
    {
        TeamMember::query()->create(['slot' => 4, 'name' => 'Nama Keempat', 'nim' => '0004', 'role' => 'Pengujian']);
        TeamMember::query()->create(['slot' => 1, 'name' => '<script>nama</script>', 'nim' => '0001', 'role' => '<b>Peran</b>']);
        $this->get(route('home'))->assertOk()
            ->assertSeeInOrder(['id="tim-anggota-1"', 'id="tim-anggota-2"', 'id="tim-anggota-3"', 'id="tim-anggota-4"'], false)
            ->assertSee('&lt;script&gt;nama&lt;/script&gt;', false)->assertDontSee('<script>nama</script>', false)
            ->assertSeeText('NIM 0001')->assertSeeText('Nama Keempat')->assertDontSeeText('Kelola profil tim');
        $this->get('/tim/5/foto')->assertNotFound();
    }

    private function profile(): array
    {
        return ['name' => 'Nama Uji', 'nim' => '000123', 'role' => 'Pengembangan antarmuka'];
    }
}
