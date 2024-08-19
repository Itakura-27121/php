<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Dao\Food\MControlDao;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf870Dao;
use App\Controller\Food\Master\Item\Tmf870Define;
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
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tmf870Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13084, 0);

            //・変数初期化処理
            $dao = new Tmf870Dao($this);
            $pageLimit = self::PAGE_LIMIT_DEFAULT;

            //・必須マスタ存在チェック
            $criteria = [
                'fcmode'     => $this->getFCMode(),
                'kigyoTenpo' => $this->getKigyoTenpo(),
                'tenpoKubun' => $this->getTenpoKubun(),
                'baseDate'   => $this->getBaseDate()
            ];
            //-->企業リストの存在チェック
            if (!$dao->selectExistKigyoList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                return;
            }
            //-->店舗リストの存在チェック
            if (!$dao->selectExistTenpoList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                return;
            }
            //-->営業所リストの存在チェック
            if (!$dao->selectExistEigyoshoList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '営業所'));
                return;
            }

            //・設定リストの取得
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

            //・画面固有View変数の初期化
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
            'createDateTime'      => '',
            'page'                => 1,
            'customOnly'          => ExistsFilter::ALL,
            'overwriteWithParent' => EnableFilter::DISABLE,
            'activeTenpoOnly'     => ExistsFilter::ALL,
            'searchType'          => Tmf870Define::SEARCH_TYPE_HAISOU,
            'juchuType'           => Tmf870Define::JUCHU_TYPE_NORMAL,
        ];
        $dao = new Tmf870Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];
        $leadTimeList = [];
        $pickingList = [];
        $shimeTimeList = [];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Tmf870Controller->loadMeisai：[WM_配送締時間基本設定]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData + [
                        'kigyoTenpo' => $this->getKigyoTenpo(),
                        'tenpoKubun' => $this->getTenpoKubun(),
                        'baseDate'   => $this->getBaseDate()
                    ]);

                //・初回は検索時の表示件数
                $pagingData->limit = (int)$requestData['pageLimit'];
            } else {
                //・ワークデータ更新なし
                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
            }
            //・更新後の明細再表示にページを維持する／指定ページへのページネーション
            $pagingData->page = (int)$requestData['page'];

            //リードタイムリスト、ピッキング日リスト（曜日ごと）
            for ($i = 1; $i <= 7; $i++) {
                $leadTimeList[$i] = $this->getPreviousDaysList(14, $i);
                $pickingList[$i] = $this->getPreviousDaysList(7, $i);
            }
            //締時間リスト（発注日切替時間から構築）
            $mControlDao = new MControlDao($this);
            $shimeTimeList = ['' => ''] + $this->getShimeTimeList($mControlDao->selectData()['発注日切替時間']);

            //・ワークデータのレコードを取得
            $this->logger->debug('Tmf870Controller->loadMeisai：[WM_配送締時間基本設定]ワークデータのレコードを取得');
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
        $this->set(compact('resultCode', 'requestData', 'pagingData', 'leadTimeList', 'pickingList', 'shimeTimeList'));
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
        $resultType = '';

        try {
            //TODO: 返却データの取得
            //TODO:  JSでアラート表示なし："valid", アラート表示しないので空文字で良い
            //TODO:  JSで確認アラート表示："confirm", 更新してよいかの確認文言
            //TODO:  JSでアラート表示　　："error", ～のため更新できません的な文言
            [$resultType, $resultMessage] = $dao->selectValidationUpdateHaisou($requestData);

        } catch (AspitException $e) {
            $this->logger->error('Tmf870Controller->getValidationUpdateHaisou：配送更新前チェック結果取得エラー', $e);
            $resultMessage = $this->getMessage($e->getCode());
        }

        //・JSON形式で結果返却
        $this->set(compact('resultType', 'resultMessage'));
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
        $resultType = '';

        try {
            //TODO: 返却データの取得
            //TODO:  JSでアラート表示なし："valid", アラート表示しないので空文字で良い
            //TODO:  JSで確認アラート表示："confirm", 更新してよいかの確認文言
            //TODO:  JSでアラート表示　　："error", ～のため更新できません的な文言
            [$resultType, $resultMessage] = $dao->selectValidationUpdateShimeTime($requestData);

        } catch (AspitException $e) {
            $this->logger->error('Tmf870Controller->getValidationUpdateShimeTime：締時間更新前チェック結果取得エラー', $e);
            $resultMessage = $this->getMessage($e->getCode());
        }

        //・JSON形式で結果返却
        $this->set(compact('resultType', 'resultMessage'));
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
        $resultType = '';

        try {
            //TODO: 返却データの取得
            //TODO:  JSでアラート表示なし："valid", アラート表示しないので空文字で良い
            //TODO:  JSで確認アラート表示："confirm", 更新してよいかの確認文言
            //TODO:  JSでアラート表示　　："error", ～のため更新できません的な文言
            [$resultType, $resultMessage] = $dao->selectValidationDeleteHaisou($requestData);

        } catch (AspitException $e) {
            $this->logger->error('Tmf870Controller->getValidationDeleteHaisou：配送削除前チェック結果取得エラー', $e);
            $resultMessage = $this->getMessage($e->getCode());
        }

        //・JSON形式で結果返却
        $this->set(compact('resultType', 'resultMessage'));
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
        $resultType = '';

        try {
            //TODO: 返却データの取得
            //TODO:  JSでアラート表示なし："valid", アラート表示しないので空文字で良い
            //TODO:  JSで確認アラート表示："confirm", 更新してよいかの確認文言
            //TODO:  JSでアラート表示　　："error", ～のため更新できません的な文言
            [$resultType, $resultMessage] = $dao->selectValidationDeleteShimeTime($requestData);

        } catch (AspitException $e) {
            $this->logger->error('Tmf870Controller->getValidationDeleteShimeTime：締時間削除前チェック結果取得エラー', $e);
            $resultMessage = $this->getMessage($e->getCode());
        }

        //・JSON形式で結果返却
        $this->set(compact('resultType', 'resultMessage'));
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
            //・ワークテーブル取得
            //TODO: $workData = $dao->selectWorkByRowNumber($requestData);
            $workData = [];

            //・トランザクションテーブルの更新
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $resultMessage = $this->transaction(function () use ($dao, $requestData, $workData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                //TODO: 更新処理を実行
                //TODO: マスタ更新 → プロシージャ呼び出し → エラーの場合ロールバックかつメッセージ返却
                return $dao->updateHaisou($requestData, $workData, $updateDateTime);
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
            //・ワークテーブル取得
            //TODO: $workData = $dao->selectWorkByRowNumber($requestData);
            $workData = [];

            //・トランザクションテーブルの更新
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $resultMessage = $this->transaction(function () use ($dao, $requestData, $workData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                //TODO: 更新処理を実行
                //TODO: マスタ更新 → プロシージャ呼び出し → エラーの場合ロールバックかつメッセージ返却
                return $dao->updateShimeTime($requestData, $workData, $updateDateTime);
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
     * 配送削除処理。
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
            //・ワークテーブル取得
            //TODO: $workData = $dao->selectWorkByRowNumber($requestData);
            $workData = [];

            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $resultMessage = $this->transaction(function () use ($dao, $requestData, $workData) {
                //TODO: 削除処理を実行
                //TODO: マスタ削除 → プロシージャ呼び出し → エラーの場合ロールバックかつメッセージ返却
                return $dao->deleteHaisou($requestData, $workData);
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
     * 締時間削除処理。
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
            //・ワークテーブル取得
            //TODO: $workData = $dao->selectWorkByRowNumber($requestData);
            $workData = [];

            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $resultMessage = $this->transaction(function () use ($dao, $requestData, $workData) {
                //TODO: 削除処理を実行
                //TODO: マスタ削除 → プロシージャ呼び出し → エラーの場合ロールバックかつメッセージ返却
                return $dao->deleteShimeTime($requestData, $workData);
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
            'isModifyButton' => 0,
            'juchuType'      => Tmf870Define::JUCHU_TYPE_NORMAL,
        ];
        $dao = new Tmf870Dao($this);
        $targetInfo = [];
        $parentData = [];
        $singleData = [];
        $leadTimeList = [];
        $pickingList = [];
        $shimeTimeList = [];

        try {
            //明細で選択したレコードを取得
            $workData = $dao->selectWorkByRowNumber($requestData);

            //表示情報：即受け追加受注の場合に通常受注配送の存在チェック
            if ($requestData['juchuType'] === Tmf870Define::JUCHU_TYPE_ADDITIONAL) {
                if (!$dao->selectExistNormalHaisou($workData)) {
                    //TODO: ここで処理終了し、画面にアラートを出したい
                    //TODO: 「resultType」なるものを追加してjsで分岐？
                    //TODO: 　メッセージ「基本配送が設定されていないため\n即受け追加受注の登録更新処理はできません。」固定 ← jsに記載
                }
            }

            //・選択データの名称取得
            $targetInfo = $dao->selectTargetInfo($workData);

            //・選択した締時間設定の上位設定
            $parentData = $dao->selectParentDataHaisou($requestData, $workData);

            //・選択データの個別設定取得
            $singleData = $dao->selectSingleDataHaisou($requestData, $workData);

            //リードタイムリスト、ピッキング日リスト（曜日ごと）
            for ($i = 0; $i <= 7; $i++) {
                //$i=0は、一括反映用
                $leadTimeList[$i] = $this->getPreviousDaysList(14, $i);
                $pickingList[$i] = $this->getPreviousDaysList(7, $i);
            }
            //締時間リスト（発注日切替時間から構築）
            $mControlDao = new MControlDao($this);
            $shimeTimeList = ['' => ''] + $this->getShimeTimeList($mControlDao->selectData()['発注日切替時間']);

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitException $e) {
            $this->logger->error('Tmf870Controller->loadLayerHaisou：配送設定レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'targetInfo', 'parentData', 'singleData', 'leadTimeList', 'pickingList', 'shimeTimeList'));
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
            'isModifyButton' => 0,
            'juchuType'      => Tmf870Define::JUCHU_TYPE_NORMAL,
        ];
        $dao = new Tmf870Dao($this);
        $targetInfo = [];
        $parentData = [];
        $singleData = [];
        $shimeTimeList = [];

        try {
            //明細で選択したレコードを取得
            $workData = $dao->selectWorkByRowNumber($requestData);

            //表示情報：即受け追加受注の場合に通常受注締時間の存在チェック
            if ($requestData['juchuType'] === Tmf870Define::JUCHU_TYPE_ADDITIONAL) {
                if (!$dao->selectExistNormalShimeTime($workData)) {
                    //TODO: ここで処理終了し、画面にアラートを出したい
                    //TODO: 「resultType」なるものを追加してjsで分岐？
                    //TODO: 　メッセージ「基本配送が設定されていないため\n即受け追加受注の登録更新処理はできません。」固定 ← jsに記載
                }
            }
            $targetInfo = $dao->selectTargetInfo($workData);

            //TODO: ・選択した締時間設定の上位設定
            $parentData = $dao->selectParentData($workData);

            //・選択データの個別設定取得
            $singleData = $dao->selectSingleDataShimeTime($requestData, $workData);

            //締時間リスト（発注日切替時間から構築）
            $mControlDao = new MControlDao($this);
            $shimeTimeList = ['' => ''] + $this->getShimeTimeList($mControlDao->selectData()['発注日切替時間']);

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitException $e) {
            $this->logger->error('Tmf870Controller->loadLayerShimeTime：締時間設定レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'targetInfo', 'parentData', 'singleData', 'shimeTimeList'));
    }

    /**
     * 締時間のリスト取得処理。
     *
     * @param string $switchTime 発注日切替時間
     * @param int    $interval   間隔（分）
     * @return array 締時間リスト
     */
    private function getShimeTimeList(string $switchTime, int $interval = 30): array
    {
        $options = [];
        $endTime = date_create_immutable($switchTime);
        $currentTime = $endTime->modify("+$interval minutes");
        $endTime = $endTime->modify('+1 day');
        while ($currentTime <= $endTime) {
            $time = $currentTime->format('H:i');
            $hour = (int)$currentTime->format('H');
            $formatTime = $time <= $switchTime ? sprintf("%02d:%s (%s)", $hour + 24, $currentTime->format('i'), $time) : $time;
            $options[$time] = $formatTime;
            $currentTime = $currentTime->modify("+$interval minutes");
        }
        return $options;
    }

    /**
     * リードタイム、ピッキング日のリスト取得処理。
     *
     * @param int $days        リストに含める日数
     * @param int $baseWeekday 基準曜日（1：日～7：土）。1～7以外の場合、曜日は付与しない。
     * @return array リードタイムリスト、ピッキングリスト
     */
    private function getPreviousDaysList(int $days, int $baseWeekday = 0): array
    {
        $options = [];
        for ($i = -1; $i <= $days; $i++) {
            switch ($i) {
                case -1:
                    $text = '';
                    break;
                case 0:
                    $text = '当日';
                    break;
                case 1:
                    $text = '前日';
                    break;
                default:
                    $text = mb_convert_kana("{$i}日前", 'n');
                    break;
            }
            if ($i >= 0 && $baseWeekday >= 1 && $baseWeekday <= 7) {
                //"当日"以外に、基準曜日に対しての曜日を付与する
                $text .= '（' . DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)(($baseWeekday - 1 - $i % 7 + 7) % 7 + 1)) . '）';
            }
            $options[$i] = $text;
        }
        return $options;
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
        if ($this->fcMode === NULL) {
            $this->fcMode = $this->getFCModeByRequest();
        }
        return $this->fcMode;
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
