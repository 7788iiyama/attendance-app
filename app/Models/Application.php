<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Application extends Model
{
    // approval_statusカラムに保存する値(Bladeの表示判定でも同じ文字を使う)
    public const STATUS_PENDING = '承認待ち';

    public const STATUS_APPROVED = '承認済み';

    // create()やupdate()で、まとめて保存してよいカラム
    // 親が2つ(UserとAttendanceRecord)あり、自動で入るidはたどった親の片方だけのため、両方のidを書いておく
    // Userクラスから自動保存できるのはuser_id、AttendanceRecordクラスからはattendance_record_idのみとなるため
    protected $fillable = [
        'user_id',
        'attendance_record_id',
        'approval_status',
        'application_date',
        'new_date',
        'new_clock_in',
        'new_clock_out',
        'comment',
    ];

    // 取り出した日付の文字列を、Carbonの日付に直す
    protected $casts = [
        'application_date' => 'date',
        'new_date' => 'date',
    ];

    public function user()
    {
        // Application(修正申請)とUserは多:1
        return $this->belongsTo(User::class);
    }

    public function attendanceRecord()
    {
        // Application(修正申請)とAttendanceRecord(勤怠記録)は多:1
        return $this->belongsTo(AttendanceRecord::class);
    }

    public function proposalBreaks()
    {
        // Application(修正申請)とProposalBreak(申請された休憩)は1:多
        return $this->hasMany(ProposalBreak::class);
    }
}
