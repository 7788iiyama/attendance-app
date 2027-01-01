<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    // create()やupdate()で、まとめて保存してよいカラム
    // admin_statusは、会員登録から管理者になれてしまうのを防ぐため書かない
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    // 配列やJSONに変換するときに、含めないカラム
    protected $hidden = [
        'password',
        'remember_token',
    ];

    // 取り出すとき・保存するときに、型や形式を変換するカラム
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'admin_status' => 'boolean',
    ];

    public function attendanceRecords()
    {
        // UserとAttendanceRecord(勤怠記録)は1:多
        return $this->hasMany(AttendanceRecord::class);
    }

    public function applications()
    {
        // UserとApplication(修正申請)は1:多
        return $this->hasMany(Application::class);
    }
}
