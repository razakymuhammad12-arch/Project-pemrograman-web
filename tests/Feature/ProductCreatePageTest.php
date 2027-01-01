<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductCreatePageTest extends TestCase
{
    use RefreshDatabase;

    /** Gunakan SQLite in-memory agar test tidak menyentuh database lokal. */
    public function createApplication()
    {
        $app = parent::createApplication();

        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');
        $app['config']->set('database.connections.sqlite.url', null);
        $app['db']->purge('sqlite');

        return $app;
    }

    public function test_authenticated_user_can_open_product_form_with_active_categories(): void
    {
        $user = User::factory()->create();
        $activeCategory = $this->createCategory('Elektronik', true);
        $this->createCategory('Kategori nonaktif', false);

        $this->actingAs($user)->get('/produk/create')
            ->assertOk()
            ->assertSee('Tambah Produk')
            ->assertSee(route('produk.store'), false)
            ->assertSee('name="category_id"', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="description"', false)
            ->assertSee('name="price"', false)
            ->assertSee('name="condition"', false)
            ->assertSee($activeCategory->name)
            ->assertDontSee('Kategori nonaktif');
    }

    public function test_guest_is_redirected_to_login_from_product_form(): void
    {
        $this->get('/produk/create')->assertRedirect(route('login'));
    }

    public function test_home_shows_product_creation_success_message_after_redirect(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/home?produk=dibuat')
            ->assertOk()
            ->assertSee('Produk berhasil dikirim dan menunggu moderasi.');
    }

    private function createCategory(string $name, bool $active): Category
    {
        return Category::query()->create([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'is_active' => $active,
        ]);
    }
}
