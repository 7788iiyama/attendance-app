# 勤怠管理アプリ

## ER図

### テーブル一覧
- users             ：登録ユーザテーブル
- attendance_records：勤怠記録テーブル
- breaks            ：休憩時間記録テーブル
- applications      ：勤怠記録修正テーブル
- proposal_breaks   ：休憩時間修正申請テーブル

### 承認後
applicationsの内容でattendance_recordsの記録時間を更新<br>
breaksの内容は申請に該当するidのものを全て削除した上で承認済みのproposal_breaksの内容に入れ替え<br>


```mermaid
erDiagram
    users ||--o{ attendance_records : "1ユーザに対し日々の勤怠記録N"
    users ||--o{ applications : "承認済み表示の為にuseridで連携"
    attendance_records ||--o{ breaks : "修正申請画面より同日N回の休憩を許容すると読み解き"
    attendance_records ||--o{ applications : "修正申請の内容が誤っていた場合、承認後に再度修正申請ができる"
    applications ||--o{ proposal_breaks : "blade側で元のレコード数+1レコードが修正可能となっている"

    users {
        bigint id PK "ID"
        varchar name "名前"
        varchar email UK "メールアドレス"
        timestamp email_verified_at "メール認証日時"
        varchar password "パスワード"
        boolean admin_status "管理者フラグ(初期値 false)"
        varchar remember_token "ログイン保持トークン"
        timestamp created_at "作成日時"
        timestamp updated_at "更新日時"
    }

    attendance_records {
        bigint id PK "ID"
        bigint user_id FK "ユーザーID(dateとの複合UNIQUE)"
        date date "勤怠日(user_idとの複合UNIQUE)"
        time clock_in "出勤時刻"
        time clock_out "退勤時刻"
        time total_break_time "休憩時間の合計"
        time total_time "労働時間の合計(休憩を除く)"
        time overtime "残業時間(8時間を超えた分)"
        varchar comment "備考"
        timestamp created_at "作成日時"
        timestamp updated_at "更新日時"
    }

    breaks {
        bigint id PK "ID"
        bigint attendance_record_id FK "勤怠ID"
        time break_in "休憩開始時刻"
        time break_out "休憩終了時刻"
        timestamp created_at "作成日時"
        timestamp updated_at "更新日時"
    }

    applications {
        bigint id PK "ID"
        bigint user_id FK "申請者のユーザーID"
        bigint attendance_record_id FK "修正対象の勤怠ID"
        varchar approval_status "承認状況(初期値 承認待ち)"
        date application_date "申請日"
        date new_date "修正後の勤怠日"
        time new_clock_in "修正後の出勤時刻"
        time new_clock_out "修正後の退勤時刻"
        varchar comment "備考(申請理由)"
        timestamp created_at "作成日時"
        timestamp updated_at "更新日時"
    }

    proposal_breaks {
        bigint id PK "ID"
        bigint application_id FK "修正申請ID"
        time break_in "修正後の休憩開始時刻"
        time break_out "修正後の休憩終了時刻"
        timestamp created_at "作成日時"
        timestamp updated_at "更新日時"
    }
```
