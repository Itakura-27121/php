#勤怠テーブル更新用共通関数(.NET)使用方法

このファイルは.NETの「Common\Kintai2Batch」
をPHPから使用する方法を説明します。

##注意点
・ローカルで起動させたい場合、Cドライブ直下に「SRC」フォルダを作成し、
開発と同じようなフォルダ構成(全部は不要)にしたうえで、
「src\BATCH\AspitBatchStartService\AspitBatchStartService.exe」
を起動させる。
※バッチ起動を拾うための常時起動バッチ

・このバッチを使用する際には、
一度の非同期通信中にタイムアウトが発生するかもしれないので、
「バッチを起動する処理」と
「バッチの終了を確認する処理」
を行う度に非同期通信をする必要があります。
特に「バッチの終了を確認する処理」は確認する度に非同期通信を行います。

##概要
１．画面側Javascriptからバッチを起動するための非同期通信開始
２．画面側コントローラーで使用する引数を用意(daoとPersonalCostCriteria)
３．共通側コントローラーのバッチ起動を行う関数(kickExeKintai2Batch)に対して、 ２で用意した引数を使用
４．バッチ起動を行う関数から配列[shoriId][batchId]を取得
５．１で使用した非同期通信のSuccess処理に[shoriId][batchId]を引数に バッチの終了を確認する関数(Aspit.prototype.waitProcessing)を使用
６．バッチの終了を確認する関数から勤怠共通の結果値を取得

##JavaScript

参考：asLoadCommonFunctionKintaiBatch(KintaiCommonFunction.js)

###１．検索条件作成
引数用の検索条件を作成

作成日時
、企業CD
、社員CD
、年月日
、打刻区分
、打刻時間

、まるめ時間
、カウント
、店舗CD

、起動区分 1:勤怠関連 2:タイムレコーダー関連 ※新しい引数

例：

    var xMergeData = [
        {"name": "createDateTime", "value": $("#createDateTime").val()}
        ,
        {"name": "kigyoCode", "value": $("#kigyoCode").val()}
        ,
        {"name": "shainCode", "value": $("#shainCode").val()}
        ,
        {"name": "nengappi", "value": $("#nengappi").val()}
        ,
        {"name": "stampKubun", "value": $("#stampKubun").val()}
        ,
        {"name": "stampTime", "value": $("#stampTime").val()}
        ,
        {"name": "roundTime", "value": $("#roundTime").val()}
        ,
        {"name": "count", "value": $("#count").val()}
        ,
        {"name": "tenpoCode", "value": $("#tenpoCode").val()}
        ,
        {"name": "exeStartKubun", "value": 1}
    ];
    var xData = aspit.getFormData(null, xMergeData, null);

###２．非同期通信

バッチ起動を行うための非同期通信を作成

例：

    aspit.ajaxJSON({
        name: "asLoadCommonFunctionKintaiBatch"
        , url: URL_KINTAI_BATCH
        , data: xData
        , success: function (json) {
            // 正常系処理
            //バッチ終了確認処理

        }
        , error: function () { // Ajaxエラー時処理
            //失敗
        }
    });

###３．バッチ起動成功時の処理

バッチ起動成功時の処理として、バッチが終了したか確認する処理を作成
※２．の「//バッチ終了確認処理」に作成する処理
バッチ終了を確認するための「batchId」と
バッチ終了を確認した後、結果値を取得するための「shoriId」を渡す

例：

    var xMergeData = [
        {"name": "shoriId", "value": json.shoriId}
        ,
        {"name": "batchId", "value": json.batchId}
    ];

    window.setTimeout(function () {
        //2000ミリ秒後にチェック処理実行
        //afCheckBatchFinish(xMergeData);
        var xData = aspit.getFormData(null, xMergeData, null);
        var xParameterMap = {
            name: "asLoadCommonFunctionKintaiBatch"
            , url: URL_WAIT_KINTAI_COMMON_BATCH
            , interval: 2000
            , data: xData
            , success: asLoadCommonFunctionKintaiBatch_Success
            , error: asLoadCommonFunctionKintaiBatch_Failed
        };
        //Batch終了確認関数
        Aspit.prototype.waitProcessing (xParameterMap);
    }, 2000);

###４．バッチ終了確認後の処理
バッチの処理終了を確認した後に行う処理を作成
※３．の「asLoadCommonFunctionKintaiBatch_Success」 と「asLoadCommonFunctionKintaiBatch_Failed」
に作成する

例；

    function asLoadCommonFunctionKintaiBatch_Success(jsonOfWait) {
        alert(jsonOfWait.resultMessage);
        aspit.closeLoadingWait();
        alert("成功");
    }

    function asLoadCommonFunctionKintaiBatch_Failed(jsonOfWait) {
        aspit.closeLoadingWait();
        alert("失敗");
    }

##コントローラー
参考：insertKintaiBatch(KintaiCommonFunctionController.php)     バッチ起動処理
参考：waitKintaiCommonBatch(KintaiCommonFunctionController.php) バッチ終了確認処理

###１.バッチ起動処理
###１.１．KintaiDaoクラスのインスタンスの作成
「KintaiDao」クラスのインスタンスを作成します。

例：

    $dao = new KintaiDao($this);

###１.２．引数用検索条件の作成
[WB_勤怠実績ﾃﾞｰﾀ更新F]を取得するために、
登録した「作成日時」などを使用して、
「PersonalCostCriteria」クラスのインスタンスを作成します。

例：

    $criteria = new PersonalCostCriteria([
        'createDateTime' => $createDateTime,
        'kigyoCode'      => $kigyoCode,
        'shainCode'      => $shainCode,
        'tenpoCode'      => $tenpoCode,
        'nengappi'       => $nengappi,
        'dakokuKubun'    => $dakokuKubun,
        'dakokuTime'     => $dakokuTime,
        'roundTime'      => $roundTime,
        'count'          => $count,
    ]);

※必要のないものに関しては入れる必要はないです。

最小構成の例：

    $criteria = new PersonalCostCriteria([
        'createDateTime' => $createDateTime,
        'kigyoCode'      => $kigyoCode,
    ]);

###１.３．勤怠共通関数バッチ起動
１．１．と１．２．で作成した、インスタンスを使用して、関数を呼び出します。
戻り値は配列で返ってきます。

     * @return array    [shoriId]      :[L_勤怠共通管理F]のキー項目[処理ID]
     *                  [resultCode]   :結果コード
     *                  [resultMessage]:結果メッセージ
     *                  [batchId]      :[Z_バッチ起動サービス管理]のキー項目[処理ID]

正常終了時は、配列から[shoriId]、[batchId]を取得できます。[resultCode]はCODE_SUCCESSFULです。
異常終了時は、[shoriId]、[batchId]は空です。[resultCode]はCODE_COMMAND_ERRORです。

例：

    $result = $this->kickExeKintai2Batch($dao, $criteria);

###１.４．バッチ起動後処理
取得した[shoriId]、[batchId]を非同期通信の結果として返します。

例：

    //返却形式をJSON指定
    $this->response->type('json');
    //結果返却
    $this->set([
        'shoriId'   => $result['shoriId'],
        'batchId'   => $result['batchId'],
    ]);

###２．バッチ起動確認 + 結果値取得
###２．１．KintaiDaoクラスのインスタンスの作成
「KintaiDao」クラスのインスタンスを作成します。

例：

    $dao = new KintaiDao($this);

###２．２．引数取得
バッチ終了を確認するための「batchId」と
バッチ終了を確認した後、結果値を取得するための「shoriId」を
javaScriptから取得

例：

    $shoriId = $this->request->getData('shoriId');
    $batchId = $this->request->getData('batchId');

###２．３．勤怠共通関数バッチ終了確認
２．１．と２．２．で作成した、インスタンスを使用して、関数を呼び出します。
戻り値は配列で返ってきます。

     * @return array   [resultCode]     :バッチの起動状況(BatchServiceStatus)
     *                  [resultMessage]  :バッチのエラー情報
     *                  [processingRate] :バッチの進捗率
     *                  [finishFlag]     :バッチ終了フラグ True:終了 False:処理中
     *                  [kintaiResult]   :勤怠共通処理結果(KintaiCommonResultCode)
     *                  [errorShainCode] :エラー社員CD(社員単位のエラー時に使用)

バッチ処理が終了したかは[finishFlag]で判断
バッチ処理が終了していない場合、[resultCode]をそのまま返し処理終了
バッチ処理が終了していた場合、[kintaiResult]で結果を判断
※「Enum/KintaiCommonResultCode」を参照
バッチ処理結果によっては、[errorShainCode]にエラーのある社員CDが入る(カンマ繋ぎ)

例：

    //バッチ処理終了確認
    $result = $this->waitBatchFinish($dao,$shoriId, $batchId);

    //処理終了か判断
    if (!$result['finishFlag']){
        //処理終了していない場合

        //返却形式をJSON指定
        $this->response->type('json');

        $this->set([
            'resultCode'      => $result['resultCode'],
            'resultMessage'   => ''
        ]);
        return;
    }

###２．４．呼び出し後の処理
２．３．で取得した[kintaiResult]を使用して、その後の処理を実装してください。

例：

    /* @var KintaiCommonResult $kintaiResult */
    $kintaiResult = $result['kintaiResult'];

    switch($result->getResultCode()){
        case KintaiCommonResultCode::FINISH:
            //正常終了した場合
            break;
        case KintaiCommonResultCode::ERROR_KEY_DUPLICATE:
            //「同一社員、年月日」でシフトがかぶる場合
            break;
        case KintaiCommonResultCode::ERROR_SHIME_FINISH:
            //勤怠締済みの場合
            break;
        case KintaiCommonResultCode::ERROR_NO_DATA_KINTAI:
            //勤怠データが無い場合
            break;
        case KintaiCommonResultCode::ERROR_OUEN_TIME_DUPLICATE:
            //複数の応援データの時間範囲がかぶる場合
            break;
        case KintaiCommonResultCode::ERROR_CHECK_FINISH:
            //確認締済みの場合
            break;
        case KintaiCommonResultCode::ERROR_LACK_PAID_VACATION:
            //有休残日数不足の場合
            break;
        case KintaiCommonResultCode::ERROR_CAN_NOT_MERGE:
            //打刻反映不可（マージできない）の場合
            break;
        case KintaiCommonResultCode::ERROR_DATABASE:
            //DBエラーの場合
            break;
        default:
            //その他エラー
            break;
    }

※画面によっては不要な分岐もあります。
