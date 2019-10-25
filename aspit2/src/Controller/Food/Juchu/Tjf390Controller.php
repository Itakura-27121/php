<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Juchu;

//インポート
use App\Common\Enum\Device;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\Juchu\HacchuKubun;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Controller\Food\BaseAspitJuchuController;
use App\Controller\Food\Juchu\Dao\Tjf390Dao;

/**
 * 「発注締詳細情報」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/juchu/tjf390/ と対応。
 *
 * @category Controller
 * @version  Rev 17.12.20 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 */
class Tjf390Controller extends BaseAspitJuchuController
{
    /** 画面Revision。 */
    const REVISION = '17.12.20';

    // 締状況
    /** @var string 締状況：未処理・処理中 */
    const SHIME_SITUATION_PROCESSING = '0';
    /** @var string 締状況：処理済 */
    const SHIME_SITUATION_PROCESSED = '1';
    /** @var string 締状況：全て */
    const SHIME_SITUATION_ALL = '2';

    // 表示内容
    /** @var string 表示内容：仕入先情報のみ表示 */
    const DISPLAY_CONTENT_SHIIRE_ONLY = '0';
    /** @var string 表示内容：仕入先＋対象企業まで表示 */
    const DISPLAY_CONTENT_SHIIRE_AND_KIGYO = '1';

    // 締処理ｽﾃｰﾀｽ
    /** @var string 締処理ｽﾃｰﾀｽ：処理中 */
    const SHIME_STATUS_PROCESSING = '1';
    /** @var string 締処理ｽﾃｰﾀｽ：済 */
    const SHIME_STATUS_PROCESSED = '9';

    // ボタンの表示制御
    /** @var string ボタンの表示制御：非表示 */
    const HIDE = '0';
    /** @var string ボタンの表示制御：表示 */
    const DISPLAY = '1';

    /**
     * 共通で呼び出される初期処理。
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        //当画面はセッションチェックは不要とする
        $this->AspitAuth->disableLogonValidator();
        //利用ユーザチェックは不要（M_ﾒﾆｭｰ定義には登録されないプログラムなので）
        $this->AspitAuth->disableAuthorizeValidator();
        //当画面はポップアップのみで動く（セッション切れの場合は「閉じる」ボタンのみ表示されるように設定）
        $this->setIsPopup();
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf390/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('発注締詳細情報画面初期表示');
        $this->logger->debug('Tjf390Controller->index：検索画面');
        // 当画面はセッションチェックは不要なので、デバイスは常にPC扱いにする
        $session = $this->request->session();
        if (!$session->started()) {
            $session->start();
        }
        $aspitSession = $this->getAspitSession();
        $aspitSession->setDeviceNumber((string)Device::PC);
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(10012, 0);

        // 引継値を取得する
        $workUserType = $this->request->getData('workUserType');
        $hacchuDate = $this->request->getData('hacchuDate');
        $shimeTime = $this->request->getData('shimeTime');
        $searchFormData = [
            'workUserType'          => $workUserType,
            'hacchuDate'            => $hacchuDate,
            'shimeTime'             => $shimeTime,
            'shiiresakiCode'        => '',
            'eigyoshoCode'          => '',
            'shimeStatus'           => '',
            'shimeTargetHacchuDate' => '',
            'targetShimeTime'       => '',
            'shimeSituationDefault' => '',
        ];

        // 引継値が正しく取得できなかった場合、メッセージ部に表示して終了
        if ($workUserType === NULL || $hacchuDate === NULL || $shimeTime === NULL) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', '引継ぎ情報が正しく取得できませんでした。');
            return;
        }
        // 仕入先でないかつ管理者でない場合、メッセージ部に表示して終了
        if ($workUserType !== UserType::SHIIRE && $workUserType !== UserType::ASPIT) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', '当画面は利用できません。');
            return;
        }
        switch ($workUserType) {
            case UserType::SHIIRE:
                // 仕入先の場合
                $searchFormData['shiiresakiCode'] = $this->request->getData('shiiresakiCode');
                $searchFormData['eigyoshoCode'] = $this->request->getData('eigyoshoCode');
                // 引継値が正しく取得できなかった場合、メッセージ部に表示して終了
                if ($searchFormData['shiiresakiCode'] === NULL || $searchFormData['eigyoshoCode'] === NULL) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', '引継ぎ情報が正しく取得できませんでした。');
                    return;
                }
                // 対象締時間を取得する
                $searchFormData['targetShimeTime'] = $shimeTime;
                break;
            case UserType::ASPIT:
                // 管理者の場合
                $searchFormData['shimeStatus'] = $this->request->getData('shimeStatus');
                // 引継値が正しく取得できなかった場合、メッセージ部に表示して終了
                if ($searchFormData['shimeStatus'] === NULL) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', '引継ぎ情報が正しく取得できませんでした。');
                    return;
                }
                // 対象締時間を取得する
                $searchFormData['targetShimeTime'] = $hacchuDate . ' ' . $shimeTime;
                // 締状況ラジオボタンの初期値を取得する
                if ($searchFormData['shimeStatus'] === self::SHIME_STATUS_PROCESSING) {
                    $searchFormData['shimeSituationDefault'] = self::SHIME_SITUATION_PROCESSING;
                } else {
                    $searchFormData['shimeSituationDefault'] = self::SHIME_SITUATION_ALL;
                }
                break;
        }
        // 締対象発注日を取得する
        if ($shimeTime >= '00:00' && $shimeTime <= '04:00') {
            // 締時間： 00:00～04:00 → 発注日の1日前を取得する
            $searchFormData['shimeTargetHacchuDate'] = date_create($hacchuDate)->modify('-1 day')->format('Y/m/d');
        } else {
            $searchFormData['shimeTargetHacchuDate'] = $hacchuDate;
        }

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_VIEW02', 'tjf390', 'loadView02');
        $this->addJsUrlParameter('URL_LOAD_VIEW03', 'tjf390', 'loadView03');
        //・画面固有View変数の初期化
        $this->set(compact('searchFormData'));
    }

    /**
     * 明細表示処理。（仕入先の場合）
     *
     * URL:/ASPIT_BASE/food/juchu/tjf390/loadView02 で呼ばれる。
     */
    public function loadView02()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Tjf390Controller->loadView02：明細表示処理：' . var_export($this->request->getData(), TRUE));
        $dao = new Tjf390Dao($this);
        $resultCode = CODE_SUCCESSFUL;
        $resultMessage = '';
        $displayControlActionSearch = self::DISPLAY;
        $displayControlDownload = self::HIDE;
        $meisaiFormData = $this->request->getData()
            + [
                'hacchuKubun'            => '',
                'countWording'           => '',
                'kigyoCount'             => '',
                'juchuDataStatusWording' => '',
            ];
        try {
            // 発注区分（受取方法）を取得する
            $meisaiFormData['hacchuKubun'] = $dao->selectHacchuKubun($meisaiFormData['shiiresakiCode'], $meisaiFormData['eigyoshoCode']);
            // 取得した発注区分より明細部の件数の文言を取得
            if ($meisaiFormData['hacchuKubun'] === HacchuKubun::WEB || $meisaiFormData['hacchuKubun'] === HacchuKubun::NO_USE) {
                $meisaiFormData['countWording'] = '済件数';
            } else {
                $meisaiFormData['countWording'] = '画面照会可件数';
            }
            // H_締対象店舗Fから該当発注日締時間のレコードを取得する
            $hacchuShimeData = $dao->selectHacchuShimeData_Shiire($meisaiFormData['hacchuDate'], $meisaiFormData['shimeTime'], $meisaiFormData['shiiresakiCode'], $meisaiFormData['eigyoshoCode'], $meisaiFormData['shimeTargetHacchuDate']);
            if (!$hacchuShimeData) {
                // 対象データ無しの場合、メッセージを表示して処理終了(※検索部の「再表示」ボタンは非表示とする)
                $resultMessage = '発注締処理は完了しました。';
                $displayControlActionSearch = self::HIDE;
            } elseif ($hacchuShimeData[0]['締ﾚｺｰﾄﾞ件数'] === '0') {
                // 締ﾚｺｰﾄﾞ件数 = 0 の場合、メッセージを表示して処理終了
                $resultMessage = '締対象リスト作成中です。少し時間をおいて「再表示」ボタンを押下してください。';
            } elseif ($hacchuShimeData[0]['仕入先営業所ﾚｺｰﾄﾞ件数'] === '0') {
                // 仕入先営業所ﾚｺｰﾄﾞ件数 = 0 の場合、メッセージを表示して処理終了(※検索部の「再表示」ボタンは非表示とする)
                $resultMessage = '処理対象となる発注データはありません。';
                $displayControlActionSearch = self::HIDE;
            } else {
                // 画面照会可の企業数を取得する
                $meisaiFormData['kigyoCount'] = $dao->selectKigyoCount($meisaiFormData['shimeTargetHacchuDate'], $meisaiFormData['shimeTime'], $meisaiFormData['shiiresakiCode'], $meisaiFormData['eigyoshoCode']);
                // 受注データファイル作成状況を取得する(※発注区分が「0, 1, 3」の場合のみ実施)
                if ($meisaiFormData['hacchuKubun'] === HacchuKubun::WEB_DAT || $meisaiFormData['hacchuKubun'] === HacchuKubun::FTP || $meisaiFormData['hacchuKubun'] === HacchuKubun::FAX) {
                    $juchuDataStatus = $dao->selectJuchuDataStatus($meisaiFormData['shimeTargetHacchuDate'], $meisaiFormData['shimeTime'], $meisaiFormData['shiiresakiCode'], $meisaiFormData['eigyoshoCode']);
                    switch ($juchuDataStatus) {
                        case '-1':
                            // メッセージを表示して処理終了(※検索部の「再表示」ボタンは非表示とする)
                            $resultMessage = '発注締処理は完了しました。';
                            $displayControlActionSearch = self::HIDE;
                            break;
                        case '8':
                            $meisaiFormData['juchuDataStatusWording'] = '作成中';
                            break;
                        case '9':
                            $meisaiFormData['juchuDataStatusWording'] = '作成完了';
                            break;
                        default:
                            $meisaiFormData['juchuDataStatusWording'] = '未';
                            break;
                    }
                }
                if ($resultMessage === '') {
                    // 発注締処理対象企業情報を取得する
                    $hacchuShimeDataList = $dao->selectHacchuShimeDataList_Shiire($meisaiFormData['shimeTargetHacchuDate'], $meisaiFormData['shimeTime'], $meisaiFormData['shiiresakiCode'], $meisaiFormData['eigyoshoCode']);
                    // 対象データ無しの場合、メッセージを表示して処理終了(※検索部の「再表示」ボタンは非表示とする)
                    if (!$hacchuShimeDataList) {
                        $resultMessage = '発注締処理は完了しました。';
                        $displayControlActionSearch = self::HIDE;
                    } else {
                        // 取得した「処理ﾌﾗｸﾞ」より「処理状況」を格納
                        foreach ($hacchuShimeDataList as &$hacchuShimeData) {
                            if ($meisaiFormData['hacchuKubun'] === HacchuKubun::WEB || $meisaiFormData['hacchuKubun'] === HacchuKubun::NO_USE) {
                                switch ($hacchuShimeData['処理ﾌﾗｸﾞ']) {
                                    case '0':
                                        $hacchuShimeData['処理ﾌﾗｸﾞ'] = '未';
                                        break;
                                    case '1':
                                    case '2':
                                        $hacchuShimeData['処理ﾌﾗｸﾞ'] = '処理中';
                                        break;
                                    case '7':
                                    case '8':
                                    case '9':
                                        $hacchuShimeData['処理ﾌﾗｸﾞ'] = '済';
                                        break;
                                }
                            } else {
                                switch ($hacchuShimeData['処理ﾌﾗｸﾞ']) {
                                    case '0':
                                        $hacchuShimeData['処理ﾌﾗｸﾞ'] = '未';
                                        break;
                                    case '1':
                                    case '2':
                                        $hacchuShimeData['処理ﾌﾗｸﾞ'] = '処理中';
                                        break;
                                    case '7':
                                    case '8':
                                        $hacchuShimeData['処理ﾌﾗｸﾞ'] = '処理中（画面照会可）';
                                        break;
                                    case '9':
                                        $hacchuShimeData['処理ﾌﾗｸﾞ'] = '済';
                                        break;
                                }
                            }
                        }
                    }
                }
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }
        // 現在日時の文字列を取得
        $currentDateTime = date_create('now')->format('Y/m/d H:i:s');
        //View変数の初期化
        $this->set(compact('resultMessage', 'meisaiFormData', 'currentDateTime', 'hacchuShimeDataList', 'displayControlActionSearch', 'displayControlDownload', 'resultCode'));
    }

    /**
     * 明細表示処理。（管理者の場合）
     *
     * URL:/ASPIT_BASE/food/juchu/tjf390/loadView03 で呼ばれる。
     */
    public function loadView03()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Tjf390Controller->loadView02：明細表示処理：' . var_export($this->request->getData(), TRUE));
        $meisaiFormData = $this->request->getData();
        $dao = new Tjf390Dao($this);
        $resultCode = CODE_SUCCESSFUL;
        $resultMessage = '';
        $displayControlActionSearch = self::DISPLAY;
        $displayControlDownload = self::HIDE;
        if ($meisaiFormData['displayContent'] === self::DISPLAY_CONTENT_SHIIRE_AND_KIGYO) {
            // 表示内容：仕入先＋対象企業まで表示
            $showKigyoInfo = true;
        } else {
            // 表示内容：仕入先情報のみ表示
            $showKigyoInfo = false;
        }
        try {
            // H_締対象店舗F（TMP含む）から該当発注日締時間のレコードを取得する
            $hacchuShimeData = $dao->selectHacchuShimeData_Aspit($meisaiFormData['hacchuDate'], $meisaiFormData['shimeTime'], $meisaiFormData['shimeTargetHacchuDate']);
            if (!$hacchuShimeData) {
                // 対象データ無しの場合、メッセージを表示して処理終了(※検索部の「検索」ボタンは非表示とする)
                $resultMessage = '参照期間は過ぎました。';
                $displayControlActionSearch = self::HIDE;
            } elseif ($hacchuShimeData[0]['終了日時'] === '' && $hacchuShimeData[0]['現在締ﾚｺｰﾄﾞ件数'] === '0') {
                // 終了日時 = '' かつ 現在締ﾚｺｰﾄﾞ件数 = 0 の場合、メッセージを表示して処理終了
                $resultMessage = '締対象リスト作成中です。少し時間をおいて「検索」ボタンを押下してください。';
            } elseif ($hacchuShimeData[0]['現在締ﾚｺｰﾄﾞ件数'] === '0' && $hacchuShimeData[0]['過去締ﾚｺｰﾄﾞ件数'] === '0') {
                // 現在締ﾚｺｰﾄﾞ件数 = 0 かつ 過去締ﾚｺｰﾄﾞ件数 = 0 の場合、メッセージを表示して処理終了(※検索部の「検索」ボタンは非表示とする)
                $resultMessage = '参照期間は過ぎました。';
                $displayControlActionSearch = self::HIDE;
            } else {
                // 発注締処理対象情報を取得する（ストアドに引数を渡して対象データを取得する）
                $hacchuShimeDataList = $dao->selectHacchuShimeDataList_Aspit($meisaiFormData['displayContent'], $meisaiFormData['shimeSituation'], $meisaiFormData['hacchuDate'], $meisaiFormData['shimeTargetHacchuDate'], $meisaiFormData['shimeTime']);
                // 取得データ無しの場合、メッセージを表示して処理終了
                if (!$hacchuShimeDataList) {
                    $resultMessage = '指定条件に合ったデータは存在しませんでした。';
                } else {
                    // タブレット、スマホの場合、「最新情報DL」ボタンは非表示
                    if (!$this->isTablet() && !$this->isSmartphone()) {
                        $displayControlDownload = self::DISPLAY;
                    }
                }
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }
        // 現在日時の文字列を取得
        $currentDateTime = date_create('now')->format('Y/m/d H:i:s');
        //View変数の初期化
        $this->set(compact('resultMessage', 'meisaiFormData', 'currentDateTime', 'hacchuShimeDataList', 'displayControlActionSearch', 'displayControlDownload', 'resultCode', 'showKigyoInfo'));
    }

    /**
     * ファイルダウンロード処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf390/download-file で呼ばれる
     * @throws AspitException
     */
    public function downloadFile()
    {
        $this->logger->operation('ファイルダウンロード処理');
        $this->logger->debug('Tjf390Controller->downloadFile：ファイルダウンロード処理：' . var_export($this->request->getData(), TRUE));
        $meisaiFormData = $this->request->getData();

        // 発注締処理対象情報を取得する（ストアドに引数を渡して対象データを取得する）
        $dao = new Tjf390Dao($this);
        $hacchuShimeDataList = $dao->selectHacchuShimeDataList_Aspit($meisaiFormData['displayContent'], $meisaiFormData['shimeSituation'], $meisaiFormData['hacchuDate'], $meisaiFormData['shimeTargetHacchuDate'], $meisaiFormData['shimeTime']);
        // 出力日時を取得する
        $outputTime = date_create('now')->format('Y/m/d H:i:s');
        // ボディーにセットする文字列を取得する
        if ($meisaiFormData['displayContent'] === self::DISPLAY_CONTENT_SHIIRE_ONLY) {
            $string = "出力日時,発注日,締時間,処理ﾌﾗｸﾞ,処理状況,仕入先CD,仕入先名称,営業所CD,営業所名称,発注区分,受取方法,処理終了日時,営業所緊急窓口,営業所緊急ﾒｰﾙｱﾄﾞﾚｽ,営業所緊急電話番号,営業所緊急FAX番号,仕入先緊急窓口,仕入先緊急ﾒｰﾙｱﾄﾞﾚｽ,仕入先緊急電話番号,仕入先緊急FAX番号\r\n";
        } else {
            $string = "出力日時,発注日,締時間,処理ﾌﾗｸﾞ,処理状況,仕入先CD,仕入先名称,営業所CD,営業所名称,発注区分,受取方法,企業CD,企業名称,処理終了日時,ASPIT担当営業,営業所緊急窓口,営業所緊急ﾒｰﾙｱﾄﾞﾚｽ,営業所緊急電話番号,営業所緊急FAX番号,仕入先緊急窓口,仕入先緊急ﾒｰﾙｱﾄﾞﾚｽ,仕入先緊急電話番号,仕入先緊急FAX番号\r\n";
        }
        foreach ($hacchuShimeDataList as $hacchuShimeData) {
            $tempString = $outputTime . "," . implode(",", $hacchuShimeData);
            $string .= $tempString . "\r\n";
        }
        // ファイル名を取得する
        $fileName = '発注締詳細情報_' . date_create($outputTime)->format('YmdHis') . '.csv';
        // 用意した文字列でダウンロードさせる
        return $this->getDownloadResponseByString($string, $fileName, 'csv');
    }

    //↓以下の３つは各画面で個別に実装する事。

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see \App\Controller\Food\BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        return FcMode::NORMAL;
    }

    /**
     * 抽出店舗区分の返却。
     *
     * @return string 抽出店舗区分。
     * @see \App\Controller\Food\BaseAspitFoodController
     */
    public function getTenpoKubun(): string
    {
        return TenpoKubun::ALL;
    }

    /**
     * 閉店基点日の返却。
     *
     * @return string 閉店基点日。
     * @see \App\Controller\Food\BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        return date_create('today')->format('Y/m/d');
    }
}
