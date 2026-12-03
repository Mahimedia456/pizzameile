<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class AdminPreviewTest extends TestCase {
    use RefreshDatabase;
    protected function setUp():void {parent::setUp();$this->seed();}
    private function admin(): User {
        $u=User::create(['name'=>'Admin Test','email'=>'admin@example.test','password'=>'testPass123456']);
        $u->forceFill(['role'=>'admin','email_verified_at'=>now()])->save();return $u;
    }
    public function test_guest_redirects_to_login(): void { $this->get('/admin')->assertRedirect(route('admin.login'));$this->get('/admin/login')->assertOk()->assertSee('Anmelden'); }
    public function test_customer_cannot_enter_admin(): void { $u=User::create(['name'=>'Kunde','email'=>'kunde@example.test','password'=>'testPass123456']);$this->post('/admin/login',['email'=>$u->email,'password'=>'testPass123456'])->assertSessionHasErrors('email');$this->actingAs($u,'web')->get('/admin/products')->assertForbidden(); }
    public function test_admin_login_sections_and_logout(): void { $u=$this->admin();$this->post('/admin/login',['email'=>$u->email,'password'=>'testPass123456'])->assertRedirect(route('admin.show'));$this->assertAuthenticatedAs($u,'web');foreach(['dashboard','orders','kitchen','history','products','categories','customers','reports','settings','staff','marketing'] as $section){$this->get('/admin/'.$section)->assertOk()->assertSee('Lokaler Testbetrieb');}$this->post('/admin/logout')->assertRedirect(route('admin.login'));$this->assertGuest('web'); }
    public function test_preview_is_disabled_in_production(): void { $this->app->instance('env','production');$this->get('/admin/login')->assertNotFound(); }
    public function test_invalid_product_mutation_is_rejected(): void { $this->actingAs($this->admin(),'web')->post('/admin/products',['name'=>'Unexpected'])->assertSessionHasErrors(['id','category_id','prices']); }
}
