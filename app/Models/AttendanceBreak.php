<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceBreak extends Model
{
    // breaksテーブルのクラス名breakは予約語で使用できない為、クラス名からテーブルを割り出せない
    // 実際に使用するテーブルはここで指定
    protected $table = 'breaks';

    // create()やupdate()で、まとめて保存してよいカラム
    // attendance_record_idは、$attendanceRecord->breaks()->create()で保存すると自動で入るため書かない
    protected $fillable = [
        'break_in',
        'break_out',
    ];

    public function attendanceRecord()
    {
        // AttendanceBreak(休憩)とAttendanceRecord(勤怠記録)は多:1
        return $this->belongsTo(AttendanceRecord::class);
    }
}
