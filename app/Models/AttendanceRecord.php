<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class AttendanceRecord extends Model
{
    // 標準労働時間(分)の定数
    private const STANDARD_WORK_MINUTES = 480;

    // create()やupdate()で、まとめて保存してよいカラム
    // user_idは、$user->attendanceRecords()->create()で保存すると自動で入るため書かない
    protected $fillable = [
        'date',
        'clock_in',
        'clock_out',
        'total_break_time',
        'total_time',
        'overtime',
        'comment',
    ];

    // テーブルのカラムから取り出した日付はただの文字列
    // 左はテーブルのdateカラム(勤怠日) => 右はLaravelの型名でCarbonの日付に直す。
    protected $casts = [
        'date' => 'date',
    ];

    public function user()
    {
        // AttendanceRecord(勤怠記録)とUserは多:1
        return $this->belongsTo(User::class);
    }

    public function breaks()
    {
        // AttendanceRecord(勤怠記録)とAttendanceBreak(休憩時間：breakテーブル)は1:多
        return $this->hasMany(AttendanceBreak::class);
    }

    public function applications()
    {
        // AttendanceRecord(勤怠記録)とApplication(修正申請)は1:多でつながる
        return $this->hasMany(Application::class);
    }

    // 出退勤や休憩の時刻を変更した後に呼び出し、合計時間を保存し直す
    public function updateTotals()
    {
        // 退勤時刻が無い場合は休憩時間の合計、労務時間の合計(休憩を除く)、残業時間(8時間を超えた分)はnullにする
        if (is_null($this->clock_out)) {
            $this->update([
                'total_break_time' => null,
                'total_time' => null,
                'overtime' => null,
            ]);

            return;
        }

        // attendance_recordsに紐づくbreaksテーブルから、break_outに値があるレコードだけを取得する
        // 1件ずつ休憩終了時刻-休憩開始時刻を分で算出し、sumで合計する(レコード無の場合は0を返す)
        $breakMinutes = $this->breaks()
            ->whereNotNull('break_out')
            ->get()
            ->sum(fn ($break) => $this->calculateMinutes($break->break_in, $break->break_out));

        // 退勤時刻-出勤時刻の結果から直前で求めた休憩時間をマイナスして労働時間の合計(休憩を除く)を算出する
        $workMinutes = $this->calculateMinutes($this->clock_in, $this->clock_out) - $breakMinutes;

        // 労働時間の合計(休憩を除く)から標準労働時間(480分=8時間*60分)を引いて残業時間を算出する
        // 8時間未満でマイナスになる場合は、maxで0にする
        $overtimeMinutes = max(0, $workMinutes - self::STANDARD_WORK_MINUTES);

        // 上記で求めた内容を対象フィールドの更新する
        $this->update([
            'total_break_time' => $this->formatMinutes($breakMinutes),
            'total_time' => $this->formatMinutes($workMinutes),
            'overtime' => $this->formatMinutes($overtimeMinutes),
        ]);
    }

    private function calculateMinutes($startTime, $endTime)
    {
        // 第1引数(開始)と第2引数(終了)の差を「分」で求める
        return Carbon::parse($startTime)->diffInMinutes(Carbon::parse($endTime));
    }

    private function formatMinutes($minutes)
    {
        // %は値をはめ込む場所、2dは2桁の整数で表示、0は値が2桁にならない場合前ゼロをつけるという意味。
        // intdivは第1引数を第2引数で割った商の整数(hourの算出)
        // %は第1引数を第2引数で割ったあまり(minitesの算出)
        return sprintf('%02d:%02d:00', intdiv($minutes, 60), $minutes % 60);
    }
}
