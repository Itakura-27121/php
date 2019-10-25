<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Uriage;

//インポート
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Dao\Food\MTableStoragePeriodManagementDao;
use App\Common\Dao\Food\WBatchCriteriaDao;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\Food\ReferLimitDate;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitUriageController;
use App\Controller\Food\Uriage\Dao\Tarc50Dao;
use Cake\Core\Exception\Exception;
use Cake\Event\Event;
use Cake\Http\Response;

/**
 * 「Excel帳票出力(画面)」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/uriage/tarc50/ と対応。
 *
 * @category Controller
 * @version  Rev 18.7.30  \No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) 新規作成 by 川村
 */
class Tarc50Controller extends BaseAspitUriageController
{
    /** 画面Revision。 */
    const REVISION = '18.7.30-2';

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
        if ($this->isPopupRequest()) {
            //「popup=1」が指定された場合、ポップアップ画面として扱う
            $this->setIsPopup();
        }
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tarc50/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('「Excel帳票出力(画面)」画面初期表示');
        $this->logger->debug('Tarc50Controller->index：検索画面');
        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(1012, 0);

            //・変数初期化処理
            $today = date_create_immutable('today');
            $kigyoDao = new MKigyoDao($this);
            $itemKigyo = $kigyoDao->selectByKigyoCode($this->getWorkComCode());
            $getsudo = $this->getGetsudo($today->format(DateTimeUtility::DATE), $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ']);
            $this->baseDate = $this->getGetsudoDate($getsudo, $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ'])['to'];
            $maxYear = $today->modify('+1 year')->format('Y');
            $minYear = $today->modify('-2 year')->format('Y');

            //・必須マスタ存在チェック
            // 売上基本マスタの存在チェック
            $dao = new Tarc50Dao($this);
            if (!$dao->selectExistUriageBaseMaster($this->getWorkComCode())) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '売上基本'));
                return;
            }

            // 店舗リストの存在チェック
            if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
                $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->baseDate];
                $selectboxTenpoDao = new SelectboxTenpoDao($this);
                if (!$selectboxTenpoDao->selectExistList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                    return;
                }
            }

            //出力テンプレートセレクトの初期リスト取得
            $outputTemplate = $this->getOutputTemplateData();
            $outputTemplateOptions = array_reduce($outputTemplate, function ($carry, $item) {
                $carry[$item['value']] = $item['text'];
                return $carry;
            }, []);

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_GET_TEMPLATE_DATA_LIST', 'tarc50', 'getTemplateDataList');
            $this->addJsUrlParameter('URL_LOAD_LAYER_DOWNLOAD_HISTORY', 'tarc50', 'loadLayerDownloadHistory');
            $this->addJsUrlParameter('URL_PREVIEW', 'tarc50', 'preview');
            $this->addJsUrlParameter('URL_WAIT_FOR_PREVIEW', 'tarc50', 'waitForPreview');
            $this->addJsUrlParameter('URL_DOWNLOAD', 'tarc50', 'download');

            //・画面固有View変数の初期化
            $this->set(compact('maxYear', 'minYear', 'getsudo', 'outputTemplateOptions'));
        } catch (AspitException $e) {
            $this->logger->error('Tarc50Controller->index：検索画面エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
            return;
        }
    }

    /**
     * 出力テンプレートデータの取得処理。
     *
     * @return array 出力テンプレート
     * @throws AspitDatabaseException DBエラー時
     */
    private function getOutputTemplateData(): array
    {
        $this->logger->debug('Tarc50Controller->getOutputTemplateData：出力テンプレートデータの取得処理');
        //参照可能期間の取得
        $dao = new MTableStoragePeriodManagementDao($this);
        $referLimitDateOfMenu = $dao->selectReferLimitDateByTableList(['A_日別ﾒﾆｭｰF'], $this->getWorkComCode());
        $referLimitDateOfTime = $dao->selectReferLimitDateByTableList(['A_日別時間売上F'], $this->getWorkComCode());

        //・変数初期化処理
        $outputTemplate = [
            [
                'value'                => '1',
                'text'                 => '日別メニュー売上（Excel）',
                'targetRange'          => 'getsudo',
                'menuInfo'             => true,
                'outputOfTurnoverRate' => false,
                'referLimitGetsudo'    => $referLimitDateOfMenu->getLimitGetsudo(),
                'referLimitText'       => $referLimitDateOfMenu->getLimitText(ReferLimitDate::GETSUDO),
            ],
            [
                'value'                => '2',
                'text'                 => '日別時間別売上・客数表示（Excel）',
                'targetRange'          => 'getsudo',
                'menuInfo'             => false,
                'outputOfTurnoverRate' => true,
                'referLimitGetsudo'    => $referLimitDateOfTime->getLimitGetsudo(),
                'referLimitText'       => $referLimitDateOfTime->getLimitText(ReferLimitDate::GETSUDO),
            ],
            [
                'value'                => '3',
                'text'                 => '日別時間別売上・金額表示（Excel）',
                'targetRange'          => 'getsudo',
                'menuInfo'             => false,
                'outputOfTurnoverRate' => false,
                'referLimitGetsudo'    => $referLimitDateOfTime->getLimitGetsudo(),
                'referLimitText'       => $referLimitDateOfTime->getLimitText(ReferLimitDate::GETSUDO),
            ],
        ];
        return $outputTemplate;
    }

    /**
     * 情報取得処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tarc50/getTemplateDataList で呼ばれる。
     */
    public function getTemplateDataList()
    {
        $this->logger->operation('情報取得処理');
        $this->logger->debug('Tarc50Controller->getTemplateDataList：情報取得処理' . var_export($this->request->getData(), TRUE));

        try {
            $outputTemplate = $this->getOutputTemplateData();

            $result = [
                'resultCode'     => CODE_SUCCESSFUL,
                'resultMessage'  => '',
                'outputTemplate' => $outputTemplate,
            ];
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tarc50Controller->getTemplateDataList：情報取得処理エラー', $e);
            $result = ['resultCode' => $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR];
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('result'));
    }

    /**
     * レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tarc50/loadLayerDownloadHistory で呼ばれる。
     */
    public function loadLayerDownloadHistory()
    {
        $this->logger->operation('レイヤHTML読み込み処理');
        $this->logger->debug('Tarc50Controller->loadLayerDownloadHistory：レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        $openTimestamp = date_create_immutable('now')->getTimestamp();
        try {
            //・変数初期化処理
            $downloadLogDao = new LDownloadLogDao($this);
            //履歴情報
            $resultLogList = $downloadLogDao->selectListOfDownloadLog($this->getFCMode(), $this->getProgramId(), 3);
            //検索条件
            $resultSearchList = $downloadLogDao->selectListOfDownloadCriteria($this->getFCMode(), $this->getProgramId(), 3);

            //現在日時-1時間のタイムスタンプ
            $borderTimestamp = date_create_immutable('now -1 hour')->getTimestamp();

            $existsProcessing = false;
            foreach ($resultLogList as $item) {
                if ($item['処理ｽﾃｰﾀｽ'] < 100 && $borderTimestamp < strtotime($item['作成日時'])) {
                    $existsProcessing = true;
                    break;
                }
            }

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $this->logger->error('Tarc50Controller->loadLayerDownloadHistory：レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'resultLogList', 'resultSearchList', 'existsProcessing', 'openTimestamp'));
    }

    /**
     * 帳票出力要求処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tarc50/preview で呼ばれる。
     */
    public function preview()
    {
        $this->logger->operation('帳票出力要求処理');
        $this->logger->debug('Tarc50Controller->preview：帳票出力要求処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $searchFormData = $this->request->getData();
        $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME_MS);
        //処理ステータス
        $status = 0;

        try {
            // ワークテーブルに抽出条件（選択店舗）を登録する
            $batchCriteria = new WBatchCriteriaDao($this);
            $baseDate = $this->getBaseDate();
            //店舗ログオン時、店舗CD(企業CD8桁 + 店舗CD4桁)登録
            if ($this->isTenpo()) {
                $searchFormData += [
                    'tenpoPkey' => [
                        str_pad($this->getWorkComCode(), 8, '0', STR_PAD_LEFT) .
                        str_pad($this->getWorkBrcCode(), 4, '0', STR_PAD_LEFT)
                    ]
                ];
            } elseif (!$searchFormData['tenpoPkey'] || in_array('0', $searchFormData['tenpoPkey'])) {
                //全ての企業選択時、閉店店舗を含む
                $baseDate = '';
            }
            $resultCount = $batchCriteria->insertCriteria_Tenpo($createDateTime, $this->getFCMode(), $this->getTenpoKubun(), $baseDate, $searchFormData['tenpoPkey']);

            // ワークテーブルに抽出条件（複数選択以外）を登録する
            if ($resultCount > 0) {
                $kigyoDao = new MKigyoDao($this);
                $itemKigyo = $kigyoDao->selectByKigyoCode($this->getWorkComCode());
                $getsudoDate = $this->getGetsudoDate($searchFormData['targetDate'], $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ']);

                $option = [];
                switch ($searchFormData['outputTemplate']) {
                    case '1':
                        $option = [
                            'targetGetsudo' => $searchFormData['targetDate'],
                            'menuInfo'      => $searchFormData['menuInfo'],
                        ];
                        break;
                    case '2':
                        $option = [
                            'targetGetsudo'        => $searchFormData['targetDate'],
                            'meisaiContents'       => '1',
                            'outputOfTurnoverRate' => $searchFormData['outputOfTurnoverRate'],
                        ];
                        break;
                    case '3':
                        $option = [
                            'targetGetsudo'  => $searchFormData['targetDate'],
                            'meisaiContents' => '2',
                        ];
                        break;
                }
                $batchCriteria->insertCriteria($createDateTime, $getsudoDate['from'], $getsudoDate['to'], $option);
            } else {
                //処理ステータス＝998:抽出データ無し
                $resultCode = CODE_DB_ERROR;
                $resultMessage = $this->getMessage($resultCode);
                $status = 998;
            }

            //「処理ステータス＝998:抽出データ無し」となった場合は、以降の処理を飛ばす。
            if ($status !== 998) {
                // L_ダウンロードログF／L_ダウンロード検索条件F　に登録する検索条件の設定
                $criteriaList = [];
                switch ($searchFormData['outputTemplate']) {
                    case "1":
                        $criteriaList[] = ['name' => '出力ﾃﾝﾌﾟﾚｰﾄ', 'value' => '日別メニュー売上'];
                        break;
                    case '2':
                        $criteriaList[] = ['name' => '出力ﾃﾝﾌﾟﾚｰﾄ', 'value' => '日別時間別売上・客数表示'];
                        break;
                    case '3':
                        $criteriaList[] = ['name' => '出力ﾃﾝﾌﾟﾚｰﾄ', 'value' => '日別時間別売上・金額表示'];
                        break;
                }
                $criteriaList[] = ['name' => '対象月度', 'value' => $searchFormData['targetDate_Y'] . '年' . $searchFormData['targetDate_M'] . '月度'];

                // 本部ログオン時
                if (!$this->isTenpo()) {
                    $dao = new Tarc50Dao($this);
                    $tenpoName = $dao->selectTenpoNameForDownloadCriteria($this->getFCMode(), $this->getTenpoKubun(), $this->getBaseDate(), $searchFormData['tenpoPkey']);
                    $criteriaList[] = ['name' => '店舗名', 'value' => $tenpoName];
                }

                //日別メニュー売上選択時
                if ($searchFormData['outputTemplate'] === '1') {
                    $criteriaList[] = [
                        'name'  => 'メニュー情報',
                        'value' => $searchFormData['menuInfo'] === '1' ? '実績データより取得' : 'メニューマスタより取得',
                    ];
                } elseif ($searchFormData['outputTemplate'] === '2') {
                    $criteriaList[] = [
                        'name'  => '回転率出力',
                        'value' => $searchFormData['outputOfTurnoverRate'] === '0' ? '回転率を出力しない' : '回転率を出力する',
                    ];
                }

                //トランザクション処理
                $shoriId = $this->transaction(function () use ($searchFormData, $createDateTime, $criteriaList) {
                    // ダウンロードログ・検索条件に登録
                    $downloadLogDao = new LDownloadLogDao($this);
                    // ログに登録するファイル名の設定
                    $fileName = '';
                    switch ($searchFormData['outputTemplate']) {
                        case "1":
                            $fileName = '日別メニュー売上.xlsx';
                            break;
                        case '2':
                            $fileName = '日別時間別売上・客数表示.xlsx';
                            break;
                        case '3':
                            $fileName = '日別時間別売上・金額表示.xlsx';
                            break;
                    }
                    $shoriId = $downloadLogDao->insertDownloadLog($createDateTime, $this->getProgramId(), $fileName);
                    $downloadLogDao->insertDownloadCriteria($shoriId, $createDateTime, $criteriaList);
                    return $shoriId;
                });
                $this->logger->debug('Tarc50Controller->preview：処理ID＝' . $shoriId);

                // 実行対象のバッチEXEを取得
                $command = '';
                switch ($searchFormData['outputTemplate']) {
                    case '1':
                        $command = AspitPath::getPathOfBatchDotNet() . DS . 'TAPC61' . DS . 'TAPC61.exe ' . $shoriId;
                        break;
                    case '2':
                        $command = AspitPath::getPathOfBatchDotNet() . DS . 'TAPC62' . DS . 'TAPC62.exe ' . $shoriId;
                        break;
                    case '3':
                        $command = AspitPath::getPathOfBatchDotNet() . DS . 'TAPC62' . DS . 'TAPC62.exe ' . $shoriId;
                        break;
                }

                // exe実行
                $result = $this->requestBatchCommand($command);
                $resultCode = $result['resultCode'];
                $resultMessage = $result["resultMessage"];
                $batchId = $result['batchId'];

                //バッチエラー時、ログから削除
                if ($resultCode === CODE_COMMAND_ERROR) {
                    $downloadLogDao = new LDownloadLogDao($this);
                    $downloadLogDao->deleteDownloadLogAndCriteria($shoriId);
                    $status = 999;
                }
            }

        } catch (AspitException $e) {
            $this->logger->error('Tarc50Controller->preview：帳票出力要求失敗', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = 999;
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }

    /**
     * 待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tarc50/waitForPreview で呼ばれる。
     */
    public function waitForPreview()
    {
        $this->logger->operation('待ち合わせ処理');
        $this->logger->debug('Tarc50Controller->waitForPreview：待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];

        // バッチ
        $batchStatus = $this->selectBatchStatus($batchId);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];

        try {
            switch ($resultCode) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    //処理IDをもとに処理ステータスを取得
                    $downloadLogDao = new LDownloadLogDao($this);
                    $status = $downloadLogDao->selectDownloadStatus($shoriId);
                    break;
                default:
                    $status = 999;
                    break;
            }

        } catch (AspitException $e) {
            $this->logger->error('Tarc50Controller->waitForPreview：帳票待ち合わせ要求失敗', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = 999;
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }

    /**
     * ダウンロード処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tarc50/download で呼ばれる。
     *
     * @return Response
     * @throws AspitException
     */
    public function download()
    {
        $this->logger->operation('ダウンロード処理');
        $this->logger->debug('Tarc50Controller->download：ダウンロード処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $shoriId = $this->request->getData('shoriId');

        try {
            //処理IDをもとにﾌｧｲﾙ名・保存先ファイルパスを取得
            $downloadLogDao = new LDownloadLogDao($this);
            $fileInfo = $downloadLogDao->selectDownloadFileInfo($shoriId, $this->getFCMode(), $this->getProgramId());

            if ($fileInfo) {
                //URLエンコード
                $fileName = urlencode($fileInfo[0]['ﾌｧｲﾙ名']);
                $filePath = $fileInfo[0]['保存先ファイルパス'];
                //・ダウンロード処理
                $response = $this->response->withFile($filePath, ['download' => true, 'name' => $fileName]);
                // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
                return $response;
            } else {
                throw new AspitException('ファイル情報取得エラー');
            }
        } catch (AspitException $e) {
            $this->logger->error('Tarc50Controller->download：ダウンロード処理エラー', $e);
            throw $e;
        } catch (Exception $e) {
            $this->logger->error('Tarc50Controller->download：ダウンロード処理エラー', $e);
            throw new AspitException('ダウンロード処理エラー', CODE_UNEXPECTED_ERROR, $e);
        }
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
    {
        return parent::beforeRender($event);
    }

    //region 画面の仕様に合わせて実装が必要な３メソッド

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
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        }
        return $this->baseDate;
    }
    //endregion
}
