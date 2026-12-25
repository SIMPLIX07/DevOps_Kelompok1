<?php

namespace Tests\Feature;

use App\Models\KategoriLowongan;
use App\Models\Lowongan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KategoriLowonganTest extends TestCase
{
    use RefreshDatabase;

    private const CATEGORY_ENDPOINT = '/admin/kategori-lowongan';

    private array $adminSession;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminSession = ['admin_id' => 'admin'];
    }

    public function test_guest_cannot_store_kategori(): void
    {
        $this->postJson(self::CATEGORY_ENDPOINT, ['nama_kategori' => 'Teknologi Informasi'])
            ->assertRedirect('/admin/login');

        $this->assertDatabaseMissing('kategori_lowongans', [
            'nama_kategori' => 'Teknologi Informasi',
        ]);
    }

    public function test_admin_can_store_valid_kategori(): void
    {
        $this->adminRequest()
            ->postJson(self::CATEGORY_ENDPOINT, ['nama_kategori' => 'Teknologi Informasi'])
            ->assertCreated()
            ->assertJsonPath('data.nama_kategori', 'Teknologi Informasi');

        $this->assertDatabaseHas('kategori_lowongans', [
            'nama_kategori' => 'Teknologi Informasi',
        ]);
    }

    public function test_store_kategori_fails_when_name_is_empty_or_too_long(): void
    {
        foreach (['', str_repeat('a', 256)] as $name) {
            $this->adminRequest()
                ->postJson(self::CATEGORY_ENDPOINT, ['nama_kategori' => $name])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('nama_kategori');
        }

        $this->assertDatabaseCount('kategori_lowongans', 0);
    }

    public function test_store_kategori_fails_when_name_already_exists(): void
    {
        $this->createCategory('Desain Grafis');

        $this->adminRequest()
            ->postJson(self::CATEGORY_ENDPOINT, ['nama_kategori' => 'Desain Grafis'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nama_kategori');

        $this->assertDatabaseCount('kategori_lowongans', 1);
    }

    public function test_guest_cannot_update_kategori(): void
    {
        $kategori = $this->createCategory('Marketing');

        $this->putJson(self::CATEGORY_ENDPOINT . '/' . $kategori->id, [
            'nama_kategori' => 'Pemasaran',
        ])->assertRedirect('/admin/login');

        $this->assertDatabaseHas('kategori_lowongans', [
            'id' => $kategori->id,
            'nama_kategori' => 'Marketing',
        ]);
    }

    public function test_admin_can_update_kategori_successfully(): void
    {
        $kategori = $this->createCategory('Marketing');
        $this->createLowongan('Marketing');

        $this->adminRequest()
            ->putJson(self::CATEGORY_ENDPOINT . '/' . $kategori->id, [
                'nama_kategori' => 'Pemasaran',
            ])
            ->assertOk()
            ->assertJsonPath('data.nama_kategori', 'Pemasaran');

        $this->assertDatabaseHas('kategori_lowongans', [
            'id' => $kategori->id,
            'nama_kategori' => 'Pemasaran',
        ]);
        $this->assertDatabaseHas('lowongans', [
            'kategori_pekerjaan' => 'Pemasaran',
        ]);
        $this->assertDatabaseMissing('lowongans', [
            'kategori_pekerjaan' => 'Marketing',
        ]);
    }

    public function test_update_kategori_fails_when_id_not_found(): void
    {
        $this->adminRequest()
            ->putJson(self::CATEGORY_ENDPOINT . '/99999', [
                'nama_kategori' => 'Pemasaran',
            ])
            ->assertNotFound();
    }

    public function test_update_kategori_fails_when_name_duplicates_other_kategori(): void
    {
        $this->createCategory('Marketing');
        $finance = $this->createCategory('Finance');

        $this->adminRequest()
            ->putJson(self::CATEGORY_ENDPOINT . '/' . $finance->id, [
                'nama_kategori' => 'Marketing',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nama_kategori');

        $this->assertDatabaseHas('kategori_lowongans', [
            'id' => $finance->id,
            'nama_kategori' => 'Finance',
        ]);
    }

    public function test_guest_cannot_delete_kategori(): void
    {
        $kategori = $this->createCategory('Marketing');

        $this->deleteJson(self::CATEGORY_ENDPOINT . '/' . $kategori->id)
            ->assertRedirect('/admin/login');

        $this->assertDatabaseHas('kategori_lowongans', [
            'id' => $kategori->id,
            'nama_kategori' => 'Marketing',
        ]);
    }

    public function test_admin_can_delete_unused_kategori(): void
    {
        $kategori = $this->createCategory('Marketing');

        $this->adminRequest()
            ->deleteJson(self::CATEGORY_ENDPOINT . '/' . $kategori->id)
            ->assertOk();

        $this->assertDatabaseMissing('kategori_lowongans', [
            'id' => $kategori->id,
        ]);
    }

    public function test_delete_kategori_fails_when_id_not_found(): void
    {
        $this->adminRequest()
            ->deleteJson(self::CATEGORY_ENDPOINT . '/99999')
            ->assertNotFound();
    }

    public function test_delete_kategori_fails_when_used_by_lowongan(): void
    {
        $kategori = $this->createCategory('Marketing');
        $this->createLowongan('Marketing');

        $this->adminRequest()
            ->deleteJson(self::CATEGORY_ENDPOINT . '/' . $kategori->id)
            ->assertStatus(409);

        $this->assertDatabaseHas('kategori_lowongans', [
            'id' => $kategori->id,
            'nama_kategori' => 'Marketing',
        ]);
    }

    private function adminRequest(): self
    {
        return $this->withSession($this->adminSession);
    }

    private function createCategory(string $name): KategoriLowongan
    {
        return KategoriLowongan::create(['nama_kategori' => $name]);
    }

    private function createLowongan(string $category): Lowongan
    {
        return Lowongan::create([
            'perusahaan_id' => 1,
            'kategori_pekerjaan' => $category,
            'posisi_pekerjaan' => 'Staff',
            'jenis_pekerjaan' => 'Penuh Waktu',
            'gaji' => '10000000',
            'deskripsi_singkat' => 'Deskripsi singkat',
            'deskripsi_pekerjaan' => 'Deskripsi pekerjaan',
            'syarat' => 'Persyaratan',
            'provinsi' => 'DKI Jakarta',
            'kabupaten' => 'Jakarta Selatan',
            'kecamatan' => 'Kebayoran Baru',
            'alamat_lengkap' => 'Jl. Contoh No. 1',
            'tanggal_mulai' => '2026-12-23',
            'tanggal_berakhir' => '2027-01-23',
        ]);
    }
}
