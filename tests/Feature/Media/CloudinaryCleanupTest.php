<?php

declare(strict_types=1);

use App\Actions\Hpp\SaveMenuRecipeAction;
use App\Enums\MenuCategory;
use App\Livewire\Pos\CashierTerminal;
use App\Livewire\Staff\StaffManager;
use App\Models\Menu;
use App\Models\RawMaterial;
use App\Models\User;
use App\Services\Media\CloudinaryService;
use App\Services\Media\CloudinaryUrl;
use App\Services\Media\Contracts\MediaServiceInterface;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\Fakes\FakeMediaService;

beforeEach(function (): void {
    $this->media = new FakeMediaService;
    $this->app->instance(MediaServiceInterface::class, $this->media);
});

describe('CloudinaryUrl::publicId', function (): void {
    it('mengekstrak public id dari berbagai bentuk URL', function (?string $url, ?string $expected): void {
        expect(CloudinaryUrl::publicId($url))->toBe($expected);
    })->with([
        'dengan versi' => ['https://res.cloudinary.com/demo/image/upload/v1234567890/tata-kula/avatars/budi.webp', 'tata-kula/avatars/budi'],
        'tanpa versi' => ['https://res.cloudinary.com/demo/image/upload/tata-kula/menus/ayam.webp', 'tata-kula/menus/ayam'],
        'dengan transformasi' => ['https://res.cloudinary.com/demo/image/upload/w_200,h_200,c_fill/v1/tata-kula/menus/ayam.webp', 'tata-kula/menus/ayam'],
        'URL non-Cloudinary' => ['https://images.unsplash.com/photo-1.jpg', null],
        'null' => [null, null],
        'kosong' => ['', null],
        'tanpa path aset' => ['https://res.cloudinary.com/demo/image/upload/', null],
    ]);
});

describe('CloudinaryService::deleteByUrl', function (): void {
    it('tidak melempar saat Cloudinary tidak dikonfigurasi', function (): void {
        config(['services.cloudinary.url' => null]);

        (new CloudinaryService)->deleteByUrl('https://res.cloudinary.com/demo/image/upload/v1/tata-kula/menus/a.webp');
        (new CloudinaryService)->deleteByUrl(null);

        expect(true)->toBeTrue();
    });
});

describe('foto staf', function (): void {
    beforeEach(function (): void {
        $this->owner = User::factory()->owner()->create();
    });

    it('mengunggah foto staf baru ke folder avatars dan menyimpan URL-nya', function (): void {
        Livewire::actingAs($this->owner)
            ->test(StaffManager::class)
            ->call('create')
            ->set('name', 'Budi Kasir')
            ->set('email', 'budi@elanputra.test')
            ->set('role', 'cashier')
            ->set('password', 'password-aman-123')
            ->set('password_confirmation', 'password-aman-123')
            ->set('photo', UploadedFile::fake()->image('budi.jpg'))
            ->call('save')
            ->assertHasNoErrors();

        $this->media->assertUploadedTo('tata-kula/avatars');

        $staff = User::query()->where('email', 'budi@elanputra.test')->firstOrFail();
        expect($staff->storedAvatarUrl())->toContain('tata-kula/avatars/budi.webp')
            ->and($staff->avatar_url)->toContain('tata-kula/avatars/budi.webp');
    });

    it('menghapus foto lama dari Cloudinary saat foto diganti', function (): void {
        $oldUrl = 'https://res.cloudinary.com/demo/image/upload/v1/tata-kula/avatars/lama.webp';
        $staff = User::factory()->cashier()->create(['avatar_url' => $oldUrl]);

        Livewire::actingAs($this->owner)
            ->test(StaffManager::class)
            ->call('edit', $staff->id)
            ->set('photo', UploadedFile::fake()->image('baru.png'))
            ->call('save')
            ->assertHasNoErrors();

        $this->media->assertDeleted('tata-kula/avatars/lama');

        expect($staff->fresh()->storedAvatarUrl())->toContain('tata-kula/avatars/baru.webp');
    });

    it('tidak menghapus apa pun saat staf diubah tanpa foto baru', function (): void {
        $url = 'https://res.cloudinary.com/demo/image/upload/v1/tata-kula/avatars/tetap.webp';
        $staff = User::factory()->cashier()->create(['avatar_url' => $url]);

        Livewire::actingAs($this->owner)
            ->test(StaffManager::class)
            ->call('edit', $staff->id)
            ->set('name', 'Nama Baru')
            ->call('save')
            ->assertHasNoErrors();

        $this->media->assertNothingDeleted();
        $this->media->assertNothingUploaded();

        expect($staff->fresh()->storedAvatarUrl())->toBe($url)
            ->and($staff->fresh()->name)->toBe('Nama Baru');
    });

    it('memakai foto bawaan peran saat avatar kosong', function (): void {
        $staff = User::factory()->kitchen()->create(['avatar_url' => null]);

        expect($staff->storedAvatarUrl())->toBeNull()
            ->and($staff->avatar_url)->toContain('images.unsplash.com');
    });

    it('menolak file yang bukan gambar atau lebih dari 2 MB', function (): void {
        Livewire::actingAs($this->owner)
            ->test(StaffManager::class)
            ->call('create')
            ->set('photo', UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'))
            ->set('name', 'X')
            ->set('email', 'x@elanputra.test')
            ->set('password', 'password-aman-123')
            ->set('password_confirmation', 'password-aman-123')
            ->call('save')
            ->assertHasErrors(['photo']);

        Livewire::actingAs($this->owner)
            ->test(StaffManager::class)
            ->call('create')
            ->set('photo', UploadedFile::fake()->image('besar.jpg')->size(3000))
            ->set('name', 'Y')
            ->set('email', 'y@elanputra.test')
            ->set('password', 'password-aman-123')
            ->set('password_confirmation', 'password-aman-123')
            ->call('save')
            ->assertHasErrors(['photo']);

        $this->media->assertNothingUploaded();
    });

    it('menampilkan input foto kepada pemilik', function (): void {
        Livewire::actingAs($this->owner)
            ->test(StaffManager::class)
            ->call('create')
            ->assertSee('data-test="staff-photo-input"', false);
    });

    it('menolak non-pemilik sebelum foto sempat diproses', function (string $state): void {
        $actor = User::factory()->{$state}()->create();

        Livewire::actingAs($actor)->test(StaffManager::class)->assertForbidden();

        $this->media->assertNothingUploaded();
    })->with(['cashier', 'kitchen']);
});

describe('foto menu', function (): void {
    beforeEach(function (): void {
        $this->ayam = RawMaterial::factory()->create([
            'standard_unit' => 'gram',
            'purchase_unit' => 'kg',
            'conversion_factor' => '1000.0000',
            'current_purchase_price' => '38000.00',
        ]);

        $this->payload = fn (): array => [
            'code' => 'MNU-TST-01',
            'name' => 'Menu Uji',
            'category' => MenuCategory::MAKANAN,
            'selling_price' => '15000.00',
            'overhead_percentage' => '10.00',
            'target_margin_percentage' => '35.00',
            'items' => [['raw_material_id' => $this->ayam->id, 'quantity_needed' => '100.0000']],
        ];
    });

    it('menghapus foto lama dari Cloudinary saat foto menu diganti', function (): void {
        $menu = Menu::factory()->create([
            'image_url' => 'https://res.cloudinary.com/demo/image/upload/v1/tata-kula/menus/lama.webp',
        ]);

        $saved = resolve(SaveMenuRecipeAction::class)->execute(
            ($this->payload)(),
            $menu,
            UploadedFile::fake()->image('baru.jpg'),
        );

        $this->media->assertDeleted('tata-kula/menus/lama');

        expect($saved->image_url)->toContain('tata-kula/menus/baru.webp');
    });

    it('tidak menghapus apa pun untuk menu baru atau tanpa foto baru', function (): void {
        resolve(SaveMenuRecipeAction::class)->execute(($this->payload)(), null, UploadedFile::fake()->image('pertama.jpg'));

        $menu = Menu::factory()->create([
            'image_url' => 'https://res.cloudinary.com/demo/image/upload/v1/tata-kula/menus/tetap.webp',
        ]);
        resolve(SaveMenuRecipeAction::class)->execute([...($this->payload)(), 'code' => 'MNU-TST-02'], $menu);

        $this->media->assertNothingDeleted();
    });
});

describe('filter kategori POS multi-pilih', function (): void {
    beforeEach(function (): void {
        $this->cashier = User::factory()->cashier()->create();
        Menu::factory()->create(['name' => 'Ayam Goreng', 'category' => 'makanan']);
        Menu::factory()->create(['name' => 'Es Teh', 'category' => 'minuman']);
        Menu::factory()->create(['name' => 'Kerupuk', 'category' => 'pelengkap']);
    });

    it('menampilkan semua menu aktif saat tidak ada kategori dipilih', function (): void {
        Livewire::actingAs($this->cashier)->test(CashierTerminal::class)
            ->assertSet('selectedCategories', [])
            ->assertSee('Ayam Goreng')
            ->assertSee('Es Teh')
            ->assertSee('Kerupuk');
    });

    it('memfilter beberapa kategori sekaligus', function (): void {
        Livewire::actingAs($this->cashier)->test(CashierTerminal::class)
            ->set('selectedCategories', ['makanan', 'minuman'])
            ->assertSee('Ayam Goreng')
            ->assertSee('Es Teh')
            ->assertDontSee('Kerupuk');
    });

    it('mengosongkan pilihan lewat resetFilters', function (): void {
        Livewire::actingAs($this->cashier)->test(CashierTerminal::class)
            ->set('selectedCategories', ['minuman'])
            ->assertDontSee('Ayam Goreng')
            ->call('resetFilters')
            ->assertSet('selectedCategories', [])
            ->assertSee('Ayam Goreng')
            ->assertSee('Kerupuk');
    });
});
