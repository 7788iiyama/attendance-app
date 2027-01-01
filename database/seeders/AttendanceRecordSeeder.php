<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Database\Seeder;

class AttendanceRecordSeeder extends Seeder
{
    // user1の過去分：5か月、各月15日
    private const PAST_MONTHS = 5;

    private const PAST_WORK_DAYS = 15;

    // 勤務の種類ごとの[出勤, 退勤]
    private const NORMAL = ['09:00', '18:00'];

    private const OVERTIME = ['09:00', '20:00'];

    private const LATE = ['09:30', '18:00'];

    private const EARLY_LEAVE = ['09:00', '17:00'];

    private const LONG_WORK = ['08:00', '21:00'];

    // [休憩開始, 休憩終了]の一覧
    private const LUNCH_BREAK = [['12:00', '13:00']];

    // user1の当月分：通常10日、残業3日、遅刻2日、早退1日、長時間労働1日
    private const CURRENT_MONTH_PATTERNS = [
        self::NORMAL, self::NORMAL, self::OVERTIME, self::NORMAL, self::LATE,
        self::NORMAL, self::NORMAL, self::OVERTIME, self::NORMAL, self::EARLY_LEAVE,
        self::NORMAL, self::LONG_WORK, self::NORMAL, self::LATE, self::NORMAL,
        self::OVERTIME, self::NORMAL,
    ];

    // user2の勤怠：この5種類を順番に繰り返す
    private const REGULAR_PATTERNS = [
        ['clock_in' => '08:55', 'clock_out' => '18:05', 'breaks' => self::LUNCH_BREAK],
        ['clock_in' => '09:00', 'clock_out' => '18:30', 'breaks' => self::LUNCH_BREAK],
        ['clock_in' => '08:48', 'clock_out' => '19:10', 'breaks' => [['12:00', '13:00'], ['15:00', '15:15']]],
        ['clock_in' => '08:52', 'clock_out' => '18:00', 'breaks' => [['12:15', '13:15']]],
        ['clock_in' => '09:10', 'clock_out' => '18:20', 'breaks' => self::LUNCH_BREAK],
    ];

    public function run(): void
    {
        $this->seedReportUser(User::where('email', 'user1@example.com')->first());
        $this->seedRegularUser(User::where('email', 'user2@example.com')->first());
    }

    // 要件シートのuser1意図的データに従ったダミーデータの登録
    private function seedReportUser($user)
    {
        // user1の過去5か月データの登録
        // 過去 5 ヶ月: 各月平日 15 日 * 5か月 = 75 日 の通常勤務（9:00-18:00）休憩（12:00-13:00）の8H勤務
        // 労働時間8H * 75日 = 600H
        foreach (range(self::PAST_MONTHS, 1) as $monthsAgo) {
            $month = today()->startOfMonth()->subMonths($monthsAgo);

            $this->getWeekdays($month, $month->copy()->endOfMonth())
                ->take(self::PAST_WORK_DAYS)
                ->each(fn ($date) => $this->createRecord($user, $date, ...self::NORMAL));
        }

        // user1の当月(シーダー実行時点の)データ17日分の登録(144H：各日休憩時間1Hを勤務時間から引いて合計)
        // 80H = 通常勤務(9:00-18:00)*10日
        // 30H = 残業(9:00-20:00)*3日
        // 15H = 遅刻(9:30-18:00)*2日
        //  7H = 早退(9:00-17:00)*1日
        // 12H = 長時間労働(8:00-21:00)*1日
        $this->getWeekdays(today()->startOfMonth(), today()->endOfMonth())
            ->take(count(self::CURRENT_MONTH_PATTERNS))
            ->each(fn ($date, $index) => $this->createRecord($user, $date, ...self::CURRENT_MONTH_PATTERNS[$index]));
    }

    // user2のダミーデータは指定なし
    // シーダ実行日 - 1日まで定数：REGULAR_PATTERNSの内容を順番に登録
    private function seedRegularUser($user)
    {
        $this->getWeekdays(today()->startOfMonth()->subMonths(2), today()->subDay())
            ->each(function ($date, $index) use ($user) {

                // self::REGULAR_PATTERNS(日付のカウント / REGULAR_PATTERNSのカウントの余)でパターンを指定
                // こちらは休憩もパターン化している
                $pattern = self::REGULAR_PATTERNS[$index % count(self::REGULAR_PATTERNS)];

                $this->createRecord($user, $date, $pattern['clock_in'], $pattern['clock_out'], $pattern['breaks']);
            });
    }

    // 開始日から終了日までの平日(月～金)を取得する
    private function getWeekdays($startDate, $endDate)
    {
        return collect(CarbonPeriod::create($startDate, $endDate))
            ->filter(fn ($date) => $date->isWeekday())
            ->values();
    }

    // 1日分の勤怠と休憩を保存し、合計時間を計算する
    private function createRecord($user, $date, $clockIn, $clockOut, $breaks = self::LUNCH_BREAK)
    {
        $attendanceRecord = $user->attendanceRecords()->create([
            'date' => $date,
            'clock_in' => $clockIn,
            'clock_out' => $clockOut,
        ]);

        // user2のデータは複数回の休憩/日のデータがあるのでforeachで登録breaksテーブルに登録する
        foreach ($breaks as [$breakIn, $breakOut]) {
            $attendanceRecord->breaks()->create([
                'break_in' => $breakIn,
                'break_out' => $breakOut,
            ]);
        }

        // attendance_records、breaksテーブルに記録したダミーデータより、労働時間、休憩時間、残業時間の合計を集計して記録する
        $attendanceRecord->updateTotals();
    }
}
