# 画面遷移図

```mermaid
flowchart TD
    Login[ログイン画面] -->|認証成功| Dashboard[ダッシュボード]
    Dashboard -->|馬券登録ボタン| TicketsNew[馬券登録画面\n/tickets/new]
    TicketsNew -->|登録ボタン押下| TicketsNew
    Dashboard -->|購入馬券一覧ボタン| TicketsIndex[購入馬券一覧画面\n/tickets]
    TicketsIndex -->|馬券を登録するボタン| TicketsNew
    TicketsIndex -->|結果入力リンク（未入力）| RaceResultNew[レース結果入力画面\n/races/uid/result/new]
    TicketsIndex -->|確認・編集リンク（入力済み）| RaceResultEdit[レース結果確認・編集画面\n/races/uid/result/edit]
    TicketsIndex -->|結果未入力のみのチェック（絞り込み）| TicketsIndex
    RaceResultNew -->|保存ボタン押下（絞り込んだ一覧から来た場合は絞り込みを維持）| TicketsIndex
    Nav[ナビゲーションメニュー] -->|レース一覧| RacesIndex[レース一覧画面\n/races]
    RacesIndex -->|行クリック| RaceDetail[レース詳細画面\n/races/uid]
    RacesIndex -->|レース情報入力ボタン| RacesNew[レース情報入力画面\n/races/new]
    RacesNew -->|保存ボタン押下・出馬表あり（競馬場・日付・番号引き継ぎ）| RacesNew
    RacesNew -->|保存ボタン押下・出馬表なし| RaceDetail
    RaceDetail -->|出走馬登録ボタン| RaceEntriesNew[出走馬登録画面\n/races/uid/entries/new]
    RaceEntriesNew -->|登録ボタン押下| RaceDetail
    RaceDetail -->|出走馬を1頭追加ボタン| RaceEntriesAdd[出走馬個別追加画面\n/races/uid/entries/add]
    RaceEntriesAdd -->|追加ボタン押下| RaceDetail
    RaceDetail -->|レース結果を入力ボタン（未入力）| RaceResultNew
    RaceDetail -->|レース結果を確認・編集ボタン（入力済み）| RaceResultEdit
    RaceDetail -->|馬名リンク| HorseDetail[競走馬詳細画面\n/horses/horse]
    RaceResultEdit -->|馬名リンク| HorseDetail
    Nav -->|Horses| HorsesIndex[競走馬検索画面\n/horses]
    HorsesIndex -->|馬名リンク| HorseDetail
    Nav -->|Ticket Stats| TicketStats[馬券種別成績画面\n/tickets/stats]
    Nav -->|Insights| Insights[振り返り画面\n/insights]
    Insights -->|直近サンプル一覧の行クリック| RaceDetail
```
