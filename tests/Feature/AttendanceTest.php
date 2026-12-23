<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\{User,Schedule,Shift,Attendance,LeaveRequest,OutletSetting,ActivityLog,Notice};
class AttendanceTest extends TestCase {
 use RefreshDatabase;
 protected $seed=true;
 private function crew(){return User::where('login_id','crew')->firstOrFail();}
 private function admin(){return User::where('login_id','admin')->firstOrFail();}
 public function test_login_and_role_permissions(){
   $this->get('/')->assertOk();$this->get('/login')->assertOk();
   $this->post('/login',['login_id'=>'crew','password'=>'wrong'])->assertSessionHasErrors('login_id');
   $this->post('/login',['login_id'=>'crew','password'=>'123'])->assertRedirect(route('home'));
   $this->get('/home')->assertRedirect(route('crew.home'));
   $this->get('/admin')->assertForbidden();$this->get('/crew')->assertOk();
   $this->post('/logout')->assertRedirect(route('login'));
   $this->post('/login',['login_id'=>'admin','password'=>'123'])->assertRedirect(route('home'));
   $this->get('/home')->assertRedirect(route('admin.home'));$this->get('/crew')->assertForbidden();
 }
 public function test_location_session_and_repeat(){
   $u=$this->crew();$this->actingAs($u);
   $this->post('/crew/check-in',['simulation_distance'=>1200])->assertSessionHasErrors('location');
   $this->assertFalse($u->attendances()->where('date',now()->toDateString())->exists());
   $this->post('/crew/check-in',['simulation_distance'=>25])->assertRedirect(route('crew.home'));
   $this->get('/crew')->assertOk()->assertSee('Sedang Bekerja');
   $this->post('/crew/check-in',['simulation_distance'=>25])->assertSessionHasErrors('attendance');
   $this->travel(65)->minutes();
   $this->post('/crew/check-out',['simulation_distance'=>1200])->assertSessionHasErrors('location');
   $this->post('/crew/check-out',['simulation_distance'=>25])->assertRedirect(route('crew.home'));
   $a=$u->attendances()->latest('check_in')->first();$this->assertGreaterThanOrEqual(3900,$a->duration_seconds);
   $this->post('/crew/check-out',['simulation_distance'=>25])->assertSessionHasErrors('attendance');
   $this->get('/crew/rekap')->assertOk();$this->travelBack();
 }
 public function test_off_draft_and_approved_leave(){
   $u=$this->crew();$this->actingAs($u);$s=$u->schedules()->where('date',now()->toDateString())->first();
   $original=$s->shift_id;$s->update(['shift_id'=>Shift::where('is_off',true)->first()->id]);
   $this->post('/crew/check-in',['simulation_distance'=>25])->assertSessionHasErrors('attendance');
   $s->update(['shift_id'=>$original,'published'=>false]);$this->post('/crew/check-in',['simulation_distance'=>25])->assertSessionHasErrors('attendance');
   $s->update(['published'=>true]);
   LeaveRequest::create(['user_id'=>$u->id,'type'=>'izin','date'=>now()->toDateString(),'reason'=>'Demo','status'=>'approved']);
   $this->post('/crew/check-in',['simulation_distance'=>25])->assertSessionHasErrors('attendance');
 }
 public function test_all_pages_and_admin_publish(){
   $u=$this->crew();$admin=$this->admin();$this->actingAs($admin);
   foreach(['/admin','/admin/karyawan','/admin/karyawan/form','/admin/karyawan/form/'.$u->id,'/admin/jadwal','/admin/jadwal/form','/admin/shift','/admin/presensi','/admin/pengajuan','/admin/laporan','/admin/pengaturan','/admin/pengumuman','/admin/aktivitas','/admin/lainnya','/profil','/notifikasi'] as $url)$this->get($url)->assertOk();
   $date=now()->addDays(30)->toDateString();$shift=Shift::where('name','Pagi')->first();
   $this->post('/admin/jadwal/form',['user_id'=>$u->id,'shift_id'=>$shift->id,'date'=>$date,'published'=>1])->assertRedirect();
   $this->post('/admin/jadwal/form',['user_id'=>$u->id,'shift_id'=>$shift->id,'date'=>$date,'published'=>1])->assertSessionHasErrors('date');
   $this->actingAs($u);$this->get('/crew/jadwal?month='.substr($date,0,7).'&selected='.$date)->assertOk()->assertSee('Shift Pagi');
   foreach(['/crew','/crew/jadwal','/crew/rekap','/crew/pengajuan','/profil','/notifikasi'] as $url)$this->get($url)->assertOk();
 }
 public function test_requests_correction_and_notification(){
   $u=$this->crew();$this->actingAs($u);$date=now()->addDay()->toDateString();
   $this->post('/crew/pengajuan',['type'=>'izin','date'=>$date,'reason'=>'Keperluan keluarga'])->assertRedirect();
   $req=$u->requests()->latest('id')->first();
   $this->actingAs($this->admin());$this->post('/admin/pengajuan/'.$req->id,['status'=>'rejected'])->assertSessionHasErrors('reason');
   $this->post('/admin/pengajuan/'.$req->id,['status'=>'approved'])->assertRedirect();$this->assertEquals('approved',$req->fresh()->status);
   $this->assertTrue(Notice::where('user_id',$u->id)->where('title','Pengajuan Disetujui')->exists());
   $a=$u->attendances()->first();$this->post('/admin/presensi/'.$a->schedule_id.'/koreksi',['check_in'=>$a->date.'T08:00','check_out'=>$a->date.'T16:00','reason'=>'Uji koreksi'])->assertRedirect();
   $this->assertEquals(28800,$a->fresh()->duration_seconds);
   $this->assertTrue(ActivityLog::where('action','Koreksi presensi')->exists());
   $this->get('/admin/laporan?export=csv')->assertOk();
   $this->actingAs($u);$this->post('/crew/pengajuan/'.$req->id.'/batal')->assertSessionHasErrors('request');
 }
 public function test_midnight_checkout_and_calendar_selection(){
   $u=$this->crew();$date=now()->toDateString();
   $shift=Shift::create(['name'=>'Malam','start_time'=>'22:00','end_time'=>'06:00','color'=>'#805332']);
   $u->schedules()->where('date',$date)->update(['shift_id'=>$shift->id]);
   $this->travelTo(\Carbon\Carbon::parse($date.' 22:00:00'));
   $this->actingAs($u);
   $this->get('/crew?month='.now()->subMonth()->format('Y-m'))->assertOk();
   $this->post('/crew/check-in',['simulation_distance'=>25])->assertRedirect(route('crew.home'));
   $this->travel(8)->hours();
   $this->post('/crew/check-out',['simulation_distance'=>25])->assertRedirect(route('crew.home'));
   $record=$u->attendances()->where('date',$date)->first();
   $this->assertEquals(28800,$record->duration_seconds);
   $this->assertEquals(now()->toDateString(),$record->check_out->toDateString());
   $this->travelBack();
 }
 public function test_gps_and_account_status(){
   $u=$this->crew();$this->actingAs($u);$o=OutletSetting::current();$o->update(['simulation'=>false]);
   $coords=['latitude'=>$o->latitude,'longitude'=>$o->longitude,'accuracy'=>100];
   $this->post('/crew/check-in',$coords)->assertSessionHasErrors('location');
   $coords['accuracy']=5;$coords['latitude']=(float)$o->latitude+.01;
   $this->post('/crew/check-in',$coords)->assertSessionHasErrors('location');
   $coords['latitude']=$o->latitude;
   $this->post('/crew/check-in',$coords)->assertRedirect(route('crew.home'));
   $this->assertEquals('gps',$u->attendances()->where('date',now()->toDateString())->first()->location_mode);
   $u->update(['status'=>'inactive']);$this->get('/profil')->assertRedirect(route('login'));
 }
 public function test_schedule_preview_and_private_request(){
   $u=$this->crew();$other=User::where('login_id','nadia')->first();
   $req=$other->requests()->first();
   $this->actingAs($u);$this->get('/lampiran/'.$req->id)->assertForbidden();
   $this->post('/crew/pengajuan/'.$req->id.'/batal')->assertSessionHasErrors('request');
   $this->actingAs($this->admin());$date=now()->addDays(35)->toDateString();
   $v=['user_id'=>$u->id,'shift_id'=>Shift::where('name','Pagi')->first()->id,'date'=>$date,'published'=>1,'intent'=>'preview'];
   $this->post('/admin/jadwal/form',$v)->assertRedirect()->assertSessionHas('success');
   $this->assertFalse($u->schedules()->where('date',$date)->exists());
   $v['intent']='save';$this->post('/admin/jadwal/form',$v)->assertRedirect();
   $this->assertTrue($u->schedules()->where('date',$date)->exists());
   $this->get('/admin/presensi')->assertHeader('cache-control','no-store, private');
 }
}
