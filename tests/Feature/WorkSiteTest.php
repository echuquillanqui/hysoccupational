<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use App\Support\WorkSite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_multiple_sites_require_selection_and_limit_work_to_the_active_site(): void
    {
        $company = Company::create(['ruc' => '20123456789', 'legal_name' => 'Empresa']);
        $lima = $company->sites()->create(['name' => 'Lima']);
        $callao = $company->sites()->create(['name' => 'Callao']);
        $outside = $company->sites()->create(['name' => 'Sin acceso']);
        $role = Role::create(['name' => 'Personal', 'permissions' => ['patients.view', 'patients.create', 'logistics.view', 'dashboard.view']]);
        $user = User::factory()->create(['role_id' => $role->id]);
        $user->sites()->attach([$lima->id, $callao->id]);
        User::factory()->create()->sites()->attach($callao);
        $this->post(route('login'), ['identity' => $user->email, 'password' => 'password'])->assertRedirect(route('work-site.show'));
        $this->get(route('patients.index'))->assertRedirect(route('work-site.show'));
        $this->get(route('work-site.show'))->assertOk()->assertSee('Callao')->assertDontSee('Sin acceso');
        $this->post(route('work-site.select'), ['site_id' => $outside->id])->assertForbidden();
        $this->post(route('work-site.select'), ['site_id' => $lima->id])->assertRedirect(route('home'))
            ->assertSessionHas(WorkSite::SESSION_KEY, ['id' => $lima->id, 'date' => WorkSite::date()]);
        $this->get(route('home'))->assertOk()->assertViewHas('totalAccounts', 1);
        $this->get(route('patients.create'))->assertOk()->assertSee('name="site_id" value="'.$lima->id.'"', false);
        $this->get(route('logistics.index', ['site' => $callao->id]))->assertForbidden();
        $this->post(route('patients.store'), ['site_id' => $callao->id])->assertSessionHasErrors('site_id');

        $this->post(route('work-site.select'), ['site_id' => $callao->id])->assertRedirect(route('home'));
        $this->get(route('home'))->assertOk()->assertViewHas('totalAccounts', 2);
        $this->withSession([WorkSite::SESSION_KEY => ['id' => $callao->id, 'date' => '2000-01-01']])
            ->get(route('logistics.index'))->assertRedirect(route('work-site.show'));
    }

    public function test_single_site_is_assigned_automatically(): void
    {
        $company = Company::create(['ruc' => '20123456789', 'legal_name' => 'Empresa']);
        $site = $company->sites()->create(['name' => 'Lima']);
        $user = User::factory()->create();
        $user->sites()->attach($site);
        $this->post(route('login'), ['identity' => $user->email, 'password' => 'password'])->assertRedirect(route('home'));
        $this->get(route('home'))->assertOk()->assertSee('Empresa · Lima')->assertDontSee('Cambiar sede')
            ->assertSessionHas(WorkSite::SESSION_KEY, ['id' => $site->id, 'date' => WorkSite::date()]);
    }
}
