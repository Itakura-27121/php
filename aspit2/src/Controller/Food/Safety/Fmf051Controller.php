<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\FcMode;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Common\Enum\UserType;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitSafetyController;
use App\Controller\Food\Safety\Dao\Fmf051Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「商品情報登録依頼」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/safety/fmf051/ と対応。
 *
 * @category Controller
 * @version  Rev 23.8.10  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
class Fmf051Controller extends BaseAspitSafetyController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '23.8.10.c';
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
        $this->setIsPopup();
    }


    /**
     * ポップアップ画面初期表示。
     *
     * URL:/ASPIT_BASE/food/safety/fmf051/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('ポップアップ画面初期表示');
        $this->logger->debug('Fmf051Controller->index：ポップアップ画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(22007, 1);

            //・変数初期化処理
            $dao = new Fmf051Dao($this);
            $pageLimit = self::PAGE_LIMIT_DEFAULT;

            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
            if ($this->isAspit()) {
                $minYear = DateTimeUtility::MIN_YEAR;
                $maxYear = DateTimeUtility::MAX_YEAR;
                $handlingDateMinYear = DateTimeUtility::MIN_YEAR;
                $handlingDateMaxYear = DateTimeUtility::MAX_YEAR;
            } else {
                $minYear = date_create()->modify('-2 year')->format('Y');
                $maxYear = date_create()->format('Y');
                $handlingDateMinYear = date_create()->modify('-2 year')->format('Y');
                $handlingDateMaxYear = date_create()->modify('+2 year')->format('Y');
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

            // 利用者区分を取得
            $workUserType = $this->getAspitSession()->workUserType();

            switch ($workUserType) {
                case UserType::HONBU:
                    $notExistTorihikisakiList = $dao->selectNotExistTorihikisakiMaster();
                    if ($notExistTorihikisakiList) {
                        $errorMessage = "取引先連絡先マスタに以下の仕入先が登録されていないため本画面は利用できません。";
                        foreach ($notExistTorihikisakiList as $shiiresaki) {
                            $errorMessage .= "\n 仕入先CD：{$shiiresaki['仕入先CD']} {$shiiresaki['仕入先名称']}";
                        }
                        $this->viewBuilder()->setTemplate('error');
                        $this->set('resultMessage', $errorMessage);
                        $this->logger->operation('取引先連絡先マスタ未設定エラー');
                    }
                    break;
                case UserType::SHIIRE:
                    if (!$dao->selectExistTorihikisakiMaster()) {
                        $this->viewBuilder()->setTemplate('error');
                        $this->set('resultMessage', '取引先連絡先マスタの設定が無いため本画面は利用できません。');
                        $this->logger->operation('取引先連絡先マスタ未設定エラー');
                    }
                    break;
                default:
                    throw new AspitUnexpectedException();
            }

            // 食の安心機能の使用区分チェック
            if (!$dao->selectFDBKubun()) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '食の安心機能を使用しない設定となっています。本画面は利用できません。');
                $this->logger->operation('食の安心機能利用不可エラー');
            }

//            if (!($workUserType === UserType::HONBU || $workUserType === UserType::SHIIRE)) {
//
//            } else {
//                // 取引先連絡先の存在チェック
//                if ($workUserType === UserType::HONBU) {}
//                if (!$dao->selectExistTorihikisakiMaster()) {
//                    $this->viewBuilder()->setTemplate('error');
//                    $this->set('resultMessage', '取引先連絡先マスタの設定が無いため本画面は利用できません。');
//                    $this->logger->operation('取引先連絡先マスタ未設定エラー');
//                }

//            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI_ADDRESS', 'fmf051', 'loadMeisaiAddress');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_SHOKUZAI', 'fmf051', 'loadMeisaiShokuzai');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_MAIL', 'fmf051', 'loadMeisaiMail');
            $this->addJsUrlParameter('URL_UPDATE_RECORDS', 'fmf051', 'updateRecords');
            $this->addJsUrlParameter('URL_INSERT_MAIL', 'fmf051', 'insertMail');

            $this->addJsNumberParameter('WORK_USER_TYPE', $this->getAspitSession()->workUserType());
            $this->addJsNumberParameter('WORK_KIGYO_CODE', $this->getAspitSession()->workComCode());
            $this->addJsNumberParameter('WORK_TENPO_CODE', $this->getAspitSession()->workBrcCode());
            $this->addJsNumberParameter('MIN_YEAR', $minYear);
            $this->addJsNumberParameter('MAX_YEAR', $maxYear);
            $this->addJsNumberParameter('MIN_YEAR_HANDLING_DATE', $handlingDateMinYear);
            $this->addJsNumberParameter('MAX_YEAR_HANDLING_DATE', $handlingDateMaxYear);

            // メール定型文IDを取得
            $phraseNumberList = $dao->selectPhraseNumberList();
            $phraseNumberList += [
                0 => "自由入力"
            ];
            // メール定型文を取得
            $phraseTextList = $dao->selectPhraseTextList();
            $phraseTextList += [
                0 => ""
            ];
            // メーカー名リストを取得（仕入先ログイン時のみ）
            $makerSelect = [];
            if ($workUserType === UserType::SHIIRE) {
                $makerSelect = $dao->selectMakerList();
            }

            $searchFormData = [
                'pageLimit'                     => self::PAGE_LIMIT_DEFAULT,
                'baseDate'                      => date_create_immutable('today')->format(DateTimeUtility::DATE),
                'shokuzaiKubun'                 => 1,
                'shokuzaiCodeMethod'            => CodeMethod::VALUE,
                'JANCodeMethod'                 => CodeMethod::VALUE,
                'shokuzaiNameCondition'         => 1,
                'send-E-mail'                   => 0,
                'relationShohinKbn'             => 2,
                'shiireAchievementsKbn'         => 1,
                'minYear'                       => $minYear,
                'maxYear'                       => $maxYear,
                'handlingDateMinYear'           => $handlingDateMinYear,
                'handlingDateMaxYear'           => $handlingDateMaxYear,
                'phraseNumberList'              => $phraseNumberList,
                'phraseTextList'                => $phraseTextList,
                'makerList'                     => $makerSelect,
            ];

            //・画面固有View変数の初期化
            $this->set(compact('pageLimit', 'searchFormData', 'workUserType'));
        } catch (AspitException $e) {
            $this->logger->error('Fmf051Controller->index：ポップアップ画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf051/loadMeisai_address で呼ばれる。
     */
    public function loadMeisaiAddress()
    {
        $this->logger->operation('連絡先リスト画面HTML読み込み処理');
        $this->logger->debug('Fmf051Controller->loadMeisai_address：連絡先リスト画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));
        $dao = new Fmf051Dao($this);

        // 利用者区分を取得
        $workUserType = $this->getAspitSession()->workUserType();
        $addressList = [];

        $requestData = $this->request->getData();
        $requestData += [
            'makerCode' => ''
        ];

        try {
            //・M_取引先連絡先のレコードを取得
            $this->logger->debug('Fmf051Controller->loadMeisai_address：[M_取引先連絡先]のレコードを取得');
            $addressList = $dao->selectAddressList($requestData);

            if ($workUserType === UserType::HONBU) {
                if ($this->notEmpty($addressList)) {
                    $resultCode = CODE_SUCCESSFUL;
                } else {
                    $resultCode = CODE_NO_RECORD;
                }
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf051Controller->loadMeisai_address：連絡先リスト取得エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'workUserType', 'addressList'));
    }

    /**
     * 食材一覧明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf050/load_meisai_shokuzai で呼ばれる。
     */
    public function loadMeisaiShokuzai()
    {
        $this->logger->operation('食材一覧明細画面HTML読み込み処理');
        $this->logger->debug('Fmf051Controller->loadMeisai_shokuzai：食材一覧明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        $dao = new Fmf051Dao($this);
        $pagingData = new PagingItem();
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'updateFlg'      => '0',
            'kigyo'          => '0',
            'shokuzaiKubun'  => '1',
        ];
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($requestData['updateFlg'] === '0') {
                if ($createDateTime === '') {
                    $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                    $requestData['createDateTime'] = $createDateTime;

                    //・ワークデータを登録
                    $this->logger->debug('Fmf051Controller->loadMeisaiShokuzai：[WM_商品情報登録依頼食材一覧]ワークデータ登録');
                    $dao->insertWorkTable($createDateTime, $requestData);

                    //・初回は１ページ目を表示
                    $pagingData->limit = (int)$requestData['pageLimit'];
                    $pagingData->page = 1;
                } else {
                    //・指定ページへのページネーション
                    $pagingData->limit = (int)$requestData['limit'];
                    $pagingData->page = (int)$requestData['page'];
                }
            } else {
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }
            //・ワークデータのレコードを取得
            $this->logger->debug('Fmf051Controller->loadMeisai：[WM_商品情報登録依頼食材一覧]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
            unset($requestData['page']);
            unset($requestData['limit']);
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf051Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * メール送信待ちリスト明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf050/loadMeisaiMail で呼ばれる。
     */
    public function loadMeisaiMail()
    {
        $this->logger->operation('メール送信待ちリスト画面HTML読み込み処理');
        $this->logger->debug('Fmf051Controller->loadMeisai_shokuzai：メール送信待ちリスト画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        $dao = new Fmf051Dao($this);
        $pagingData = new PagingItem();
        $shiiresakiSelect = [];
        $makerSelect = [];

        $requestData = $this->request->getData();
        $requestData += [
            'makerCode' => ''
        ];

        try {
            if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
                // 仕入先セレクトの内容を取得
                $shiiresakiSelect = $dao->selectShiiresakiList();
            } else {
                $makerSelect = $dao->selectMakerList();
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Fmf051Controller->loadMeisai：[FD_ﾒｰﾙ送信ﾘｽﾄ]のレコードを取得');
            $pagingData = $dao->selectMailList($pagingData, $requestData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf051Controller->loadMeisai：[FD_ﾒｰﾙ送信ﾘｽﾄ]のレコード取得エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'pagingData', 'shiiresakiSelect', 'makerSelect'));
    }

    /**
     * メール送信待ちリスト更新処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf050/updateRecords で呼ばれる。
     */
    public function updateRecords() {
        $this->logger->operation('メール送信待ちリスト更新処理');
        $this->logger->debug('Fmf050Controller->updateRecords：メール送信待ちリスト更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Fmf051Dao($this);

        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $rowCount = $this->transaction(function () use ($dao, $requestData, $createDateTime) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                return $dao->updateTable($updateDateTime, $requestData, $createDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Fmf050Controller->updateRecords：更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Fmf050Controller->updateRecords：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Fmf050Controller->updateRecords：更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * メール送信処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf050/insertMail で呼ばれる。
     */
    public function insertMail() {
        $this->logger->operation('メール登録処理');
        $this->logger->debug('Fmf050Controller->insertMail：メール登録処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Fmf051Dao($this);

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $rowCount = $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                return $dao->insertMail($requestData, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Fmf050Controller->insertMail：登録処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = "メール送信予約が完了しました。<br>※実際にメールが送信されるまでには、多少時間がかかります。";
            } else {
                $this->logger->debug('Fmf050Controller->insertMail：登録対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Fmf050Controller->insertMail：登録処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }


    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event): ?Response
    {
        //・BaseAspitFoodController.phpの処理を呼ぶ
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
