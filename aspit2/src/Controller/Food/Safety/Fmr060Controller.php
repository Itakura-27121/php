<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety;

//インポート
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\UserType;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitSafetyController;
use App\Controller\Food\Safety\Dao\Fmr060Dao;
use Cake\Filesystem\File;
use Cake\Event\Event;
use Cake\Http\Response;
use Exception;

/**
 * 「メニュー別商品情報」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/safety/fmr060/ と対応。
 *
 * @category Controller
 * @version  Rev 23.9.25  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
class Fmr060Controller extends BaseAspitSafetyController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '23.9.25.b';
    /** ダウンロード履歴表示日数　直近3日 */
    const DOWNLOAD_HISTORY_KEEP_DAYS = 3;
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
        $this->AspitAuth->disableTablet();
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/safety/fmr060/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Fmr060Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(22011, 0);

            //・変数初期化処理
            $dao = new Fmr060Dao($this);

            // 画面使用可能チェック
            if (!($this->getAspitSession()->workUserType() === UserType::HONBU
                || $this->getAspitSession()->workUserType() === UserType::TENPO)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '本画面は利用できません。');
            } else {
                // メニュー部門マスタの存在チェック
                if (!$dao->selectExistMasterData('M_ﾒﾆｭｰ部門')) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', 'メニュー部門マスタを登録してください');
                }
                // メニューグループマスタの存在チェック
                if (!$dao->selectExistMasterData('M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ')) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', 'メニューグループマスタを登録してください');
                }
                // 業態マスタの存在チェック
                if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
                    $gyotaiName = [];
                    if (!$dao->selectExistMasterData('M_業態')) {
                        $this->viewBuilder()->setTemplate('error');
                        $this->set('resultMessage', '業態マスタを登録してください');
                    }
                } else {
                    // 店舗ユーザログオン時の業態CD・業態名の取得
                    $gyotaiName = $dao->selectWorkGyotaiName();
                    if (!$gyotaiName) {
                        $this->viewBuilder()->setTemplate('error');
                        $this->set('resultMessage', '業態マスタを登録してください。');
                    }
                }
                // 食の安心機能の使用区分チェック
                if ($dao->selectFDBKubun() !== '1') {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', '食の安心機能を使用しない設定となっています。本画面は利用できません。');
                }
            }

            //・最大年・最小年を取得
            if ($this->isAspit()) {
                $minYear = DateTimeUtility::MIN_YEAR;
                $maxYear = DateTimeUtility::MAX_YEAR;
            } else {
                $minYear = date_create()->modify('-2 year')->format('Y');
                $maxYear = date_create()->modify('+2 year')->format('Y');
            }

            //・必須マスタ存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            if (!$this->isTenpo()) {
                //-->店舗リストの存在チェック
                if (!$dao->selectExistTenpoList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                    return;
                }
            }

            // メニューグループの取得
            $menuGroupList = [0 => '選択無し'];
            $menuGroupList += $dao->selectMenuGroup();
            // メニュー分類1の取得
            $menuCategoryList_1 = [0 => '選択無し'];
            $menuCategoryList_1 += $dao->selectMenuCategory(1);
            // メニュー分類2の取得
            $menuCategoryList_2 = [0 => '選択無し'];
            $menuCategoryList_2 += $dao->selectMenuCategory(2);
            // 原産国コードリストの取得
            $countryList = ['' => '全て'];
            $countryList += $dao->selectCountryList();
            $countryList += ['NULL' => '未入力'];

            // 主原料の遺伝子組換区分の取得
            $geneticRecombinationList = ['' => '全て'];
            $geneticRecombinationList += $dao->selectGeneticRecombinationList();
            $geneticRecombinationList += ['NULL' => '未入力'];
            // アレルギー物質区分の取得
            $allergenKubunList = ['' => '全て'];
            $allergenKubunList += $dao->selectAllergenKubunList();
            $allergenKubunList += [0 => '未入力'];
            // アレルギー物質一覧の取得
            $allergenList = $dao->selectAllergenList();
            // 出力パターン情報の取得
            $outputPattern = $dao->selectOutputPattern();

            // 検索項目の選択肢
            $settingList = [
                'containList'                   => self::getList(),
                'menuGroupList'                 => $menuGroupList,
                'menuCategoryList_1'            => $menuCategoryList_1,
                'menuCategoryList_2'            => $menuCategoryList_2,
                'countryList'                   => $countryList,
                'geneticRecombinationList'      => $geneticRecombinationList,
                'allergenKubunList'             => $allergenKubunList,
                'allergenList'                  => $allergenList,
                'outputPattern'                 => $outputPattern,
            ];

            //検索初期値
            $searchFormData = [
                'minYear'                       => $minYear,
                'maxYear'                       => $maxYear,
                'baseDate'                      => date_create_immutable('today')->format(DateTimeUtility::DATE),
                'displayUnit'                   => 1,
                'menuGroup'                     => 0,
                'menuCodeMethod'                => 1,
                'menuNameCondition'             => 0,
                'shohinNameCondition'           => 0,
                'gensankokuSelect'              => 0,
                'genzairyoCondition'            => 0,
                'genzairyoGensanchiCondition'   => 0,
                'geneticRecombination'          => 0,
                'allergenSelect'                => 9,
                'recipeDeployment'              => 2,
                'gyotaiCode'                    => $gyotaiName['業態CD'] ?? 0,
                'gyotaiName'                    => $gyotaiName['業態名称'] ?? ''
            ];

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_KICK_EXE_DOWNLOAD', 'fmr060', 'kickExeDownload');
            $this->addJsUrlParameter('URL_WAIT_DOWNLOAD', 'fmr060', 'waitDownload');
            $this->addJsUrlParameter('URL_LOAD_HISTORY_LAYER', 'fmr060', 'loadHistoryLayer');
            $this->addJsNumberParameter('MIN_YEAR', $minYear);
            $this->addJsNumberParameter('MAX_YEAR', $maxYear);
            $this->addJsNumberParameter('WORK_USER_TYPE', $this->getAspitSession()->workUserType());

            //・画面固有View変数の初期化
            $this->set(compact('settingList', 'searchFormData'));
        } catch (AspitException $e) {
            $this->logger->error('Fmr060Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * ダウンロード開始処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmr060/kickExeDownload で呼ばれる。
     */
    public function kickExeDownload()
    {
        $this->logger->operation('ダウンロード開始処理');
        $this->logger->debug('Fmr060Controller->kickExeDownload：ダウンロード開始処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'gensankokuNotIncluded' => '0',
            'allergenIncluded'      => '0',
        ];
        $dao = new Fmr060Dao($this);
        $shoriId = '';
        $batchId = '';

        try {
            //・トランザクション処理
            $shoriId = $this->transaction(function () use ($dao, $requestData) {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                //・ワークデータを登録
                $this->logger->debug('Fmr060Controller->kickExeDownload：ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData);
                //・ダウンロードログテーブルに保存
                return $dao->insertDownloadLogTables($createDateTime, $requestData, $this->getProgramId());
            }, $dao->getConnectionNo());

            //・バッチを起動： FMP060/FMP060.exe 処理ID
            $kigyoKubun = $this->getAspitSession()->workUserType();
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'FMP060' . DS . 'FMP060.exe ' . $shoriId . ' ' . $requestData['baseDate'];
            $command .= ' ' . $requestData['displayUnit'] . ' ' . $kigyoKubun . ' ' . $requestData['downloadMode'] . ' ' .$requestData['outputPattern'];
            $this->logger->debug('Fmr060Controller->kickExeDownload：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
            if ($resultCode !== CODE_SUCCESSFUL) {
                //・バッチエラー時、ログから削除
                $dao->deleteDownloadLogTables($shoriId);
            }
        } catch (AspitException $e) {
            $this->logger->error('Fmr060Controller->kickExeDownload：ダウンロード開始処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'batchId', 'shoriId', 'requestData'));
    }

    /**
     * ダウンロード待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmr060/waitDownload で呼ばれる。
     */
    public function waitDownload()
    {
        $this->logger->operation('ダウンロード待ち合わせ処理');
        $this->logger->debug('Fmr060Controller->waitDownload：ダウンロード待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'batchId' => '',
            'shoriId' => '',
        ];
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];
        $dao = new Fmr060Dao($this);

        //・バッチ
        $batchStatus = $this->selectBatchStatus($batchId);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];

        try {
            switch ($resultCode) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    //・処理IDをもとに処理ステータスを取得
                    $status = $dao->selectDownloadStatus($shoriId);
                    break;
                default:
                    //・バッチ起動時に異常終了
                    $status = LStatusCode::NG;
                    //・ダウンロードログテーブルの[処理ｽﾃｰﾀｽ]を999(異常終了)に更新
                    $dao->updateDownloadLogStatus_ProcessingToFailed($shoriId);
                    break;
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmr060Controller->waitDownload：ダウンロード待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }

    /**
     * 履歴レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmr060/loadHistoryLayer で呼ばれる。
     */
    public function loadHistoryLayer()
    {
        $this->logger->operation('履歴レイヤHTML読み込み処理');
        $this->logger->debug('Fmr060Controller->loadHistoryLayer：履歴レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmr060Dao($this);
        $downloadLogList = [];
        $downloadCriteriaList = [];
        $uploadLogList = [];
        $downloadKeepDays = Fmr060Controller::DOWNLOAD_HISTORY_KEEP_DAYS;
        $openTimestamp = date_create_immutable()->getTimestamp();
        $existsProcessing = false;

        try {
            //・ダウンロードログテーブルのレコード取得
            $this->logger->debug('Fmr060Controller->loadHistoryLayer：ダウンロードログテーブルのレコード取得');
            $downloadLogList = $dao->selectDownloadLog($this->getFCMode(), $downloadKeepDays);
            if ($downloadLogList) {
                $this->logger->debug('Fmr060Controller->loadHistoryLayer：ダウンロード検索条件テーブルのレコード取得');
                $downloadCriteriaList = $dao->selectDownloadCriteria($this->getFCMode(), $downloadKeepDays);
            }

            //・現在日時から１時間以内に開始された処理中レコードの有無を判定する
            $borderTimestamp = date_create_immutable('now -1 hour')->getTimestamp();
            foreach ($downloadLogList as $downloadLog) {
                if ($downloadLog['処理ｽﾃｰﾀｽ'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($downloadLog['作成日時'])) {
                    $existsProcessing = true;
                    break;
                }
            }

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmr060Controller->loadHistoryLayer：履歴レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'downloadLogList', 'downloadCriteriaList', 'uploadLogList', 'existsProcessing', 'openTimestamp', 'downloadKeepDays'));
    }

    /**
     * 指定ファイルのダウンロード。
     *
     * URL:/ASPIT_BASE/food/safety/fmr060/downloadFile で呼ばれる。
     *
     * @return Response|null ダウンロードレスポンス
     */
    public function downloadFile(): ?Response
    {
        $this->logger->operation('指定ファイルのダウンロード');
        $this->logger->debug('Fmf050Controller->downloadFile：指定ファイルのダウンロード' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'sourceType' => '',
            'shoriId'    => '',
        ];
        $sourceType = $requestData['sourceType'];
        $shoriId = $requestData['shoriId'];
        $dao = new Fmr060Dao($this);

        try {
            //・処理IDをもとにファイル名・保存先ファイルパスを取得
            if ($sourceType === 'download') {
                list($fileName, $filePath) = $dao->selectDownloadFileInfo($shoriId, $this->getFCMode(), $this->getProgramId());
            } else {
                throw new AspitUnexpectedException();
            }
            $file = new File($filePath);
            if (!$file->exists()) {
                $this->logger->error('Fmf050Controller->downloadFile：ダウンロード失敗：ファイルが見つからないかアクセスできません：' . $filePath);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            }
            //・ダウンロード処理（※ファイル名はRFC 3986 に基づき URL エンコード）
            return $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
        } catch (AspitException $e) {
            $this->logger->error('Fmf050Controller->downloadFile：ダウンロード失敗：', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        } catch (Exception $e) {
            $this->logger->error('Fmf050Controller->downloadFile：ダウンロード失敗：' . $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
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
        return TenpoKubun::TENPO;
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
            $dao = new MKigyoDao($this);
            try {
                $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
            } catch (AspitException $e) {
                $this->baseDate = '';
            }
        }
        return $this->baseDate;
    }

    //endregion

    /**
     * 「値 => テキスト」の一覧の返却。
     * @return array 「値 => テキスト」の一覧。
     */
    private static function getList(): array
    {
        return [
            0 => '全て含む',
            1 => 'いずれかを含む',
            2 => '含まない'
        ];
    }

}
