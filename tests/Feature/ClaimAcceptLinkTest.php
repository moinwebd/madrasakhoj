<?php
namespace Tests\Feature;
use App\Models\{Madrasah,MadrasahRepresentative,Submission,User};
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class ClaimAcceptLinkTest extends TestCase {
 use RefreshDatabase;
 protected function setUp(): void { parent::setUp(); $this->seed(DatabaseSeeder::class); }
 protected function madrasah(): Madrasah { return Madrasah::where('slug','hathazari-madrasah')->firstOrFail(); }
 public function test_approved_guest_claim_link_creates_account_and_links(): void {
  $m=$this->madrasah();
  $claim=Submission::create(['kind'=>'claim','status'=>'approved','madrasah_id'=>$m->id,'claimant_name'=>'Test','claimant_email'=>'t@example.com','relation'=>'muhtamim','message'=>'mine']);
  $url=$claim->claimAcceptUrl(); $this->assertNotNull($url);
  $this->get($url)->assertOk();
  $this->post($url,['name'=>'Test','email'=>'t@example.com','password'=>'pass1234','password_confirmation'=>'pass1234'])
    ->assertRedirect(route('rep.dashboard'));
  $user=User::where('email','t@example.com')->first();
  $this->assertSame('representative',$user->role);
  $this->assertTrue(MadrasahRepresentative::where('user_id',$user->id)->where('madrasah_id',$m->id)->where('status','approved')->exists());
 }
 public function test_no_second_claim_after_approval(): void {
  $m=$this->madrasah();
  Submission::create(['kind'=>'claim','status'=>'approved','madrasah_id'=>$m->id,'claimant_name'=>'A','claimant_phone'=>'018','relation'=>'x','message'=>'y']);
  $this->post(route('claims.store',$m->slug),['claimant_name'=>'A','claimant_phone'=>'018','relation'=>'x','message'=>'again'])
    ->assertSessionHas('error');
  $this->assertSame(1,Submission::where('kind','claim')->count());
 }
 public function test_admin_can_delete_decided_claim(): void {
  $admin=User::where('email','admin@madrasakhoj.com')->firstOrFail();
  $m=$this->madrasah();
  $claim=Submission::create(['kind'=>'claim','status'=>'approved','madrasah_id'=>$m->id,'claimant_name'=>'A','claimant_phone'=>'018','relation'=>'x','message'=>'y']);
  $this->actingAs($admin)->delete(route('admin.madrasahs.claims.destroy',$claim))->assertSessionHas('success');
  $this->assertDatabaseMissing('submissions',['id'=>$claim->id]);
 }
}
