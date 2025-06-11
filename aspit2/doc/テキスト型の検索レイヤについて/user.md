#テキスト型の検索レイヤについて

## 「ユーザ」検索レイヤ

・FCジー・FCザーは加味しない

###・管理者ユーザ

Rev 18.12.25現在、未サポートです。

    [
    'searchUserType' => '検索利用者区分・1:管理者、2:仕入先、3:本部、4:店舗、5:SVR、6:メーカー',
    ]

### ・企業ユーザ

    [
    'searchUserType' => '検索利用者区分・3:本部、4:店舗',
    'requireSafetyModule'   => '食の安心モジュール使用判定条件 0:無、1:有',
    'requireMailAddress'    => 'メールアドレス登録判定条件 0:無、1:有',
    ]

### ・店舗ユーザ

    [
    'searchUserType' => '検索利用者区分・4:店舗',
    'requireSafetyModule'   => '食の安心モジュール使用判定条件 0:無、1:有',
    'requireMailAddress'    => 'メールアドレス登録判定条件 0:無、1:有',
    ]

### ・SVRユーザ

Rev 18.12.25現在、未サポートです。

    [
    'searchUserType' => '検索利用者区分・3:本部、4:店舗、5:SVR',
    ]

### ・仕入先ユーザ

    [
    'searchUserType' => '検索利用者区分・2:仕入先',
    'requireSafetyModule'   => '食の安心モジュール使用判定条件 0:無、1:有',
    'requireMailAddress'    => 'メールアドレス登録判定条件 0:無、1:有',
    ]

### ・メーカーユーザ

    [
    'searchUserType' => '検索利用者区分・6:メーカー',
    'requireSafetyModule'   => '食の安心モジュール使用判定条件 0:無、1:有',
    'requireMailAddress'    => 'メールアドレス登録判定条件 0:無、1:有',
    ]


## 「ユーザ」セレクト

当機能では特別にシングルセレクトに対応する

### ・vValueKey用の識別用キー
    'code' : ﾕｰｻﾞID
    ※'pkey'には対応しない
    
### ・vTextKey用の識別用キー
    'name' : ﾕｰｻﾞ名

### ・仕入先ユーザ

    [
    'requireTohoRebateModule'    => '得意先特別条件モジュール使用判定条件 0:無、1:有',
    ]



## 実装

SelectboxUserDao を参照



