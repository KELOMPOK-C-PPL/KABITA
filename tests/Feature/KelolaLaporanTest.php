<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\LaporanStatusLog;
use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KelolaLaporanTest extends TestCase
{
    use DatabaseMigrations;

    protected User $admin;
    protected User $dinas;
    protected User $warga;
    protected Kategori $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name'      => 'Admin Sprint 1',
            'email'     => 'admin_sprint1@kabita.id',
            'password'  => bcrypt('password'),
            'role'      => 'admin',
            'is_active' => true,
        ]);

        $this->dinas = User::create([
            'name'      => 'Petugas Dinas PU',
            'email'     => 'dinas_pu@kabita.id',
            'password'  => bcrypt('password'),
            'role'      => 'dinas',
            'instansi'  => 'Dinas Pekerjaan Umum',
            'is_active' => true,
        ]);

        $this->warga = User::create([
            'name'      => 'Warga Terdaftar',
            'email'     => 'warga_sprint1@kabita.id',
            'password'  => bcrypt('password'),
            'role'      => 'warga',
            'is_active' => true,
        ]);

        $this->kategori = Kategori::create([
            'nama_kategori' => 'Jalan Rusak',
            'ikon'          => '🛣️',
            'warna'         => '#0052CC',
            'slug'          => 'jalan-rusak',
            'dinas_terkait' => 'Dinas Pekerjaan Umum',
        ]);
    }

    public function test_guest_dapat_membuka_halaman_lapor_tanpa_login(): void
    {
        $response = $this->get(route('guest.laporan.create'));

        $response->assertStatus(200);
        $response->assertSee('Laporkan Masalah Wilayah');
    }

    public function test_guest_dapat_mengirim_laporan_tanpa_login_dan_melihat_konfirmasi_tiket(): void
    {
        Storage::fake('public');

        $response = $this->post(route('guest.laporan.store'), [
            'kategori_id'       => $this->kategori->id,
            'judul'             => 'Jalan Berlubang di Soreang',
            'deskripsi'         => 'Lubang cukup dalam di tengah jalan raya dekat pasar.',
            'wilayah'           => 'Soreang',
            'alamat_detail'     => 'Depan Pasar Soreang',
            'latitude'          => -7.0225,
            'longitude'         => 107.5198,
            'tingkat_keparahan' => 'tinggi',
            'nama_pelapor'      => 'Budi Tamu',
            'kontak_pelapor'    => '081234567890',
            'foto'              => UploadedFile::fake()->createWithContent('bukti.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')),
        ]);

        $laporan = Laporan::first();
        $this->assertNotNull($laporan);
        $this->assertNull($laporan->user_id);
        $this->assertTrue($laporan->isGuestReport());
        $this->assertMatchesRegularExpression('/^KBT-\d{4}[A-Z0-9]{4}$/', $laporan->kode_tiket);
        $this->assertSame('Budi Tamu', $laporan->nama_pelapor_display);
        $this->assertSame('Depan Pasar Soreang', $laporan->alamat_detail);

        $response->assertRedirect(route('guest.laporan.konfirmasi', $laporan->kode_tiket));

        $konfirmasiResponse = $this->get(route('guest.laporan.konfirmasi', $laporan->kode_tiket));
        $konfirmasiResponse->assertStatus(200);
        $konfirmasiResponse->assertSee($laporan->kode_tiket);
        $konfirmasiResponse->assertSee('Jalan Berlubang di Soreang');
    }

    public function test_warga_store_dan_store_cepat_menghasilkan_kode_tiket_dan_alamat_detail(): void
    {
        Storage::fake('public');

        $this->actingAs($this->warga);

        $this->post(route('warga.laporan.store'), [
            'judul'             => 'Drainase Tersumbat',
            'kategori_id'       => $this->kategori->id,
            'wilayah'           => 'Bojongsoang',
            'alamat_detail'     => 'Gg. Melati No. 5',
            'latitude'          => -6.9742,
            'longitude'         => 107.6381,
            'deskripsi'         => 'Saluran air mampet menyebabkan genangan saat hujan deras.',
            'tingkat_keparahan' => 'sedang',
            'foto'              => UploadedFile::fake()->createWithContent('bukti.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')),
        ])->assertRedirect(route('warga.laporan.index'));

        $this->post(route('warga.laporan.store-cepat'), [
            'kategori_id'   => $this->kategori->id,
            'wilayah'       => 'Dayeuhkolot',
            'alamat_detail' => 'Simpang Tiga Dayeuhkolot',
            'latitude'      => -6.9881,
            'longitude'     => 107.6285,
            'deskripsi'     => 'Lampu jalan padam total sejak kemarin malam.',
                               'foto'          => UploadedFile::fake()->createWithContent('bukti.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')),
        ])->assertRedirect(route('warga.laporan.index'));

        $laporans = Laporan::all();
        $this->assertCount(2, $laporans);
        foreach ($laporans as $laporan) {
            $this->assertMatchesRegularExpression('/^KBT-\d{4}[A-Z0-9]{4}$/', $laporan->kode_tiket);
            $this->assertNotEmpty($laporan->alamat_detail);
        }
    }

    public function test_warga_dapat_mengunggah_foto_bukti_laporan(): void
    {
        Storage::fake('public');
        $png1x1 = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        $this->actingAs($this->warga)
            ->post(route('warga.laporan.store'), [
                'judul'             => 'Jalan Rusak dengan Dokumentasi',
                'kategori_id'       => $this->kategori->id,
                'wilayah'           => 'Baleendah',
                'alamat_detail'     => 'Depan kantor desa',
                'latitude'          => -7.02,
                'longitude'         => 107.60,
                'deskripsi'         => 'Foto menunjukkan kondisi jalan rusak yang perlu segera ditangani.',
                'tingkat_keparahan' => 'tinggi',
                'foto'              => UploadedFile::fake()->createWithContent('bukti-jalan.png', $png1x1),
            ])
            ->assertRedirect(route('warga.laporan.index'));

        $laporan = Laporan::where('judul', 'Jalan Rusak dengan Dokumentasi')->firstOrFail();

        $this->assertNotNull($laporan->foto);
        Storage::disk('public')->assertExists($laporan->foto);
        $this->actingAs($this->warga)
            ->get(route('warga.laporan.show', $laporan))
            ->assertOk()
            ->assertSee('Foto Laporan');
    }

    public function test_warga_mendapat_pesan_validasi_saat_dokumentasi_bukan_gambar(): void
    {
        $this->actingAs($this->warga)
            ->post(route('warga.laporan.store'), [
                'judul'             => 'Dokumentasi Format Tidak Sesuai',
                'kategori_id'       => $this->kategori->id,
                'wilayah'           => 'Baleendah',
                'latitude'          => -7.02,
                'longitude'         => 107.60,
                'deskripsi'         => 'Dokumentasi dengan format yang tidak sesuai harus ditolak sistem.',
                'tingkat_keparahan' => 'sedang',
                'foto'              => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('foto');

        $this->assertDatabaseCount('laporans', 0);
    }

    public function test_warga_dapat_memverifikasi_wilayah_sebelum_membuka_form_laporan(): void
    {
        Http::fake([
            'https://nominatim.openstreetmap.org/reverse*' => Http::response([
                'address' => [
                    'suburb'   => 'Soreang',
                    'district' => 'Soreang',
                    'city'     => 'Kabupaten Bandung',
                ],
            ], 200),
        ]);

        $this->actingAs($this->warga);

        $this->get(route('warga.laporan.create'))
            ->assertOk()
            ->assertSee('form-laporan');

        $this->get(route('warga.laporan.cek-wilayah', [
            'wilayah' => 'Soreang',
            'lat'     => -7.02,
            'lng'     => 107.52,
        ]))
            ->assertOk()
            ->assertJson([
                'valid'            => true,
                'status'           => 'valid',
                'detected_wilayah' => 'Soreang',
            ]);

        $this->get(route('warga.laporan.cek-wilayah', [
            'wilayah' => 'Bojongsoang',
            'lat'     => -7.02,
            'lng'     => 107.52,
        ]))
            ->assertOk()
            ->assertJson([
                'valid'            => false,
                'status'           => 'mismatch',
                'detected_wilayah' => 'Soreang',
            ])
            ->assertJsonPath('message', 'Titik peta terdeteksi di Soreang, bukan Kecamatan Bojongsoang. Silakan sesuaikan pilihan wilayah atau pindahkan titik peta.');
    }

    public function test_admin_dan_dinas_dapat_melihat_dan_mencari_laporan_guest_maupun_warga(): void
    {
        $guestLaporan = Laporan::create([
            'kode_tiket'        => 'KBT-2026ABCD',
            'user_id'           => null,
            'nama_pelapor'      => 'Siti Tamu',
            'kontak_pelapor'    => '08987654321',
            'kategori_id'       => $this->kategori->id,
            'judul'             => 'Trotoar Rusak',
            'latitude'          => -6.9175,
            'longitude'         => 107.6191,
            'wilayah'           => 'Cileunyi',
            'deskripsi'         => 'Trotoar ambles di dekat terminal.',
            'tingkat_keparahan' => 'sedang',
            'status'            => 'pending',
        ]);

        $wargaLaporan = Laporan::create([
            'kode_tiket'        => 'KBT-2026WXYZ',
            'user_id'           => $this->warga->id,
            'kategori_id'       => $this->kategori->id,
            'judul'             => 'Aspal Retak',
            'latitude'          => -6.9175,
            'longitude'         => 107.6191,
            'wilayah'           => 'Baleendah',
            'deskripsi'         => 'Aspal retak cukup panjang.',
            'tingkat_keparahan' => 'rendah',
            'status'            => 'pending',
        ]);

        // Policy view mengizinkan dinas
        $this->assertTrue($this->dinas->can('view', $guestLaporan));

        // Pencarian berdasarkan kode_tiket
        $resSearch = $this->actingAs($this->dinas)->get(route('admin.laporan.index', ['q' => 'KBT-2026ABCD']));
        $resSearch->assertStatus(200);
        $resSearch->assertSee('KBT-2026ABCD');
        $resSearch->assertSee('Siti Tamu');
        $resSearch->assertDontSee('KBT-2026WXYZ');

        // Filter tipe pelapor tamu
        $resTamu = $this->actingAs($this->admin)->get(route('admin.laporan.index', ['tipe_pelapor' => 'tamu']));
        $resTamu->assertStatus(200);
        $resTamu->assertSee('KBT-2026ABCD');
        $resTamu->assertDontSee('KBT-2026WXYZ');

        // Detail laporan guest bisa dibuka dinas tanpa error user null
        $this->actingAs($this->dinas)
            ->get(route('admin.laporan.show', $guestLaporan))
            ->assertStatus(200)
            ->assertSee('Siti Tamu');
    }

    public function test_admin_approve_dan_reject_laporan_guest_tidak_error_notifikasi_dan_reject_wajib_alasan(): void
    {
        $guestLaporan1 = Laporan::create([
            'kode_tiket'        => 'KBT-2026GST1',
            'user_id'           => null,
            'nama_pelapor'      => 'Tamu Satu',
            'kategori_id'       => $this->kategori->id,
            'judul'             => 'Laporan Tamu 1',
            'latitude'          => -6.9175,
            'longitude'         => 107.6191,
            'wilayah'           => 'Soreang',
            'deskripsi'         => 'Laporan dari guest untuk approve.',
            'tingkat_keparahan' => 'sedang',
            'status'            => 'pending',
        ]);

        $guestLaporan2 = Laporan::create([
            'kode_tiket'        => 'KBT-2026GST2',
            'user_id'           => null,
            'nama_pelapor'      => 'Tamu Dua',
            'kategori_id'       => $this->kategori->id,
            'judul'             => 'Laporan Tamu 2',
            'latitude'          => -6.9175,
            'longitude'         => 107.6191,
            'wilayah'           => 'Soreang',
            'deskripsi'         => 'Laporan dari guest untuk reject.',
            'tingkat_keparahan' => 'rendah',
            'status'            => 'pending',
        ]);

        $this->actingAs($this->admin);

        // Approve guest report -> sukses tanpa error Notifikasi user_id null
        $this->post(route('admin.laporan.approve', $guestLaporan1))
            ->assertRedirect(route('admin.antrian'));

        $this->assertSame('diverifikasi', $guestLaporan1->fresh()->status);
        $this->assertDatabaseCount('notifikasis', 0);

        // Reject tanpa tindak_lanjut -> gagal validasi
        $this->post(route('admin.laporan.reject', $guestLaporan2), [])
            ->assertSessionHasErrors('tindak_lanjut');

        // Reject dengan tindak_lanjut -> sukses tanpa error Notifikasi user_id null
        $this->post(route('admin.laporan.reject', $guestLaporan2), [
            'tindak_lanjut' => 'Laporan duplikat dengan tiket sebelumnya.',
        ])->assertRedirect(route('admin.antrian'));

        $guestLaporan2->refresh();
        $this->assertSame('ditolak', $guestLaporan2->status);
        $this->assertSame('Laporan duplikat dengan tiket sebelumnya.', $guestLaporan2->tindak_lanjut);
        $this->assertDatabaseCount('notifikasis', 0);

        // Reject laporan warga terdaftar -> tetap mengirim Notifikasi
        $wargaLaporan = Laporan::create([
            'kode_tiket'        => 'KBT-2026WRG1',
            'user_id'           => $this->warga->id,
            'kategori_id'       => $this->kategori->id,
            'judul'             => 'Laporan Warga 1',
            'latitude'          => -6.9175,
            'longitude'         => 107.6191,
            'wilayah'           => 'Soreang',
            'deskripsi'         => 'Laporan dari warga untuk reject.',
            'tingkat_keparahan' => 'rendah',
            'status'            => 'pending',
        ]);

        $this->post(route('admin.laporan.reject', $wargaLaporan), [
            'tindak_lanjut' => 'Lokasi tidak dapat ditemukan di peta.',
        ])->assertRedirect(route('admin.antrian'));

        $this->assertSame(1, Notifikasi::where('user_id', $this->warga->id)->count());
    }

    public function test_penolakan_memvalidasi_batas_alasan_dan_tidak_mengubah_laporan_saat_gagal(): void
    {
        $laporan = Laporan::create([
            'kode_tiket' => 'KBT-2026REJ1', 'user_id' => $this->warga->id,
            'kategori_id' => $this->kategori->id, 'judul' => 'Laporan untuk uji alasan',
            'latitude' => -6.9175, 'longitude' => 107.6191, 'wilayah' => 'Soreang',
            'deskripsi' => 'Deskripsi laporan yang cukup panjang untuk pengujian.',
            'tingkat_keparahan' => 'sedang', 'status' => 'pending',
        ]);

        $this->actingAs($this->admin);

        $this->post(route('admin.laporan.reject', $laporan), ['tindak_lanjut' => 'tidak'])
            ->assertSessionHasErrors('tindak_lanjut');
        $this->post(route('admin.laporan.reject', $laporan), ['tindak_lanjut' => str_repeat('a', 1001)])
            ->assertSessionHasErrors('tindak_lanjut');

        $this->assertSame('pending', $laporan->fresh()->status);
        $this->assertDatabaseCount('laporan_status_logs', 0);
        $this->assertDatabaseCount('verifikasis', 0);
        $this->assertDatabaseCount('notifikasis', 0);

        $alasan = 'Lokasi tidak jelas dan perlu dilengkapi.';
        $this->post(route('admin.laporan.reject', $laporan), ['tindak_lanjut' => $alasan])
            ->assertRedirect(route('admin.antrian'));

        $this->assertDatabaseHas('laporan_status_logs', [
            'laporan_id' => $laporan->id, 'changed_by' => $this->admin->id,
            'status_dari' => 'pending', 'status_ke' => 'ditolak', 'catatan' => $alasan,
        ]);
        $this->assertDatabaseHas('verifikasis', [
            'laporan_id' => $laporan->id, 'status' => 'ditolak', 'alasan_penolakan' => $alasan,
        ]);
        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $this->warga->id, 'laporan_id' => $laporan->id,
        ]);
    }

    public function test_laporan_yang_sudah_diproses_tidak_dapat_diverifikasi_atau_ditolak_ulang(): void
    {
        $laporan = Laporan::create([
            'kode_tiket' => 'KBT-2026REJ2', 'user_id' => $this->warga->id,
            'kategori_id' => $this->kategori->id, 'judul' => 'Laporan sudah terverifikasi',
            'latitude' => -6.9175, 'longitude' => 107.6191, 'wilayah' => 'Soreang',
            'deskripsi' => 'Deskripsi laporan yang cukup panjang untuk pengujian.',
            'tingkat_keparahan' => 'sedang', 'status' => 'diverifikasi',
        ]);
        LaporanStatusLog::create([
            'laporan_id' => $laporan->id, 'changed_by' => $this->admin->id,
            'status_dari' => 'pending', 'status_ke' => 'diverifikasi', 'catatan' => 'Sudah diperiksa.',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.laporan.approve', $laporan))->assertRedirect();
        $this->post(route('admin.laporan.reject', $laporan), ['tindak_lanjut' => 'Alasan penolakan valid.'])
            ->assertRedirect();

        $this->assertSame('diverifikasi', $laporan->fresh()->status);
        $this->assertDatabaseCount('laporan_status_logs', 1);
        $this->assertDatabaseCount('verifikasis', 0);
        $this->assertDatabaseCount('notifikasis', 0);
    }

    public function test_dinas_dapat_verifikasi_dan_tolak_laporan_instansinya_serta_dibatasi_lintas_instansi(): void
    {
        $kategoriLain = Kategori::create([
            'nama_kategori' => 'Sampah Menumpuk',
            'ikon'          => '🗑️',
            'warna'         => '#10B981',
            'slug'          => 'sampah-menumpuk',
            'dinas_terkait' => 'Dinas Lingkungan Hidup',
        ]);

        $laporanPu = Laporan::create([
            'kode_tiket'        => 'KBT-2026PU01',
            'user_id'           => null,
            'nama_pelapor'      => 'Tamu PU',
            'kategori_id'       => $this->kategori->id,
            'judul'             => 'Jembatan Retak',
            'latitude'          => -6.9175,
            'longitude'         => 107.6191,
            'wilayah'           => 'Soreang',
            'deskripsi'         => 'Jembatan mengalami retak di bagian penyangga.',
            'tingkat_keparahan' => 'tinggi',
            'status'            => 'pending',
        ]);

        $laporanLuar = Laporan::create([
            'kode_tiket'        => 'KBT-2026DLH1',
            'user_id'           => $this->warga->id,
            'kategori_id'       => $kategoriLain->id,
            'judul'             => 'TPS Penuh',
            'latitude'          => -6.9175,
            'longitude'         => 107.6191,
            'wilayah'           => 'Soreang',
            'deskripsi'         => 'Sampah menumpuk belum diangkut.',
            'tingkat_keparahan' => 'sedang',
            'status'            => 'pending',
        ]);

        $this->actingAs($this->dinas);

        // Dinas PU bisa approve laporan instansinya
        $this->post(route('admin.laporan.approve', $laporanPu))
            ->assertRedirect(route('admin.antrian'));
        $this->assertSame('diverifikasi', $laporanPu->fresh()->status);

        // Dinas PU ditolak (403) saat mencoba memproses laporan Dinas Lingkungan Hidup
        $this->post(route('admin.laporan.approve', $laporanLuar))->assertStatus(403);
        $this->post(route('admin.laporan.reject', $laporanLuar), [
            'tindak_lanjut' => 'Bukan wewenang kami.',
        ])->assertStatus(403);
    }

    public function test_riwayat_perubahan_status_tercatat_otomatis_dan_tampil_di_detail_admin_dan_warga(): void
    {
        Storage::fake('public');

        // 1. Warga membuat laporan -> tercatat log awal pending
        $this->actingAs($this->warga)->post(route('warga.laporan.store'), [
            'judul'             => 'Lampu Jalan Mati',
            'kategori_id'       => $this->kategori->id,
            'wilayah'           => 'Bojongsoang',
            'latitude'          => -6.9742,
            'longitude'         => 107.6381,
            'deskripsi'         => 'Lampu penerangan jalan padam selama tiga hari berturut-turut.',
            'tingkat_keparahan' => 'sedang',
            'foto'              => UploadedFile::fake()->createWithContent('bukti.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')),
        ])->assertRedirect(route('warga.laporan.index'));

        $laporan = Laporan::where('judul', 'Lampu Jalan Mati')->firstOrFail();
        $this->assertDatabaseHas('laporan_status_logs', [
            'laporan_id'  => $laporan->id,
            'status_dari' => null,
            'status_ke'   => 'pending',
            'catatan'     => 'Laporan diterima sistem',
        ]);

        // 2. Admin approve -> log diverifikasi
        $this->actingAs($this->admin)->post(route('admin.laporan.approve', $laporan))
            ->assertRedirect(route('admin.antrian'));

        // 3. Dinas update status ke diproses -> log diproses
        $this->actingAs($this->dinas)->put(route('admin.laporan.update-status', $laporan), [
            'status'        => 'diproses',
            'tindak_lanjut' => 'Tim teknisi sedang menuju lokasi perbaikan.',
        ])->assertRedirect(route('admin.antrian'));

        // 4. Dinas update status ke selesai dengan foto penyelesaian -> log selesai
        $png1x1 = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $this->actingAs($this->dinas)->put(route('admin.laporan.update-status', $laporan), [
            'status'            => 'selesai',
            'tindak_lanjut'     => 'Lampu jalan sudah diganti dan menyala normal.',
            'foto_penyelesaian' => UploadedFile::fake()->createWithContent('bukti-selesai.png', $png1x1),
        ])->assertRedirect(route('admin.antrian'));

        $laporan->refresh();
        $this->assertSame('selesai', $laporan->status);
        $this->assertNotNull($laporan->foto_penyelesaian);
        Storage::disk('public')->assertExists($laporan->foto_penyelesaian);

        $logs = LaporanStatusLog::where('laporan_id', $laporan->id)->orderBy('id')->get();
        $this->assertCount(4, $logs);
        $this->assertSame(['pending', 'diverifikasi', 'diproses', 'selesai'], $logs->pluck('status_ke')->all());
        $this->assertSame([null, 'pending', 'diverifikasi', 'diproses'], $logs->pluck('status_dari')->all());
        $this->assertSame([
            $this->warga->id, $this->admin->id, $this->dinas->id, $this->dinas->id,
        ], $logs->pluck('changed_by')->all());

        // 5. Tampil di detail Admin/Dinas dan detail Warga
        $this->actingAs($this->admin)
            ->get(route('admin.laporan.show', $laporan))
            ->assertOk()
            ->assertSee('Riwayat Perubahan Status')
            ->assertSee('Admin Sprint 1')
            ->assertSee('Petugas Dinas PU')
            ->assertSee('Tim teknisi sedang menuju lokasi perbaikan.')
            ->assertSee('Lampu jalan sudah diganti dan menyala normal.');

        $this->actingAs($this->warga)
            ->get(route('warga.laporan.show', $laporan))
            ->assertOk()
            ->assertSee('Riwayat Perubahan Status')
            ->assertSee('Lampu jalan sudah diganti dan menyala normal.');
    }

    public function test_warga_hanya_dapat_melihat_riwayat_laporan_miliknya(): void
    {
        $laporanWargaLain = Laporan::create([
            'kode_tiket' => 'KBT-2026OTH1', 'user_id' => $this->dinas->id,
            'kategori_id' => $this->kategori->id, 'judul' => 'Laporan privat warga lain',
            'latitude' => -6.9175, 'longitude' => 107.6191, 'wilayah' => 'Soreang',
            'deskripsi' => 'Deskripsi laporan privat yang cukup panjang.',
            'tingkat_keparahan' => 'sedang', 'status' => 'ditolak',
        ]);
        LaporanStatusLog::create([
            'laporan_id' => $laporanWargaLain->id, 'changed_by' => $this->admin->id,
            'status_dari' => 'pending', 'status_ke' => 'ditolak', 'catatan' => 'Catatan yang bersifat privat.',
        ]);

        $this->actingAs($this->warga)
            ->get(route('warga.laporan.show', $laporanWargaLain))
            ->assertForbidden();
    }

    public function test_publik_dapat_melacak_tiket_dan_kontak_pelapor_tidak_terekspos(): void
    {
        Laporan::create([
            'kode_tiket'        => 'KBT-2026TRK1',
            'user_id'           => null,
            'nama_pelapor'      => 'Rina Tamu',
            'kontak_pelapor'    => '081299998888',
            'kategori_id'       => $this->kategori->id,
            'judul'             => 'Pipa Air Bocor',
            'latitude'          => -6.9175,
            'longitude'         => 107.6191,
            'wilayah'           => 'Soreang',
            'deskripsi'         => 'Pipa air bersih bocor di pinggir jalan utama.',
            'tingkat_keparahan' => 'sedang',
            'status'            => 'diverifikasi',
            'tindak_lanjut'     => 'Diteruskan ke petugas teknis.',
        ]);

        // Halaman form /lacak dapat dibuka
        $this->get(route('guest.laporan.lacak'))
            ->assertOk()
            ->assertSee('Lacak Status Laporan');

        // Query ?kode= mengarahkan ke hasil lacak
        $this->get(route('guest.laporan.lacak', ['kode' => 'kbt-2026trk1']))
            ->assertRedirect(route('guest.laporan.lacak.hasil', 'KBT-2026TRK1'));

        // Halaman hasil lacak menampilkan status & tindak lanjut, tanpa kontak_pelapor
        $this->get(route('guest.laporan.lacak.hasil', 'KBT-2026TRK1'))
            ->assertOk()
            ->assertSee('KBT-2026TRK1')
            ->assertSee('Pipa Air Bocor')
            ->assertSee('Terverifikasi')
            ->assertSee('Diteruskan ke petugas teknis.')
            ->assertDontSee('081299998888');

        // Kode tidak ditemukan mengembalikan error
        $this->get(route('guest.laporan.lacak.hasil', 'KBT-9999XXXX'))
            ->assertRedirect(route('guest.laporan.lacak'))
            ->assertSessionHas('error');
    }

    public function test_admin_dapat_memfilter_inbox_berdasarkan_tipe_pelapor_warga(): void
    {
        Laporan::create([
            'kode_tiket'        => 'KBT-2026INB1',
            'user_id'           => $this->warga->id,
            'kategori_id'       => $this->kategori->id,
            'judul'             => 'Laporan Inbox Warga',
            'latitude'          => -6.9175,
            'longitude'         => 107.6191,
            'wilayah'           => 'Soreang',
            'deskripsi'         => 'Deskripsi laporan warga untuk filter tipe pelapor.',
            'tingkat_keparahan' => 'sedang',
            'status'            => Laporan::STATUS_PENDING,
        ]);

        Laporan::create([
            'kode_tiket'        => 'KBT-2026INB2',
            'user_id'           => null,
            'nama_pelapor'      => 'Tamu Inbox',
            'kategori_id'       => $this->kategori->id,
            'judul'             => 'Laporan Inbox Tamu',
            'latitude'          => -6.9175,
            'longitude'         => 107.6191,
            'wilayah'           => 'Soreang',
            'deskripsi'         => 'Deskripsi laporan tamu untuk filter tipe pelapor.',
            'tingkat_keparahan' => 'rendah',
            'status'            => Laporan::STATUS_PENDING,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.laporan.index', ['tipe_pelapor' => 'warga']))
            ->assertOk()
            ->assertSee('Laporan Inbox Warga')
            ->assertDontSee('Laporan Inbox Tamu');
    }

    public function test_riwayat_status_diurutkan_dari_yang_terbaru(): void
    {
        $laporan = Laporan::create([
            'kode_tiket'        => 'KBT-2026ORD1',
            'user_id'           => $this->warga->id,
            'kategori_id'       => $this->kategori->id,
            'judul'             => 'Laporan Urutan Log',
            'latitude'          => -6.9175,
            'longitude'         => 107.6191,
            'wilayah'           => 'Soreang',
            'deskripsi'         => 'Menguji urutan log riwayat perubahan status terbaru.',
            'tingkat_keparahan' => 'sedang',
            'status'            => Laporan::STATUS_PENDING,
        ]);

        LaporanStatusLog::create([
            'laporan_id'  => $laporan->id,
            'changed_by'  => $this->warga->id,
            'status_dari' => null,
            'status_ke'   => Laporan::STATUS_PENDING,
            'catatan'     => 'Log pertama',
        ]);

        LaporanStatusLog::create([
            'laporan_id'  => $laporan->id,
            'changed_by'  => $this->admin->id,
            'status_dari' => Laporan::STATUS_PENDING,
            'status_ke'   => Laporan::STATUS_DIVERIFIKASI,
            'catatan'     => 'Log kedua terbaru',
        ]);

        $urutanStatus = $laporan->statusLogs()->pluck('status_ke')->all();

        $this->assertSame([Laporan::STATUS_DIVERIFIKASI, Laporan::STATUS_PENDING], $urutanStatus);
    }
}
