# Group AIZE連携用API

株式会社トリプルアイズがサービスを展開するAIZEのAPIとの連携用API  
AIZE APIの仕様については別途資料を参照（他社提供ファイル）

## 最大パターン登録数の取得 [GET /api/aize/get-max-number-of-pattern?kigyoCode={kigyoCode}]

企業ごとのマスタ顔画像最大パターン登録数を取得する。

+ Parameters
    + kigyoCode: 99999999 (number, required) - 企業コード

+ Response 200 (application/json)
    + Attributes
        + result: true (boolean) - 処理成否
        + errorCode: 1 (number) - エラーコード（異常時のみ）
        + resultMessage: ` ` (string) - 結果メッセージ
        + maxNumberOfPattern: 1 (number) - 最大パターン登録数（正常時のみ）

## 認証 [POST /api/aize/identify]

撮影した顔画像での顔認証を試みる。認証結果を返却

+ Request (multipart/form-data)
    + Attributes
        + face: face (required) - 撮影した顔画像のバイナリ
        + kigyoCode: 99999999 (number, required) - 企業コード
        + shainCode: 99999999 (number, optional) - 社員コード（従業員選択時のみ）

+ Response 200 (application/json)
    + Attributes
        + result: true (boolean) - 処理成否
        + errorCode: 1 (number) - エラーコード（異常時のみ）
        + resultMessage: ` ` (string) - 結果メッセージ
        + shainCode: 99999999 (number) - 社員コード（正常時のみ）
        + identificationId: ` ` (string) - 認証ID（正常時のみ）

## マスタ顔画像登録 [POST /api/aize/create-person]

マスタ顔画像の新規登録を要求する。処理結果を返却

+ Request (multipart/form-data)
    + Attributes
        + face: face (string, required) - 撮影した顔画像のバイナリ
        + kigyoCode: 99999999 (number, required) - 企業コード
        + shainCode: 99999999 (number, required) - 社員コード

+ Response 200 (application/json)
    + Attributes
        + result: true (boolean) - 処理成否
        + errorCode: 1 (number) - エラーコード（異常時のみ）
        + resultMessage: ` ` (string) - 結果メッセージ

## マスタ顔画像削除 [POST /api/aize/delete-person]

登録されたマスタ顔画像の削除を要求する。処理結果を返却

+ Request (application/json)
    + Attributes
        + kigyoCode: 99999999 (number, required) - 企業コード
        + shainCode: 99999999 (number, required) - 社員コード
        + patternId: 1 (number, required) - パターンID

+ Response 200 (application/json)
    + Attributes
        + result: true (boolean) - 処理成否
        + errorCode: 1 (number) - エラーコード（異常時のみ）
        + resultMessage: ` ` (string) - 結果メッセージ

## マスタ顔画像取得 [GET /api/aize/get-person-image?kigyoCode={kigyoCode}&shainCode={shainCode}&patternId={patternId}]

登録されたマスタ顔画像を取得する。アスピットファイルサーバ上のファイルパスを返却

+ Parameters
    + kigyoCode: 99999999 (number, required) - 企業コード
    + shainCode: 99999999 (number, required) - 社員コード
    + patternId: 1 (number, required) - パターンID

+ Response 200 (application/json)
    + Attributes
        + result: true (boolean) - 処理成否
        + errorCode: 1 (number) - エラーコード（異常時のみ）
        + resultMessage: ` ` (string) - 結果メッセージ
        + fileUrl: http://aspitapdev2012/AspFileBackup/TBF380/99999999/person/9c3c134f-7eb8-454d-94c9-c8b56d7dd43b.jpeg (string) - ファイルパス

## 打刻時顔画像取得 [GET /api/aize/get-identify-image?kigyoCode={kigyoCode}&shainCode={shainCode}&identificationDateTime={identificationDateTime}]

登録された打刻時顔画像を取得する。処理結果を返却

+ Parameters
    + kigyoCode: 99999999 (number, required) - 企業コード
    + shainCode: 99999999 (number, required) - 社員コード
    + identificationDateTime: `9999/99/99 99:99:99.999999` (string, required) - 認証日時

+ Response 200 (application/json)
    + Attributes
        + result: true (boolean) - 処理成否
        + errorCode: 1 (number) - エラーコード（異常時のみ）
        + resultMessage: ` ` (string) - 結果メッセージ
        + fileUrl: http://aspitapdev2012/AspFileBackup/TBF380/99999999/identification/9c3c134f-7eb8-454d-94c9-c8b56d7dd43b.jpeg (string) - ファイルパス
