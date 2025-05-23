<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDuplicateException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmfm80Dao;


/**
 * 「APIクライアントマスタ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmfm80/ と対応。
 *
 *
 * TODO: ・「CTPファイル＆CSSファイル＆JSファイル」だけを修正し、見た目の動きを作成＆修正 → コミット
 * TODO: ・「CTPファイル＆Controller」だけを修正し、CTPファイルに書いたダミー値をController側へ引っ越し＆簡単なController処理を実装 → コミット
 * TODO: ・「JSファイル＆Controller」だけを修正し、JSファイルとControllerの入出力を定義 → コミット
 * TODO: ・「Controller＆Dao」だけを修正し、ＤＢ呼び出しの入出力を作成（※ＳＱＬはまだ書かずダミー処理とする） → コミット
 * TODO: ・「Dao」だけを修正し、ＳＱＬを実装 → コミット
 * TODO: ・何かしら実装漏れやミスがあるはずなので修正 → コミット
 * TODO: ※プログラム内の画面数が多い場合は、一度に実装せずに上記の流れを複数回繰り返すこと
 * TODO: ※PHPエラーや警告が無い状態であれば、画面が完成していなくてもマージしても良い。
 * TODO: ※コミットが重なると差分が大きくなるため、適切な頻度でプッシュ～マージを心がける。
 *
 * TODO: 製造に取り掛かる前に…
 * TODO: ・以下のURLから、ソースコードやコメントなどのルールを確認しておくこと
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239299 - コーディング規約/PHP
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/242436 - サンプルコード/PHP
 *
 * @category Controller
 * @version  Rev 2025.5.16 V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） 新規作成 by 高柳
 */
class Tmfm80Controller extends BaseAspitMasterController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '25.5.16';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    //endregion

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    /**
     * 共通で呼び出される初期処理。
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/master/tmfm80/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tmfm80Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(99999, 1);
            //TODO: mainTitleは[MNT_ｻﾌﾞﾀｲﾄﾙ管理].[ﾌﾟﾛｸﾞﾗﾑ名]でなければならないので、通常は上記の引数を修正後に以下を削除すること
            $this->mainTitle = 'APIクライアントマスタ';

            //・変数初期化処理
            $pageLimit = self::PAGE_LIMIT_DEFAULT;


            //・画面JavaScriptの変数初期化用配列への追加
            //TODO: URL以外に文字列や数値など必要に応じて
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmfm80', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_LAYER_INSERT', 'tmfm80', 'loadLayerInsert');
            $this->addJsUrlParameter('URL_LOAD_LAYER_DETAIL', 'tmfm80', 'loadLayerDetail');
            $this->addJsUrlParameter('URL_INSERT_RECORD', 'tmfm80', 'insertRecord');
            $this->addJsUrlParameter('URL_UPDATE_RECORD_STATUS', 'tmfm80', 'updateRecordStatus');
            $this->addJsUrlParameter('URL_UPDATE_RECORD', 'tmfm80', 'updateRecord');
            $this->addJsUrlParameter('URL_DELETE_RECORD', 'tmfm80', 'deleteRecord');

            //TODO: 注）以下の定数は共通側で準備されます
            //TODO: ・PROGRAMID、BASE_DATE、FC_MODE、KIGYO_TENPO、TENPO_KUBUN、isAspit、isTenpo、isDebug

            //・画面固有View変数の初期化
            $this->set(compact('pageLimit'));
        } catch (AspitException $e) {
            $this->logger->error('Tmfm80Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm80/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tmfm80Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
        ];
        $dao = new Tmfm80Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Tmfm80Controller->loadMeisai：[WM_APIクライアントマスタ]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Tmfm80Controller->loadMeisai：[WM_APIクライアントマスタ]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfm80Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * 新規登録レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm80/loadLayerInsert で呼ばれる。
     */
    public function loadLayerInsert()
    {
        $this->logger->operation('新規登録レイヤHTML読み込み処理');
        $this->logger->debug('Tmfm80Controller->loadLayerInsert：新規登録レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmfm80Dao($this);
        $settingList = [];

        try {
            $settingList = $dao->selectSettingList();

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfm80Controller->loadLayerInsert：新規登録レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'settingList'));
    }

    /**
     * 詳細レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm80/loadLayerDetail で呼ばれる。
     */
    public function loadLayerDetail()
    {
        $this->logger->operation('詳細レイヤHTML読み込み処理');
        $this->logger->debug('Tmfm80Controller->loadLayerDetail：詳細レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfm80Dao($this);
        $settingList = [];

        try {
            $settingList = $dao->selectDetailList($requestData);
            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfm80Controller->loadLayerDetail：詳細レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'settingList'));
    }

    /**
     * 登録処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm80/insertRecord で呼ばれる。
     */
    public function insertRecord()
    {
        $this->logger->operation('登録処理');
        $this->logger->debug('Tmfm80Controller->insertRecord：登録処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        //nullの可能性があるcheckboxはデフォルト値設定
        $requestData += ['useSales_loadLayerInsert' => ''];
        // 利用機能を1つの配列にまとめる　※今後利用機能が増えたら、ここに追加すると画面でチェックした項目はすべてINSERTされる
        $requestData += ['utilizationFeatures' => [$requestData['useSales_loadLayerInsert']]];
        $resultData = [];
        $dao = new Tmfm80Dao($this);

        //・登録処理
        try {
            //・トランザクションテーブルへの登録
            $requestData = $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                // M_APIクライアント.クライアント名称 重複チェック(テーブルロック有)
                if ($dao->selectExistsAPIClient($requestData)) {
                    throw new AspitDuplicateException("データが重複するため登録ができませんでした。");
                }
                // M_APIクライアント INSERT実行
                $requestData += ['clientId' => $dao->insertRecordApiClient($requestData, $updateDateTime)];
                // M_APIクライアント利用機能 INSERT実行
                $dao->insertRecordApiClientUtilizationFeatures($requestData, $updateDateTime);
                return $requestData;
            });
            $this->logger->debug('Tmfm80Controller->insertRecord：登録処理成功');
            //画面表示用データ取得
            $resultData = $dao->selectAPIClient($requestData);
            $resultData['利用機能'] = implode(",", $dao->selectUtilizationFeature($requestData));
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = "登録が完了しました。内容は以下の通りとなります。";
        } catch (AspitException $e) {
            $this->logger->error('Tmfm80Controller->insertRecord：登録処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'resultData'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm80/updateRecordStatus で呼ばれる。
     */
    public function updateRecordStatus()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Tmfm80Controller->updateRecord：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfm80Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $this->transaction(function () use ($dao, $requestData, $createDateTime) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                //更新チェックと行ロックの取得
                if (!$dao->validateUpdateDateTime($requestData, $createDateTime)) {
                    throw new AspitNoRecordException();
                }
                //更新
                return $dao->updateRecordStatus($requestData, $updateDateTime);
            }, $dao->getConnectionNo());

            $this->logger->debug('Tmfm80Controller->updateRecord：更新処理成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);

        } catch (AspitException $e) {
            $this->logger->error('Tmfm80Controller->updateRecord：更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = "「他のユーザによりデータが削除または変更されているため、利用停止が行えませんでした。」";
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm80/updateRecord で呼ばれる。
     */
    public function updateRecord()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('更新処理');
        $this->logger->debug('Tmfm80Controller->updateRecord：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $dao = new Tmfm80Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //・ワークデータ更新
            $this->logger->debug('Tmfm80Controller->updateRecord：[WZ_PHPプロトタイプ用]ワークデータ更新');
            $dao->updateWorkByRequestData($createDateTime, $requestData);

            //・トランザクションテーブルの更新
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $rowCount = $this->transaction(function () use ($dao, $createDateTime) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                return $dao->updateRecords($createDateTime, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Tmfm80Controller->updateRecord：更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tmfm80Controller->updateRecord：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmfm80Controller->updateRecord：更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 削除処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm80/deleteRecord で呼ばれる。
     */
    public function deleteRecord()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('削除処理');
        $this->logger->debug('Tmfm80Controller->deleteRecord：削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: $this->request からの入力受け取りなど
        $dao = new Tmfm80Dao($this);

        //・削除処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $this->transaction(function () use ($dao) {
                return $dao->delete();
            }, $dao->getConnectionNo());
            //削除成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmfm80Controller->deleteRecord：削除処理', $e);
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    //region 画面の仕様に合わせて実装が必要な３～４メソッド

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        //TODO: 詳細設計書に合わせて実装してください（詳細設計に記載がない場合、設計担当者に質問してください）
        if ($this->fcMode === NULL) {
            //TODO: 引数依存の場合
            $this->fcMode = $this->getFCModeByRequest();
        }
        return $this->fcMode;
        //TODO: FCModeの指定がない場合（仕入先用画面の場合など）は以下のような固定記述で良い
        //TODO: return FcMode::NORMAL;
    }

    /**
     * 抽出店舗区分の返却。
     *
     * @return string 抽出店舗区分。
     * @see BaseAspitFoodController
     */
    public function getTenpoKubun(): string
    {
        //TODO: 詳細設計書に合わせて実装してください（詳細設計に記載がない場合、設計担当者に質問してください）
        return TenpoKubun::ALL;
    }

    /**
     * 閉店基点日の返却。
     *
     * @return string 閉店基点日。
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            $this->baseDate = date_create_immutable()->format(DateTimeUtility::DATE);
            //TODO: 詳細設計書に合わせて実装してください（詳細設計に記載がない場合、設計担当者に質問してください）
            //TODO: 企業ユーザログオンの場合、決算日を元に閉店基点日を求める以下のような実装も定番
            //$dao = new MKigyoDao($this);
            //try {
            //    $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
            //} catch (AspitException $e) {
            //    $this->baseDate = '';
            //}
        }
        return $this->baseDate;
    }

    //endregion
}
