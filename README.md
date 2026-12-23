# 勤怠管理アプリ

## ER図

```mermaid
erDiagram
    users ||--o{ attendance_records : "複数の勤怠を持つ"
    users ||--o{ applications : "複数の修正申請を持つ"
    attendance_records ||--o{ breaks : "複数の休憩を持つ"
    attendance_records ||--o{ applications : "複数の修正申請を持つ"

    users {
        bigint id PK "ID"
        string name "名前"
        string email "メールアドレス"
        timestamp email_verified_at "メール確認日時"
        string password "パスワード"
        boolean admin_status "管理者権限(デフォルト:false)"
        string remember_token "ログイン保持トークン"
        timestamp created_at
        timestamp updated_at
    }

    attendance_records {
        bigint id PK "ID"
        bigint user_id FK
        date date "日付"
        time clock_in "出勤時間"
        time clock_out "退勤時間"
        enum status "勤怠状況"
        text comment "備考"
        timestamp created_at
        timestamp updated_at
    }

    breaks {
        bigint id PK "ID"
        bigint attendance_record_id FK
        time break_in "休憩開始時間"
        time break_out "休憩終了時間"
        timestamp created_at
        timestamp updated_at
    }

    applications {
        bigint id PK "ID"
        bigint attendance_record_id FK
        bigint user_id FK
        string new_clock_in "修正出勤時間"
        string new_clock_out "修正退勤時間"
        json new_breaks
        enum approval_status "承認状況"
        text comment "備考"
        timestamp created_at
        timestamp updated_at
    }
```
