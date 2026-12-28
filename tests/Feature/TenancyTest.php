<?php

namespace Tests\Feature;

use App\Models\Masjid;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_member_can_access_masjid_tenant_admin(): void
    {
        $masjid = Masjid::create([
            'nama' => 'Masjid Al-Ikhlas',
            'slug' => 'al-ikhlas',
            'nomor_sk_upz' => null,
            'aktif' => true,
        ]);

        $member = User::factory()->create();
        $masjid->users()->attach($member);

        $panel = Filament::getPanel('admin');

        $this->assertTrue($member->canAccessPanel($panel));
        $this->assertTrue($member->canAccessTenant($masjid));
        $this->assertSame('Masjid Al-Ikhlas', $masjid->getFilamentName());

        $this->actingAs($member)
            ->get('http://al-ikhlas.localhost:8000/admin')
            ->assertOk();
    }

    public function test_non_member_is_rejected_from_masjid_tenant_admin(): void
    {
        $alIkhlas = Masjid::create([
            'nama' => 'Masjid Al-Ikhlas',
            'slug' => 'al-ikhlas',
            'aktif' => true,
        ]);

        $masjidLain = Masjid::create([
            'nama' => 'Masjid Al-Falah',
            'slug' => 'al-falah',
            'aktif' => true,
        ]);

        $userTanpaMasjid = User::factory()->create();
        $anggotaMasjidLain = User::factory()->create();
        $masjidLain->users()->attach($anggotaMasjidLain);

        $panel = Filament::getPanel('admin');

        $this->assertFalse($userTanpaMasjid->canAccessPanel($panel));
        $this->assertFalse($userTanpaMasjid->canAccessTenant($alIkhlas));
        $this->assertFalse($anggotaMasjidLain->canAccessTenant($alIkhlas));

        $this->actingAs($userTanpaMasjid)
            ->get('http://al-ikhlas.localhost:8000/admin')
            ->assertForbidden();

        $this->actingAs($anggotaMasjidLain)
            ->get('http://al-ikhlas.localhost:8000/admin')
            ->assertNotFound();
    }

    public function test_inactive_masjid_cannot_be_accessed_by_its_member(): void
    {
        $masjidNonAktif = Masjid::create([
            'nama' => 'Masjid Nonaktif',
            'slug' => 'non-aktif',
            'aktif' => false,
        ]);

        $member = User::factory()->create();
        $masjidNonAktif->users()->attach($member);

        $panel = Filament::getPanel('admin');

        $this->assertFalse($member->canAccessPanel($panel));
        $this->assertFalse($member->canAccessTenant($masjidNonAktif));
        $this->assertCount(0, $member->getTenants($panel));

        $this->actingAs($member)
            ->get('http://non-aktif.localhost:8000/admin')
            ->assertForbidden();
    }
}
