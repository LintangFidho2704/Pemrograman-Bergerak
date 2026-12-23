<?php
namespace App\Services;
use App\Models\{ActivityLog,Notice};
class Audit {
    public static function log(string $action,string $subject,?array $before=null,?array $after=null,?string $reason=null): void {
        $clean=fn($data)=>$data===null?null:array_diff_key($data,array_flip(['password','remember_token']));
        ActivityLog::create(['user_id'=>auth()->id(),'action'=>$action,'subject'=>$subject,'before'=>$clean($before),'after'=>$clean($after),'reason'=>$reason]);
    }
    public static function notice(int $user,string $title,string $message): void {
        Notice::create(['user_id'=>$user,'title'=>$title,'message'=>$message]);
    }
}
