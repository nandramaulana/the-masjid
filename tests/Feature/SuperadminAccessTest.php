<?php

namespace Tests\Feature;

use App\Filament\Superadmin\Resources\Masjids\MasjidResource;
use App\Models\Masjid;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperadminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_is_super_admin_is_not_mass_assignable(): void
    {
        $user = User::create([
            'name' => 'Mass Assign Attempt',
            'email' => 'mass@example.com',
            'password' => 'password',
            'is_super_admin' => true,
        ]);

        $user->refresh();

        $this->assertFalse((bool) $user->is_super_admin);
    }

    public function test_regular_user_is_rejected_on_superadmin_and_other_masjid(): void
    {
        $alIkhlas = Masjid::create([
            'nama' => 'Masjid Al-Ikhlas',
            'slug' => 'al-ikhlas',
            'aktif' => true,
        ]);

        $alFalah = Masjid::create([
            'nama' => 'Masjid Al-Falah',
            'slug' => 'al-falah',
            'aktif' => true,
        ]);

        $anggotaAlFalah = User::factory()->create();
        $alFalah->users()->attach($anggotaAlFalah);

        $userTanpaMasjid = User::factory()->create();

        $superadminPanel = Filament::getPanel('superadmin');

        $this->assertFalse($anggotaAlFalah->canAccessPanel($superadminPanel));
        $this->assertFalse($userTanpaMasjid->canAccessPanel($superadminPanel));

        $this->actingAs($anggotaAlFalah)
            ->get('/superadmin')
            ->assertForbidden();

        $this->actingAs($anggotaAlFalah)
            ->get('/superadmin/masjids')
            ->assertForbidden();

        $this->actingAs($anggotaAlFalah)
            ->get('http://al-ikhlas.localhost:8000/admin')
            ->assertNotFound();

        $this->actingAs($userTanpaMasjid)
            ->get('/superadmin')
            ->assertForbidden();

        $this->actingAs($userTanpaMasjid)
            ->get('http://al-ikhlas.localhost:8000/admin')
            ->assertForbidden();

        $this->assertTrue($anggotaAlFalah->canAccessTenant($alFalah));
        $this->assertFalse($anggotaAlFalah->canAccessTenant($alIkhlas));
    }

    public function test_super_admin_can_access_superadmin_panel_and_all_masjid_tenants(): void
    {
        $alIkhlas = Masjid::create([
            'nama' => 'Masjid Al-Ikhlas',
            'slug' => 'al-ikhlas',
            'aktif' => true,
        ]);

        $nonAktif = Masjid::create([
            'nama' => 'Masjid Nonaktif',
            'slug' => 'non-aktif',
            'aktif' => false,
        ]);

        $superAdmin = User::factory()->create();
        $superAdmin->is_super_admin = true;
        $superAdmin->save();

        $superadminPanel = Filament::getPanel('superadmin');
        $adminPanel = Filament::getPanel('admin');

        $this->assertTrue($superAdmin->canAccessPanel($superadminPanel));
        $this->assertTrue($superAdmin->canAccessPanel($adminPanel));
        $this->assertCount(2, $superAdmin->getTenants($adminPanel));
        $this->assertTrue($superAdmin->canAccessTenant($alIkhlas));
        $this->assertTrue($superAdmin->canAccessTenant($nonAktif));

        $this->actingAs($superAdmin)
            ->get('/superadmin')
            ->assertOk();

        $this->actingAs($superAdmin)
            ->get('/superadmin/masjids')
            ->assertOk();

        $this->actingAs($superAdmin)
            ->get('/superadmin/masjids/create')
            ->assertOk();

        $this->actingAs($superAdmin)
            ->get("/superadmin/masjids/{$alIkhlas->id}/edit")
            ->assertOk();

        $this->actingAs($superAdmin)
            ->get('http://al-ikhlas.localhost:8000/admin')
            ->assertOk();

        $this->actingAs($superAdmin)
            ->get('http://non-aktif.localhost:8000/admin')
            ->assertOk();

        $this->actingAs($superAdmin);
        Filament::setCurrentPanel($superadminPanel);
        $this->assertFalse(MasjidResource::canDelete($alIkhlas));
        $this->assertFalse(MasjidResource::canDeleteAny());
    }
}
