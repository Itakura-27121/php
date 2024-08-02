<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf870Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「配送・締時間設定(基本)」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf870/ と対応。
 *
 * TODO: 以降は、以下の手順での作業を「推奨」します
 * TODO: ・「CTPファイル＆CSSファイル」だけを修正し、CTPファイルに書いたダミー値で見た目だけ作成 → コミット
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
 * @version  Rev 24.7.4   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 川村
 */
class Tmf870Controller extends BaseAspitMasterController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '24.7.4';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** 初期ロード件数。TODO:スマートフォンの無限スクロールが無ければ不要。画面デザインに合わせて要調整 */
    const FIRST_LOAD_COUNT = 50;
    //TODO: 不要な場合は削除してください
    /** ダウンロード履歴表示日数　直近3日 */
    const DOWNLOAD_HISTORY_KEEP_DAYS = 3;
    //TODO: 不要な場合は削除してください
    /** アップロード履歴表示件数　直近100件 */
    const UPLOAD_HISTORY_LIMIT_COUNT = 100;
    //TODO: 不要な場合は削除してください
    /** 帳票履歴表示日数　直近7日 */
    const PREVIEW_HISTORY_KEEP_DAYS = 7;
    //TODO: 使わない定数は削除すること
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
        $this->AspitAuth->disableSmartphone();
    }

    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/master/tmf870/index で呼ばれる。
     */
    public function index()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tmf870Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13084, 0);

            //・変数初期化処理
            //TODO: 必要に応じて、$this->request からの入力受け取りなど
            $dao = new Tmf870Dao($this);
            //TODO: スマートフォンの無限スクロールがない場合、PAGE_LIMIT_DEFAULTに固定で良い。
            if ($this->isSmartphone()) {
                $pageLimit = self::FIRST_LOAD_COUNT;
            } else {
                $pageLimit = self::PAGE_LIMIT_DEFAULT;
            }

            //・必須マスタ存在チェック
            //TODO: 店舗セレクトがある場合に店舗リストの存在チェックなど
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            if (!$this->isTenpo()) {
                //-->店舗リストの存在チェック
                if (!$dao->selectExistTenpoList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                    return;
                }
            }

            //・設定リストの取得
            //TODO: 画面表示に必要な情報の取得など必要に応じて
            $settingList = $dao->selectSettingList();

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmf870', 'loadMeisai');
            $this->addJsUrlParameter('URL_GET_VALIDATION_UPDATE_HAISOU', 'tmf870', 'getValidationUpdateHaisou');
            $this->addJsUrlParameter('URL_GET_VALIDATION_UPDATE_SHIME_TIME', 'tmf870', 'getValidationUpdateShimeTime');
            $this->addJsUrlParameter('URL_GET_VALIDATION_DELETE_HAISOU', 'tmf870', 'getValidationDeleteHaisou');
            $this->addJsUrlParameter('URL_GET_VALIDATION_DELETE_SHIME_TIME', 'tmf870', 'getValidationDeleteShimeTime');
            $this->addJsUrlParameter('URL_UPDATE_HAISOU', 'tmf870', 'updateHaisou');
            $this->addJsUrlParameter('URL_UPDATE_SHIME_TIME', 'tmf870', 'updateShimeTime');
            $this->addJsUrlParameter('URL_DELETE_HAISOU', 'tmf870', 'deleteHaisou');
            $this->addJsUrlParameter('URL_DELETE_SHIME_TIME', 'tmf870', 'deleteShimeTime');
            $this->addJsUrlParameter('URL_LOAD_LAYER_HAISOU', 'tmf870', 'loadLayerHaisou');
            $this->addJsUrlParameter('URL_LOAD_LAYER_SHIME_TIME', 'tmf870', 'loadLayerShimeTime');

            //TODO: 注）以下の定数は共通側で準備されます
            //TODO: ・PROGRAMID、BASE_DATE、FC_MODE、KIGYO_TENPO、TENPO_KUBUN、isAspit、isTenpo、isDebug
            $this->addJsNumberParameter('minAmount', $settingList['数量最小値']);
            $this->addJsNumberParameter('maxAmount', $settingList['数量最大値']);

            //・画面固有View変数の初期化
            //TODO: index.ctpに渡す値を指定
            $this->set(compact('settingList', 'pageLimit'));
        } catch (AspitException $e) {
            $this->logger->error('Tmf870Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf870/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tmf870Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'page'           => 1,
        ];
        $dao = new Tmf870Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                //TODO: ワークデータ登録処理
                $this->logger->debug('Tmf870Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData);

                //・初回は１ページ目を表示（更新・削除後の再描画はページを保持する）
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = (int)$requestData['page'];
            } else {
                //・ワークデータ更新
                //TODO: ワークデータ更新は不要のはず
                $this->logger->debug('Tmf870Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータ更新');
                $dao->updateWorkByRequestData($createDateTime, $requestData);

                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Tmf870Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf870Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * 配送更新前チェック結果取得。
     *
     * URL:/ASPIT_BASE/food/master/tmf870/getValidationUpdateHaisou で呼ばれる。
     */
    public function getValidationUpdateHaisou()
    {
        $this->logger->operation('配送更新前チェック結果取得');
        $this->logger->debug('Tmf870Controller->getValidationUpdateHaisou：配送更新前チェック結果取得' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'rowNumber'      => 0,
        ];
        $dao = new Tmf870Dao($this);

        try {
            //TODO: 返却データの取得
            //TODO:  JSでアラート表示なし："valid", アラート表示しないので空文字で良い
            //TODO:  JSで確認アラート表示："confirm", 更新してよいかの確認文言
            //TODO:  JSでアラート表示　　："alert", ～のため更新できません的な文言
            //[$alertType, $resultMessage] = $dao->selectValidationUpdateHaisou($requestData);


            //TODO ↓ダミー
            //[$alertType, $resultMessage] = ["valid", ""];
            [$alertType, $resultMessage] = ["confirm", $this->getMessage(CODE_CONFIRM_UPDATE)];
            //[$alertType, $resultMessage] = ["alert", $this->getMessage(CODE_UPDATE_FAILED)];

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf870Controller->getValidationUpdateHaisou：配送更新前チェック結果取得エラー', $e);
            $alertType = "error";
            $resultMessage = $this->getMessage($e->getCode());
        }

        //・JSON形式で結果返却
        $this->set(compact('alertType', 'resultMessage'));
    }

    /**
     * 締時間更新前チェック結果取得。
     *
     * URL:/ASPIT_BASE/food/master/tmf870/getValidationUpdateShimeTime で呼ばれる。
     */
    public function getValidationUpdateShimeTime()
    {
        $this->logger->operation('締時間更新前チェック結果取得');
        $this->logger->debug('Tmf870Controller->getValidationUpdateShimeTime：締時間更新前チェック結果取得' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'rowNumber'      => 0,
        ];
        $dao = new Tmf870Dao($this);

        try {
            //TODO: 返却データの取得
            //TODO:  JSでアラート表示なし："valid", アラート表示しないので空文字で良い
            //TODO:  JSで確認アラート表示："confirm", 更新してよいかの確認文言
            //TODO:  JSでアラート表示　　："alert", ～のため更新できません的な文言
            //[$alertType, $resultMessage] = $dao->selectValidationUpdateShimeTime($requestData);

            //TODO ↓ダミー
            [$alertType, $resultMessage] = ["valid", ""];
            //[$alertType, $resultMessage] = ["confirm", $this->getMessage(CODE_CONFIRM_UPDATE)];
            //[$alertType, $resultMessage] = ["alert", $this->getMessage(CODE_UPDATE_FAILED)];

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf870Controller->getValidationUpdateShimeTime：締時間更新前チェック結果取得エラー', $e);
            $alertType = "error";
            $resultMessage = $this->getMessage($e->getCode());
        }

        //・JSON形式で結果返却
        $this->set(compact('alertType', 'resultMessage'));
    }

    /**
     * 配送削除前チェック結果取得。
     *
     * URL:/ASPIT_BASE/food/master/tmf870/getValidationDeleteHaisou で呼ばれる。
     */
    public function getValidationDeleteHaisou()
    {
        $this->logger->operation('配送削除前チェック結果取得');
        $this->logger->debug('Tmf870Controller->getValidationDeleteHaisou：配送削除前チェック結果取得' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'rowNumber'      => 0,
        ];
        $dao = new Tmf870Dao($this);

        try {
            //TODO: 返却データの取得
            //TODO:  JSでアラート表示なし："valid", アラート表示しないので空文字で良い
            //TODO:  JSで確認アラート表示："confirm", 更新してよいかの確認文言
            //TODO:  JSでアラート表示　　："alert", ～のため更新できません的な文言
            //[$alertType, $resultMessage] = $dao->selectValidationDeleteHaisou($requestData);

            //TODO ↓ダミー
            //[$alertType, $resultMessage] = ["valid", ""];
            //[$alertType, $resultMessage] = ["confirm", $this->getMessage(CODE_CONFIRM_DELETE)];
            [$alertType, $resultMessage] = ["alert", $this->getMessage(CODE_DELETE_FAILED)];

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf870Controller->getValidationDeleteHaisou：配送削除前チェック結果取得エラー', $e);
            $alertType = "error";
            $resultMessage = $this->getMessage($e->getCode());
        }

        //・JSON形式で結果返却
        $this->set(compact('alertType', 'resultMessage'));
    }

    /**
     * 締時間削除前チェック結果取得。
     *
     * URL:/ASPIT_BASE/food/master/tmf870/getValidationDeleteShimeTime で呼ばれる。
     */
    public function getValidationDeleteShimeTime()
    {
        $this->logger->operation('締時間削除前チェック結果取得');
        $this->logger->debug('Tmf870Controller->getValidationDeleteShimeTime：締時間削除前チェック結果取得' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'rowNumber'      => 0,
        ];
        $dao = new Tmf870Dao($this);

        try {
            //TODO: 返却データの取得
            //TODO:  JSでアラート表示なし："valid", アラート表示しないので空文字で良い
            //TODO:  JSで確認アラート表示："confirm", 更新してよいかの確認文言
            //TODO:  JSでアラート表示　　："alert", ～のため更新できません的な文言
            //[$alertType, $resultMessage] = $dao->selectValidationDeleteShimeTime($requestData);

            //TODO ↓ダミー
            //[$alertType, $resultMessage] = ["valid", ""];
            //[$alertType, $resultMessage] = ["confirm", $this->getMessage(CODE_CONFIRM_DELETE)];
            [$alertType, $resultMessage] = ["alert", $this->getMessage(CODE_DELETE_FAILED)];

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf870Controller->getValidationDeleteShimeTime：締時間削除前チェック結果取得エラー', $e);
            $alertType = "error";
            $resultMessage = $this->getMessage($e->getCode());
        }

        //・JSON形式で結果返却
        $this->set(compact('alertType', 'resultMessage'));
    }

    /**
     * 配送更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf870/updateHaisou で呼ばれる。
     */
    public function updateHaisou()
    {
        $this->logger->operation('配送更新処理');
        $this->logger->debug('Tmf870Controller->updateHaisou：配送更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'rowNumber'      => 0,
        ];
        $dao = new Tmf870Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        try {
            //・ワークデータ更新
            $this->logger->debug('Tmf870Controller->updateHaisou：[WZ_PHPプロトタイプ用]ワークデータ更新');
            $dao->updateWorkByRequestData($createDateTime, $requestData);

            //・トランザクションテーブルの更新
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $resultMessage = $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                //TODO: 更新処理を実行
                //TODO: マスタ更新 → プロシージャ呼び出し → エラーの場合ロールバックかつメッセージ返却
                return ""; //$dao->updateHaisou($requestData, $updateDateTime);
            }, $dao->getConnectionNo());

            if (!$this->notEmpty($resultMessage)) {
                //更新成功
                $this->logger->debug('Tmf870Controller->updateHaisou：配送更新処理成功');
                $resultCode = CODE_UPDATE_SUCCESSFUL;
                $resultMessage = $this->getMessage($resultCode);
                $resultMessage .= "\n\n登録内容を確認するには\n上の「配送確認カレンダ」を押してください。";
            } else {
                //更新失敗（チェックNG）
                $this->logger->debug('Tmf870Controller->updateHaisou：配送更新処理失敗');
                $resultCode = CODE_UPDATE_FAILED;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmf870Controller->updateHaisou：配送更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 締時間更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf870/updateShimeTime で呼ばれる。
     */
    public function updateShimeTime()
    {
        $this->logger->operation('締時間更新処理');
        $this->logger->debug('Tmf870Controller->updateShimeTime：締時間更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'rowNumber'      => 0,
        ];
        $dao = new Tmf870Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        try {
            //・ワークデータ更新
            $this->logger->debug('Tmf870Controller->updateShimeTime：[WZ_PHPプロトタイプ用]ワークデータ更新');
            $dao->updateWorkByRequestData($createDateTime, $requestData);

            //・トランザクションテーブルの更新
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $resultMessage = $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                //TODO: 更新処理を実行
                //TODO: マスタ更新 → プロシージャ呼び出し → エラーの場合ロールバックかつメッセージ返却
                return ""; //$dao->updateShimeTime($requestData, $updateDateTime);
            }, $dao->getConnectionNo());

            if (!$this->notEmpty($resultMessage)) {
                //更新成功
                $this->logger->debug('Tmf870Controller->updateShimeTime：締時間更新処理成功');
                $resultCode = CODE_UPDATE_SUCCESSFUL;
                $resultMessage = $this->getMessage($resultCode);
                $resultMessage .= "\n\n登録内容を確認するには\n上の「配送確認カレンダ」を押してください。";
            } else {
                //更新失敗（チェックNG）
                $this->logger->debug('Tmf870Controller->updateShimeTime：締時間更新処理失敗');
                $resultCode = CODE_UPDATE_FAILED;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmf870Controller->updateShimeTime：締時間更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 削除処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf870/deleteHaisou で呼ばれる。
     */
    public function deleteHaisou()
    {
        $this->logger->operation('配送削除処理');
        $this->logger->debug('Tmf870Controller->deleteHaisou：配送削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'rowNumber'      => 0,
        ];
        $dao = new Tmf870Dao($this);

        //・削除処理
        try {
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $resultMessage = $this->transaction(function () use ($dao, $requestData) {
                //TODO: 削除処理を実行
                //TODO: マスタ削除 → プロシージャ呼び出し → エラーの場合ロールバックかつメッセージ返却
                return ""; // $dao->deleteHaisou($requestData);
            }, $dao->getConnectionNo());

            if (!$this->notEmpty($resultMessage)) {
                //削除成功
                $this->logger->debug('Tmf870Controller->deleteHaisou：配送削除処理成功');
                $resultCode = CODE_DELETE_SUCCESSFUL;
                $resultMessage = $this->getMessage($resultCode);
            } else {
                //削除失敗（チェックNG）
                $this->logger->debug('Tmf870Controller->deleteHaisou：配送削除処理失敗');
                $resultCode = CODE_UPDATE_FAILED;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmf870Controller->deleteHaisou：配送削除処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 削除処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf870/deleteShimeTime で呼ばれる。
     */
    public function deleteShimeTime()
    {
        $this->logger->operation('締時間削除処理');
        $this->logger->debug('Tmf870Controller->deleteShimeTime：締時間削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'rowNumber'      => 0,
        ];
        $dao = new Tmf870Dao($this);

        //・削除処理
        try {
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $resultMessage = $this->transaction(function () use ($dao, $requestData) {
                //TODO: 削除処理を実行
                //TODO: マスタ削除 → プロシージャ呼び出し → エラーの場合ロールバックかつメッセージ返却
                return ""; // $dao->deleteShimeTime($requestData);
            }, $dao->getConnectionNo());
            if (!$this->notEmpty($resultMessage)) {
                //削除成功
                $this->logger->debug('Tmf870Controller->deleteHaisou：締時間削除処理成功');
                $resultCode = CODE_DELETE_SUCCESSFUL;
                $resultMessage = $this->getMessage($resultCode);
            } else {
                //削除失敗（チェックNG）
                $this->logger->debug('Tmf870Controller->deleteHaisou：締時間削除処理失敗');
                $resultCode = CODE_UPDATE_FAILED;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmf870Controller->deleteShimeTime：締時間削除処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 配送設定レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf870/loadLayerHaisou で呼ばれる。
     */
    public function loadLayerHaisou()
    {
        $this->logger->operation('配送設定レイヤHTML読み込み処理');
        $this->logger->debug('Tmf870Controller->loadLayerHaisou：配送設定レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
        ];
        $dao = new Tmf870Dao($this);
        $leadTimeList = [];
        $pickingList = [];
        $targetInfoData = [];
        $parentData = [];
        $rowData = [];

        try {
            //TODO: 画面表示に必要な情報の取得
            //TODO: ・リードタイムセレクトボックス
            //TODO: ・ピッキング日セレクトボックス
            for ($i = 0; $i <= 7; $i++) {
                //$i=0は、一括反映用
                $leadTimeList[$i] = $this->getWeekdaysList($i);
                $pickingList[$i] = $this->getWeekdaysList($i, 7);
            }
            //TODO: ・選択した締時間設定のキー情報
            //TODO: ・選択した締時間設定の上位設定
            //TODO: ・選択した締時間設定の個別設定
            $targetInfoData = $dao->selectTargetInfo($requestData);
            $parentData = $dao->selectParentData($requestData);
            $rowData = $dao->selectSingleRowMeisai($requestData);

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf870Controller->loadLayerHaisou：配送設定レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'requestData', 'targetInfoData', 'parentData', 'rowData', 'leadTimeList', 'pickingList'));
    }

    /**
     * 締時間設定レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf870/loadLayerShimeTime で呼ばれる。
     */
    public function loadLayerShimeTime()
    {
        $this->logger->operation('締時間設定レイヤHTML読み込み処理');
        $this->logger->debug('Tmf870Controller->loadLayerShimeTime：締時間設定レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
        ];
        $dao = new Tmf870Dao($this);
        $targetInfoData = [];
        $parentData = [];
        $rowData = [];
        $shimeTimeList = [];

        try {
            //TODO: 画面表示に必要な情報の取得
            //TODO: ・選択した締時間設定のキー情報
            //TODO: ・選択した締時間設定の上位設定
            //TODO: ・選択した締時間設定の個別設定
            $targetInfoData = $dao->selectTargetInfo($requestData);
            $parentData = $dao->selectParentData($requestData);
            $rowData = $dao->selectSingleRowMeisai($requestData);
            $shimeTimeList = ['' => ''] + $this->getShimeTimeList();

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf870Controller->loadLayerShimeTime：締時間設定レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'requestData', 'targetInfoData', 'parentData', 'rowData', 'shimeTimeList'));
    }

    /**
     * 締時間リストの取得処理。
     *
     * TODO 一旦作成
     * TODO Daoにも同じもの有り
     *
     * @param string $end      切替時刻
     * @param int    $interval 間隔（分）
     * @return array 締時間リスト
     */
    private function getShimeTimeList(string $end = '04:00', int $interval = 30): array
    {
        $timeArray = [];
        $endTime = date_create_immutable($end);
        $currentTime = $endTime->modify("+$interval minutes");
        $endTime = $endTime->modify('+1 day');

        while ($currentTime <= $endTime) {
            $time = $currentTime->format('H:i');
            $hour = (int)$currentTime->format('H');
            $formatTime = $time <= $end ? sprintf("%02d:%s (%s)", $hour + 24, $currentTime->format('i'), $time) : $time;
            $timeArray[$time] = $formatTime;
            $currentTime = $currentTime->modify("+$interval minutes");
        }
        return $timeArray;
    }

    /**
     * リードタイムリスト・ピッキングリストの取得処理。
     *
     * TODO 一旦作成
     * TODO Daoにも同じもの有り
     *
     * @param int $weekday 基準曜日（1：日～7：土）、0の場合「（曜日）」は付与しない。
     * @param int $days    表示日数（7 or 14）
     * @return array 締時間リスト
     */
    private function getWeekdaysList(int $weekday = 0, int $days = 14): array
    {
        $baseOptions = [
            -1 => "",
            0  => "当日",
            1  => "前日",
            2  => "２日前",
            3  => "３日前",
            4  => "４日前",
            5  => "５日前",
            6  => "６日前",
            7  => "７日前",
            8  => "８日前",
            9  => "９日前",
            10 => "１０日前",
            11 => "１１日前",
            12 => "１２日前",
            13 => "１３日前",
            14 => "１４日前"
        ];
        $result = [];
        if ($weekday === 0) {
            //内容はそのまま
            $result = $baseOptions;
        } else {
            //基準曜日に対しての曜日を付与する
            foreach ($baseOptions as $key => $value) {
                if ($key < 0) {
                    $result[$key] = $value;
                } else {
                    $result[$key] = $value . '（' . DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)(($weekday - ($key % 7) + 6) % 7 + 1)) . '）';
                }
            }
        }
        foreach ($result as $key => $value) {
            if ($key > $days) {
                unset($result[$key]);
            }
        }
        return $result;
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event): ?Response
    {
        return parent::beforeRender($event);
    }

    //region 画面の仕様に合わせて実装が必要な３～４メソッド

    /**
     * 企業店舗選択の返却。
     *
     * ※M_店舗仕入先選択とM_仕入先営業所設定を参照。
     *
     * @return string 企業店舗選択。
     * @see BaseAspitFoodController
     */
    public function getKigyoTenpo(): string
    {
        return KigyoTenpoSelection::KIGYO_SELECTION;
    }

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        return FcMode::NORMAL;
    }

    /**
     * 抽出店舗区分の返却。
     *
     * @return string 抽出店舗区分。
     * @see BaseAspitFoodController
     */
    public function getTenpoKubun(): string
    {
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
        }
        return $this->baseDate;
    }

    //endregion
}
