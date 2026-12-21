<?php

namespace Tests\Feature;

use App\Models\Kawasan;
use App\Models\KegiatanKelompok;
use App\Models\Kelompok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KegiatanKelompokTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_records_a_dated_activity_for_an_existing_group(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $kelompok = Kelompok::create([
            'kawasan_id' => Kawasan::create(['nama_kawasan' => 'SM Bakiriang'])->id,
            'nama_kelompok' => 'Kelompok Terdaftar',
            'latitude' => '-0.9012',
            'longitude' => '119.8701',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('kegiatan-kelompok.index'))
            ->assertOk()
            ->assertSee('name="kelompok_id"', false)
            ->assertSee('value="'.$kelompok->id.'"', false)
            ->assertSee('Kelompok Terdaftar')
            ->assertSee('Pemberian Bantuan')
            ->assertSee('Peningkatan Kapasitas')
            ->assertSee('Monitoring')
            ->assertSee('Evaluasi')
            ->assertDontSee('name="nama_kelompok"', false);
        $document = new \DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $activeLinks = (new \DOMXPath($document))
            ->query('//a[@aria-current="page" and normalize-space(.)="Kegiatan Kelompok"]');
        $this->assertNotFalse($activeLinks);
        $this->assertSame(1, $activeLinks->length);

        $this->post(route('kegiatan-kelompok.store'), [
            'kelompok_id' => $kelompok->id,
            'jenis_kegiatan' => 'Peningkatan Kapasitas',
            'tanggal_kegiatan' => today()->toDateString(),
            'keterangan' => 'Pelatihan pengolahan hasil hutan.',
        ])->assertRedirect(route('kegiatan-kelompok.index'));

        $this->assertDatabaseHas('kegiatan_kelompoks', [
            'kelompok_id' => $kelompok->id,
            'jenis_kegiatan' => 'Peningkatan Kapasitas',
            'keterangan' => 'Pelatihan pengolahan hasil hutan.',
        ]);
        $this->assertSame(
            today()->toDateString(),
            $kelompok->kegiatanKelompoks()->firstOrFail()->tanggal_kegiatan->toDateString(),
        );
        $this->get(route('kegiatan-kelompok.index'))
            ->assertOk()
            ->assertSee('Kegiatan kelompok berhasil disimpan.')
            ->assertSee('Pelatihan pengolahan hasil hutan.');
    }

    public function test_activity_form_rejects_unregistered_groups_and_unlisted_activity_types(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)
            ->from(route('kegiatan-kelompok.index'))
            ->post(route('kegiatan-kelompok.store'), [
                'kelompok_id' => 999999,
                'jenis_kegiatan' => 'Kunjungan',
                'tanggal_kegiatan' => today()->toDateString(),
            ]);

        $response->assertRedirect(route('kegiatan-kelompok.index'))
            ->assertSessionHasErrors(['kelompok_id', 'jenis_kegiatan']);
        $this->assertDatabaseCount('kegiatan_kelompoks', 0);
    }

    public function test_dashboard_recent_groups_only_include_current_year_activities_without_rupiah_values(): void
    {
        $kawasan = Kawasan::create(['nama_kawasan' => 'SM Bakiriang']);
        $aktifTahunIni = Kelompok::create([
            'kawasan_id' => $kawasan->id,
            'nama_kelompok' => 'Kelompok Aktif Tahun Ini',
            'jumlah_bantuan' => 25000000,
        ]);
        $aktifTahunLalu = Kelompok::create([
            'kawasan_id' => $kawasan->id,
            'nama_kelompok' => 'Kelompok Aktif Tahun Lalu',
        ]);
        KegiatanKelompok::create([
            'kelompok_id' => $aktifTahunIni->id,
            'jenis_kegiatan' => 'Pemberian Bantuan',
            'tanggal_kegiatan' => today()->toDateString(),
        ]);
        KegiatanKelompok::create([
            'kelompok_id' => $aktifTahunLalu->id,
            'jenis_kegiatan' => 'Monitoring',
            'tanggal_kegiatan' => today()->subYear()->toDateString(),
        ]);

        $response = $this->get(route('visualisasi'))
            ->assertOk()
            ->assertViewHas('kelompokTerbaru', fn ($kelompoks): bool => $kelompoks
                ->pluck('nama_kelompok')
                ->all() === ['Kelompok Aktif Tahun Ini']);

        $document = new \DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $heading = $xpath->query('//h2[normalize-space(.)="Kelompok Terbaru"]')->item(0);

        $this->assertInstanceOf(\DOMElement::class, $heading);
        $cardText = $heading->parentNode->parentNode->textContent;
        $this->assertStringContainsString('Kelompok Aktif Tahun Ini', $cardText);
        $this->assertStringNotContainsString('Rp', $cardText);
    }

    public function test_admin_records_monthly_group_nte_and_rejects_duplicate_months(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $kelompok = Kelompok::create([
            'kawasan_id' => Kawasan::create(['nama_kawasan' => 'SM Bakiriang'])->id,
            'nama_kelompok' => 'Kelompok NTE Bulanan',
        ]);
        $payload = [
            'bulan' => 4,
            'tahun' => now()->year,
            'nte_langsung' => 125000.50,
            'nte_tidak_langsung' => 75000.25,
        ];

        $this->actingAs($admin)
            ->get(route('kelompok.show', $kelompok))
            ->assertOk()
            ->assertSee('name="nte_langsung"', false)
            ->assertSee('name="nte_tidak_langsung"', false);

        $this->post(route('kelompok.nte-bulanan.store', $kelompok), $payload)
            ->assertRedirect(route('kelompok.show', $kelompok));

        $this->assertDatabaseHas('nte_kelompok_bulanans', [
            'kelompok_id' => $kelompok->id,
            'bulan' => 4,
            'tahun' => now()->year,
            'nte_langsung' => 125000.50,
            'nte_tidak_langsung' => 75000.25,
            'total_nte' => 200000.75,
        ]);
        $this->get(route('kelompok.show', $kelompok))
            ->assertOk()
            ->assertSee('Data NTE bulanan berhasil disimpan.')
            ->assertSee('April')
            ->assertSee('NTE Langsung');

        $this->from(route('kelompok.show', $kelompok))
            ->post(route('kelompok.nte-bulanan.store', $kelompok), $payload)
            ->assertRedirect(route('kelompok.show', $kelompok))
            ->assertSessionHasErrors('bulan');

        $this->assertDatabaseCount('nte_kelompok_bulanans', 1);
    }

    public function test_guests_cannot_add_group_activities_or_monthly_nte(): void
    {
        $kelompok = Kelompok::create([
            'kawasan_id' => Kawasan::create(['nama_kawasan' => 'SM Bakiriang'])->id,
            'nama_kelompok' => 'Kelompok Terlindungi',
        ]);

        $this->post(route('kegiatan-kelompok.store'), [
            'kelompok_id' => $kelompok->id,
            'jenis_kegiatan' => 'Monitoring',
            'tanggal_kegiatan' => today()->toDateString(),
        ])->assertRedirect(route('login'));

        $this->post(route('kelompok.nte-bulanan.store', $kelompok), [
            'bulan' => 1,
            'tahun' => now()->year,
            'nte_langsung' => 10,
            'nte_tidak_langsung' => 5,
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('kegiatan_kelompoks', 0);
        $this->assertDatabaseCount('nte_kelompok_bulanans', 0);
    }
}
