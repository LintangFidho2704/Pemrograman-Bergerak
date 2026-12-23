<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\{OutletSetting,Notice};
use App\Services\Audit;
class AuthController {
    public function show(){return view('auth.login');}
    public function login(Request $r){
        $v=$r->validate(['login_id'=>'required|string|max:100','password'=>'required|string|max:255']);
        if(!Auth::attempt($v+['status'=>'active'])) return back()->withErrors(['login_id'=>'ID atau password tidak sesuai, atau akun tidak aktif.'])->onlyInput('login_id');
        $r->session()->regenerate();
        return redirect()->route('home');
    }
    public function home(Request $r){
        return redirect()->route($r->user()->role==='admin'?'admin.home':'crew.home');
    }
    public function logout(Request $r){
        Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken();
        return redirect()->route('login');
    }
    public function profile(Request $r){return view('shared.profile',['outlet'=>OutletSetting::current()]);}
    public function password(Request $r){
        $v=$r->validate(['current_password'=>'required|current_password','password'=>'required|string|min:3|max:100|confirmed']);
        $r->user()->update(['password'=>$v['password']]);
        if($r->user()->role==='admin') Audit::log('Ganti password','Akun admin');
        return back()->with('success','Password berhasil diganti.');
    }
    public function notices(Request $r){return view('shared.notifications',['notices'=>$r->user()->notices()->latest()->get()]);}
    public function readNotices(Request $r){$r->user()->notices()->whereNull('read_at')->update(['read_at'=>now()]); return back()->with('success','Notifikasi ditandai sudah dibaca.');}
}
