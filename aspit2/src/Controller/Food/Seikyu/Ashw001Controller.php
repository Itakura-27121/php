<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu;

//インポート
use App\Common\Dao\Food\Seikyu\ParameterDao;
use App\Controller\Food\Seikyu\Dao\Ashw001Dao;
use App\Controller\Food\BaseAspitSeikyuController;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Enum\Food\Seikyu\AtesakiKeisho;
use App\Common\Enum\Food\Seikyu\NyukinHoho;
use App\Common\Enum\Food\Seikyu\ZeiKb;
use App\Common\Enum\Food\Seikyu\ZeiHasuKb;
use App\Common\Enum\Food\Seikyu\ZeiMarumeKb;
use App\Common\Enum\Food\Seikyu\SeikyuShimeKb;
use App\Common\Enum\Food\Seikyu\NyukinSiteKb;
use App\Common\Enum\Food\Seikyu\SeikyuTaxUnit;
use App\Common\Enum\Food\Seikyu\SeikyuPattern;
use App\Common\Enum\Food\Seikyu\OnOff;

/**
 * 請求書基本情報設定
 *
 * URL:/ASPIT2/food/seikyu/ashw001 と対応。
 *
 * @category Controller
 * @version  Rev 0.0.1   作成 by 村上瑞那
 */
class Ashw001Controller extends BaseAspitSeikyuController
{
    /** 画面Revision。 */
    const REVISION = '22.3.10';

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    //エラー情報：他メソッドと連携用にクラスで定義
    private $arrErrorList = [
        'area' => [], //相関エラー：画面上部で出すエラー
        'fields' => [], //各項目（単項目）エラー：各項目で出すエラー '[search|insert]''[フィールド名]' => ['エラーメッセージ'[, 'エラーメッセージ']...],
    ];

    //データ項目：他メソッドと連携用にクラスで定義
    private $arrDataParams = [
        'newCreate' => false, //新規作成ボタンを押したらtrue
        'txt_TourokuNo' => '',
        'txt_SeikyuTitle' => '請　求　書',
        'txt_SeikyuKingakuTitle' => 'ご請求金額（税込）',
        'txt_ShiharaiKigenTitle' => 'お支払期限',
        'txt_ZenkaiSeikyu' => '前回ご請求金額',
        'txt_ZenkaiNyukin' => '前回ご入金額',
        'txt_Chousei' => '調整金額',
        'txt_SashihikiKurikoshi' => '差引繰越金額',
        'txt_Tsuika1' => '',
        'txt_Tsuika2' => '',
        'txt_Tsuika3' => '',
        'txt_Tsuika4' => '',
        'txt_Tsuika5' => '',
        'txt_Tsuika6' => '',
        'sel_AtesakiKeishou' => AtesakiKeisho::DEAR,
        'txt_SeikyuMongon' => '',
        'sel_NyukinHoho' => NyukinHoho::BANK_TRANSFER,
        'sel_ZeiKb' => ZeiKb::REDUCED,
        'sel_ZeiHasuKb' => ZeiHasuKb::TRUNCATION,
        'sel_ZeiMarumeKb' => ZeiMarumeKb::LESS_THAN_1_YEN,
        'sel_SeikyuShimeKb' => SeikyuShimeKb::CLOSING,
        'txa_Bikou' => '',
        'txt_Shimebi' => 99,
        'sel_NyukinSiteKb' => NyukinSiteKb::CURRENT_MONTH,
        'txt_NyukinSiteDate' => '',
        'sel_ShouninFlowRiyouUmu' => OnOff::ON,
        'sel_SeikyuTaxUnit' => SeikyuTaxUnit::ENTERPRISE_UNIT,
        'sel_SeikyuPattern' => SeikyuPattern::A,
    ];

    /**
     * 請求書基本情報設定 表示
     */
    public function index()
    {
        //オペレーションログ　規定
        $this->logger->operation('ASHW001画面初期表示');

        //規定
        parent::initializeForIndexPage(10002, 0);

        // 請求書書式リスト
        $objDao = new Ashw001Dao($this);
        $objParamDao = new ParameterDao($this);
        $arrSeikyushoKbnList = $objDao->getSeikyushoKbnList();

        if ($arrSeikyushoKbnList) {
            // 新規作成時の請求書書式値取得
            $intSeikyushoKbnMax = (int)$objDao->getSeikyushoKbnMax();
            $intSeikyushoKbnMax++;
            // 請求書書式の基本情報初期値
            $arrDataParams = $objDao->getSeikyushoData();
        } else {
            $intSeikyushoKbnMax = 0;
            //データ項目：クラスで定義した変数をセット
            $arrDataParams = $this->arrDataParams;
        }

        // 請求書敬称リスト
        $arrAtesakiKeishoList = $objParamDao->getParameterList('atesaki_keisho');
        // 入金方法
        $arrNyukinHohoList = $objParamDao->getParameterList('nyukin_hoho');
        // 標準課税区分
        $arrZeiKbList = $objParamDao->getParameterList('zei_kb');
        // 標準消費税計算単位
        $arrSeikyuTaxUnitList = $objParamDao->getParameterList('seikyu_tax_unit');
        // 標準請求書出力パターン
        $arrSeikyuPatternList = $objParamDao->getParameterList('seikyu_pattern');
        // 消費税丸め区分
        $arrZeiMarumeKbList = $objParamDao->getParameterList('zei_marume_kb');
        // 消費税端数処理
        $arrZeiHasuKbList = $objParamDao->getParameterList('zei_hasu_kb');
        // 締区分
        $arrSeikyuShimeKbList = $objParamDao->getParameterList('seikyu_shime_kb');
        // 入金サイト
        $arrNyukinSiteKbList = $objParamDao->getParameterList('nyukin_site_kb');
        // 有り無しリスト
        $arrOnOffList = OnOff::getList();

        //エラーリスト：クラスで定義した変数をセット
        $arrErrorList = $this->arrErrorList;

        // 成功リスト
        $arrSuccessList = array();

        //リクエスト取得：リクエストが無い場合は初期設定としてデータを取得しない
        if ($this->request->is('post'))
        {
            $arrPostParams = $this->request->getData();

            //$arrPostParams['strFormType']に応じて、フォームデータ処理メソッドに飛ばしてCrud処理を行う。
            $strFormType = (empty($arrPostParams['strFormType']) ? "": $arrPostParams['strFormType']);
            switch ($strFormType)
            {
                case 'insert': //登録
                    if ($this->insertSeikyuRenkei($arrPostParams))
                    {
                        $arrErrorList = $this->arrErrorList;
                        //View用変数を渡す
                        $arrDataParams = $arrPostParams;
                        $arrDataParams['newCreate'] = true;
                    }
                    else
                    {
                        //View用変数を渡す
                        $arrSeikyushoKbnList = $objDao->getSeikyushoKbnList();
                        $arrDataParams = $this->arrDataParams;
                        $arrSuccessList[] = "データを登録しました";
                    }
                    break;
                case 'update': //更新
                    if ($this->updateSeikyuRenkei($arrPostParams))
                    {
                        $arrErrorList = $this->arrErrorList;
                        //View用変数を渡す
                        $arrDataParams = $arrPostParams;
                    }
                    else
                    {
                        //View用変数を渡す
                        $arrSeikyushoKbnList = $objDao->getSeikyushoKbnList();
                        $arrDataParams = $arrPostParams;
                        $arrSuccessList[] = "データを更新しました";
                    }
                    break;
                case 'delete': //削除
                    // 個別発行設定で使用されている書式のリスト取得
                    $arrKobetsuSetteiList = $objDao->getKobetsuSetteiList();
                    if($arrSeikyushoKbnList)
                    {
                        // 0.ASPIT請求書は削除不可
                        if($arrPostParams['sel_SeikyushoKubun'] === '0')
                        {
                            $arrErrorList['area'][] = "「ASPIT請求書」は削除できません";
                            //View用変数を渡す
                            $arrDataParams = $arrPostParams;
                        }
                        // 請求書発行個別設定で使用されている書式は削除不可
                        elseif (array_key_exists($arrPostParams['sel_SeikyushoKubun'], $arrKobetsuSetteiList))
                        {
                            $arrErrorList['area'][] = "個別設定で使用されている書式は削除できません";
                            //View用変数を渡す
                            $arrDataParams = $arrPostParams;
                        }
                        else
                        {
                            if (!$objDao->deleteSeikyuKihon($arrPostParams))
                            {
                                $arrErrorList['area'][] = "データを削除できませんでした";
                                //View用変数を渡す
                                $arrDataParams = $arrPostParams;
                            }
                            else
                            {
                                //View用変数を渡す
                                $arrSeikyushoKbnList = $objDao->getSeikyushoKbnList();
                                $arrDataParams = $this->arrDataParams;
                                $arrSuccessList[] = "データを削除しました";
                            }
                        }
                    }
                    else
                    {
                        $arrErrorList['area'][] = "削除データが存在しません";
                    }
                    break;
                case 'create': //新規作成初期表示
                    $arrDataParams = $this->arrDataParams;
                    $arrDataParams['newCreate'] = true;
                    break;
                case 'select': //データセレクト画面
                    $arrDataParams = $this->arrDataParams;
                    break;
                case 'selectSeikyuKb': //SELECT請求書書式
                    //選択した請求書書式の基本情報
                    $arrDataParams = $objDao->getselectSeikyushoData($arrPostParams);
                    break;
                default;
                    //エラーリスト：クラスで定義した変数をセット
                    $arrErrorList = $this->arrErrorList;
            }
        }
        //View用変数を渡す
        $this->set(compact('arrDataParams', 'arrSuccessList', 'arrErrorList', 'arrSeikyushoKbnList', 'intSeikyushoKbnMax', 'arrAtesakiKeishoList', 'arrNyukinHohoList', 'arrZeiKbList', 'arrSeikyuTaxUnitList', 'arrSeikyuPatternList', 'arrZeiMarumeKbList', 'arrZeiHasuKbList', 'arrSeikyuShimeKbList', 'arrNyukinSiteKbList', 'arrOnOffList'));
    }

    /**
     * 「M_請求書発行基本設定」データ登録処理
     *
     * @param array $params ポストデータ配列
     * @return bool true/エラーあり、false/登録成功
     */
    private function insertSeikyuRenkei(array $arrPostParams): bool
    {
        //オペレーションログ
        $this->logger->operation('ASHW001/insert 「M_請求書発行基本設定」データ登録');

        //データ項目初期値
        $arrDataParams = $this->arrDataParams;

        //選択項目取得
        $objDao = new Ashw001Dao($this);
        //エラー
        $bolErrorFlg = false;
        $arrErrorList = $this->arrErrorList;

        //データフォーム
        //請求書書式名 txt_SeikyushoKubunName
        if (empty($arrPostParams['txt_SeikyushoKubunName']))
        {
            $arrErrorList['fields']['insert']['txt_SeikyushoKubunName'][] = "入力してください。";
            $bolErrorFlg = true;
        }
        else
        {
            $strSeikyushoKubunName = trim($arrPostParams['txt_SeikyushoKubunName']);
            if (mb_strlen($strSeikyushoKubunName) > 25)
            {
                $arrErrorList['fields']['insert']['txt_SeikyushoKubunName'][] = "25文字以下で入力してください";
                $bolErrorFlg = true;
            } else {
                $arrDataParams['txt_SeikyushoKubunName'] = $arrPostParams['txt_SeikyushoKubunName'];
            }
        }
        //エラーならtrueを返す
        if($bolErrorFlg)
        {
            $this->arrDataParams = $arrDataParams;
            $this->arrErrorList = $arrErrorList;
            return true;
        }

        // 共通バリデーションチェック
        if ($this->validationSeikyuRenkei($arrPostParams))
        {
            return true;
        }

        //登録
        if(!$objDao->insertSeikyuKihon($arrPostParams))
        {
            $this->arrDataParams[] = "登録に失敗しました。";
            return true;
        }
        else
        {
            return false;
        }
    }

    /**
     * 「M_請求書発行基本設定」データ更新処理
     *
     * @param array $params ポストデータ配列
     * @return bool true/エラーあり、false/登録成功
     */
    private function updateSeikyuRenkei(array $arrPostParams): bool
    {
        //オペレーションログ
        $this->logger->operation('ASHW001/insert 「M_請求書発行基本設定」データ更新');
        //選択項目取得
        $objDao = new Ashw001Dao($this);
        $arrSeikyushoKbnList = $objDao->getSeikyushoKbnList();

        // 共通バリデーションチェック
        if ($this->validationSeikyuRenkei($arrPostParams))
        {
            return true;
        }

        //更新
        if($arrSeikyushoKbnList) {
            if(!$objDao->updateSeikyuKihon($arrPostParams))
            {
                $this->arrDataParams['area'][] = "更新に失敗しました。";
                return true;
            }
        } else {
                $this->arrDataParams['area'][] = "更新データが存在しません";
                return true;
        }
        return false;

    }
    /**
     * 「M_請求書発行基本設定」共通バリデーションチェック
     *
     * @param array $params ポストデータ配列
     * @return bool true/エラーあり、false/チェックOK
     */
    private function validationSeikyuRenkei(array $arrPostParams): bool
    {
        //データ項目初期値
        $arrDataParams = $this->arrDataParams;

        //選択項目取得
        $objParamDao = new ParameterDao($this);
        // 請求書敬称リスト
        $arrAtesakiKeishoList = $objParamDao->getParameterList('atesaki_keisho');
        // 入金方法
        $arrNyukinHohoList = $objParamDao->getParameterList('nyukin_hoho');
        // 標準課税区分
        $arrZeiKbList = $objParamDao->getParameterList('zei_kb');
        // 標準消費税計算単位
        $arrSeikyuTaxUnitList = $objParamDao->getParameterList('seikyu_tax_unit');
        // 標準請求書出力パターン
        $arrSeikyuPatternList = $objParamDao->getParameterList('seikyu_pattern');
        // 消費税丸め区分
        $arrZeiMarumeKbList = $objParamDao->getParameterList('zei_marume_kb');
        // 消費税端数処理
        $arrZeiHasuKbList = $objParamDao->getParameterList('zei_hasu_kb');
        // 締区分
        $arrSeikyuShimeKbList = $objParamDao->getParameterList('seikyu_shime_kb');
        // 入金サイト
        $arrNyukinSiteKbList = $objParamDao->getParameterList('nyukin_site_kb');

        //エラー
        $bolErrorFlg = false;
        $arrErrorList = $this->arrErrorList;

        //登録番号 txt_TourokuNo
        if($arrPostParams['txt_TourokuNo'] !== "")
        {
            $strTourokuNo = trim($arrPostParams['txt_TourokuNo']);
            //  半角英数字チェック
            if(!preg_match("/^[a-zA-Z0-9]+$/", $strTourokuNo))
            {
                $arrErrorList['fields']['insert']['txt_TourokuNo'][] = "半角英数字で入力してください";
                $bolErrorFlg = true;
            }
            else
            {
                if(strlen($strTourokuNo) > 13)
                {
                    $arrErrorList['fields']['insert']['txt_TourokuNo'][] = "13文字以下で入力してください";
                    $bolErrorFlg = true;
                }
                else
                {
                    $arrDataParams['txt_TourokuNo'] = $arrPostParams['txt_TourokuNo'];
                }
            }
        }
        //請求書タイトル txt_SeikyuTitle
        if(empty($arrPostParams['txt_SeikyuTitle']))
        {
            $arrErrorList['fields']['insert']['txt_SeikyuTitle'][] = "入力してください。";
            $bolErrorFlg = true;
        }
        else
        {
            $strSeikyuTitle = trim($arrPostParams['txt_SeikyuTitle']);
            if(mb_strlen($strSeikyuTitle) > 15)
            {
                $arrErrorList['fields']['insert']['txt_SeikyuTitle'][] = "15文字以下で入力してください";
                $bolErrorFlg = true;
            } else {
                $arrDataParams['txt_SeikyuTitle'] = $arrPostParams['txt_SeikyuTitle'];
            }
        }

        //請求書金額タイトル txt_SeikyuKingakuTitle
        if(empty($arrPostParams['txt_SeikyuKingakuTitle']))
        {
            $arrErrorList['fields']['insert']['txt_SeikyuKingakuTitle'][] = "入力してください。";
            $bolErrorFlg = true;
        }
        else
        {
            $strSeikyuKingakuTitle = trim($arrPostParams['txt_SeikyuKingakuTitle']);
            if(mb_strlen($strSeikyuKingakuTitle) > 15)
            {
                $arrErrorList['fields']['insert']['txt_SeikyuKingakuTitle'][] = "15文字以下で入力してください";
                $bolErrorFlg = true;
            } else {
                $arrDataParams['txt_SeikyuKingakuTitle'] = $arrPostParams['txt_SeikyuKingakuTitle'];
            }
        }

        //支払期限タイトル txt_ShiharaiKigenTitle
        if(empty($arrPostParams['txt_ShiharaiKigenTitle']))
        {
            $arrErrorList['fields']['insert']['txt_ShiharaiKigenTitle'][] = "入力してください。";
            $bolErrorFlg = true;
        }
        else
        {
            $strShiharaiKigenTitle = trim($arrPostParams['txt_ShiharaiKigenTitle']);
            if(mb_strlen($strShiharaiKigenTitle) > 15)
            {
                $arrErrorList['fields']['insert']['txt_ShiharaiKigenTitle'][] = "15文字以下で入力してください";
                $bolErrorFlg = true;
            } else {
                $arrDataParams['txt_ShiharaiKigenTitle'] = $arrPostParams['txt_ShiharaiKigenTitle'];
            }
        }
        //前回ご請求金額 txt_ZenkaiSeikyu
        if(empty($arrPostParams['txt_ZenkaiSeikyu']))
        {
            $arrErrorList['fields']['insert']['txt_ZenkaiSeikyu'][] = "入力してください。";
            $bolErrorFlg = true;
        }
        else
        {
            $strZenkaiSeikyu = trim($arrPostParams['txt_ZenkaiSeikyu']);
            if(mb_strlen($strZenkaiSeikyu) > 15)
            {
                $arrErrorList['fields']['insert']['txt_ZenkaiSeikyu'][] = "15文字以下で入力してください";
                $bolErrorFlg = true;
            } else {
                $arrDataParams['txt_ZenkaiSeikyu'] = $arrPostParams['txt_ZenkaiSeikyu'];
            }
        }

        //前回ご入金金額 txt_ZenkaiNyukin
        if(empty($arrPostParams['txt_ZenkaiNyukin']))
        {
            $arrErrorList['fields']['insert']['txt_ZenkaiNyukin'][] = "入力してください。";
            $bolErrorFlg = true;
        }
        else
        {
            $strZenkaiNyukin = trim($arrPostParams['txt_ZenkaiNyukin']);
            if(mb_strlen($strZenkaiNyukin) > 15)
            {
                $arrErrorList['fields']['insert']['txt_ZenkaiNyukin'][] = "15文字以下で入力してください";
                $bolErrorFlg = true;
            } else {
                $arrDataParams['txt_ZenkaiNyukin'] = $arrPostParams['txt_ZenkaiNyukin'];
            }
        }
        //調整金額 txt_Chousei
        if(empty($arrPostParams['txt_Chousei']))
        {
            $arrErrorList['fields']['insert']['txt_Chousei'][] = "入力してください。";
            $bolErrorFlg = true;
        }
        else
        {
            $strChousei = trim($arrPostParams['txt_Chousei']);
            if(mb_strlen($strChousei) > 15)
            {
                $arrErrorList['fields']['insert']['txt_Chousei'][] = "15文字以下で入力してください";
                $bolErrorFlg = true;
            } else {
                $arrDataParams['txt_Chousei'] = $arrPostParams['txt_Chousei'];
            }
        }
        //差引繰越金額 txt_SashihikiKurikoshi
        if(empty($arrPostParams['txt_SashihikiKurikoshi']))
        {
            $arrErrorList['fields']['insert']['txt_SashihikiKurikoshi'][] = "入力してください。";
            $bolErrorFlg = true;
        }
        else
        {
            $strSashihikiKurikoshi = trim($arrPostParams['txt_SashihikiKurikoshi']);
            if(mb_strlen($strSashihikiKurikoshi) > 15)
            {
                $arrErrorList['fields']['insert']['txt_SashihikiKurikoshi'][] = "15文字以下で入力してください";
                $bolErrorFlg = true;
            } else {
                $arrDataParams['txt_SashihikiKurikoshi'] = $arrPostParams['txt_SashihikiKurikoshi'];
            }
        }

        //追加項目1 txt_Tsuika1
        if(!empty($arrPostParams['txt_Tsuika1']))
        {
            $strTsuika1 = trim($arrPostParams['txt_Tsuika1']);
            if(mb_strlen($strTsuika1) > 15)
            {
                $arrErrorList['fields']['insert']['txt_Tsuika1'][] = "15文字以下で入力してください";
                $bolErrorFlg = true;
            } else {
                $arrDataParams['txt_Tsuika1'] = $arrPostParams['txt_Tsuika1'];
            }
        }


        //追加項目2 txt_Tsuika2
        if(!empty($arrPostParams['txt_Tsuika2']))
        {
            $strTsuika2 = trim($arrPostParams['txt_Tsuika2']);
            if(mb_strlen($strTsuika2) > 15)
            {
                $arrErrorList['fields']['insert']['txt_Tsuika2'][] = "15文字以下で入力してください";
                $bolErrorFlg = true;
            } else {
                $arrDataParams['txt_Tsuika2'] = $arrPostParams['txt_Tsuika2'];
            }
        }

        // 追加項目3 txt_Tsuika3
        if(!empty($arrPostParams['txt_Tsuika3']))
        {
            $strTsuika3 = trim($arrPostParams['txt_Tsuika3']);
            if(mb_strlen($strTsuika3) > 15)
            {
                $arrErrorList['fields']['insert']['txt_Tsuika3'][] = "15文字以下で入力してください";
                $bolErrorFlg = true;
            } else {
                $arrDataParams['txt_Tsuika3'] = $arrPostParams['txt_Tsuika3'];
            }
        }

        // 追加項目4 txt_Tsuika4
        if(!empty($arrPostParams['txt_Tsuika4']))
        {
            $strTsuika4 = trim($arrPostParams['txt_Tsuika4']);
            if(mb_strlen($strTsuika4) > 15)
            {
                $arrErrorList['fields']['insert']['txt_Tsuika4'][] = "15文字以下で入力してください";
                $bolErrorFlg = true;
            } else {
                $arrDataParams['txt_Tsuika4'] = $arrPostParams['txt_Tsuika4'];
            }
        }

        // 追加項目5 txt_Tsuika5
        if(!empty($arrPostParams['txt_Tsuika5']))
        {
            $strTsuika5 = trim($arrPostParams['txt_Tsuika5']);
            if(mb_strlen($strTsuika5) > 15)
            {
                $arrErrorList['fields']['insert']['txt_Tsuika5'][] = "15文字以下で入力してください";
                $bolErrorFlg = true;
            } else {
                $arrDataParams['txt_Tsuika5'] = $arrPostParams['txt_Tsuika5'];
            }
        }

        // 追加項目6 txt_Tsuika6
        if(!empty($arrPostParams['txt_Tsuika6']))
        {
            $strTsuika6 = trim($arrPostParams['txt_Tsuika6']);
            if(mb_strlen($strTsuika6) > 15)
            {
                $arrErrorList['fields']['insert']['txt_Tsuika6'][] = "15文字以下で入力してください";
                $bolErrorFlg = true;
            } else {
                $arrDataParams['txt_Tsuika6'] = $arrPostParams['txt_Tsuika6'];
            }
        }

        //請求書敬称リスト sel_AtesakiKeishou
        if(isset($arrPostParams['sel_AtesakiKeishou']) || !array_key_exists($arrPostParams['sel_AtesakiKeishou'], $arrAtesakiKeishoList))
        {
            $arrDataParams['sel_AtesakiKeishou'] = (int)$arrPostParams['sel_AtesakiKeishou'];
        }
        else
        {
            $arrErrorList['fields']['insert']['sel_AtesakiKeishou'][] = "内容が不正です。";
            $bolErrorFlg = true;
        }
        //請求書文言 txt_SeikyuMongon
        $strSeikyuMongon = trim($arrPostParams['txt_SeikyuMongon']);
        if(mb_strlen($strSeikyuMongon) > 50)
        {
            $arrErrorList['fields']['insert']['txt_SeikyuMongon'][] = "50文字以下で入力してください";
            $bolErrorFlg = true;
        } else {
            $arrDataParams['txt_SeikyuMongon'] = $strSeikyuMongon;
        }
        //入金方法 sel_NyukinHoho
        if(isset($arrPostParams['sel_NyukinHoho']) || !array_key_exists($arrPostParams['sel_NyukinHoho'], $arrNyukinHohoList))
        {
            $arrDataParams['sel_NyukinHoho'] = (int)$arrPostParams['sel_NyukinHoho'];
        }
        else
        {
            $arrErrorList['fields']['insert']['sel_NyukinHoho'][] = "内容が不正です。";
            $bolErrorFlg = true;
        }
        //標準課税区分 sel_ZeiKb
        if(isset($arrPostParams['sel_ZeiKb']) || !array_key_exists($arrPostParams['sel_ZeiKb'], $arrZeiKbList))
        {
            $arrDataParams['sel_ZeiKb'] = (int)$arrPostParams['sel_ZeiKb'];
        }
        else
        {
            $arrErrorList['fields']['insert']['sel_ZeiKb'][] = "内容が不正です。";
            $bolErrorFlg = true;
        }

        //標準消費税計算単位 sel_SeikyuTaxUnit
        if(isset($arrPostParams['sel_SeikyuTaxUnit']) || !array_key_exists($arrPostParams['sel_SeikyuTaxUnit'], $arrSeikyuTaxUnitList))
        {
            $arrDataParams['sel_SeikyuTaxUnit'] = (int)$arrPostParams['sel_SeikyuTaxUnit'];
        }
        else
        {
            $arrErrorList['fields']['insert']['sel_SeikyuTaxUnit'][] = "内容が不正です。";
            $bolErrorFlg = true;
        }
        //標準請求書出力パターン sel_SeikyuPattern
        if(isset($arrPostParams['sel_SeikyuPattern']) || !array_key_exists($arrPostParams['sel_SeikyuPattern'], $arrSeikyuPatternList))
        {
            $arrDataParams['sel_SeikyuPattern'] = (int)$arrPostParams['sel_SeikyuPattern'];
        }
        else
        {
            $arrErrorList['fields']['insert']['sel_SeikyuPattern'][] = "内容が不正です。";
            $bolErrorFlg = true;
        }
        //消費税丸め区分 sel_ZeiMarumeKb
        if(isset($arrPostParams['sel_ZeiMarumeKb']) || !array_key_exists($arrPostParams['sel_ZeiMarumeKb'], $arrZeiMarumeKbList))
        {
            $arrDataParams['sel_ZeiMarumeKb'] = (int)$arrPostParams['sel_ZeiMarumeKb'];
        }
        else
        {
            $arrErrorList['fields']['insert']['sel_ZeiMarumeKb'][] = "内容が不正です。";
            $bolErrorFlg = true;
        }

        //消費税端数処理 sel_ZeiHasuKb
        if(isset($arrPostParams['sel_ZeiHasuKb']) || !array_key_exists($arrPostParams['sel_ZeiHasuKb'], $arrZeiHasuKbList))
        {
            $arrDataParams['sel_ZeiHasuKb'] = (int)$arrPostParams['sel_ZeiHasuKb'];
        }
        else
        {
            $arrErrorList['fields']['insert']['sel_ZeiHasuKb'][] = "内容が不正です。";
            $bolErrorFlg = true;
        }
        //締区分 sel_SeikyuShimeKb
        if(isset($arrPostParams['sel_SeikyuShimeKb']) || !array_key_exists($arrPostParams['sel_SeikyuShimeKb'], $arrSeikyuShimeKbList))
        {
            $arrDataParams['sel_SeikyuShimeKb'] = $arrPostParams['sel_SeikyuShimeKb'];
        }
        else
        {
            $arrErrorList['fields']['insert']['sel_SeikyuShimeKb'][] = "内容が不正です。";
            $bolErrorFlg = true;
        }
        // 締日 txt_Shimebi
        if((int)$arrPostParams['sel_SeikyuShimeKb'] === SeikyuShimeKb::CLOSING) {
            if(isset($arrPostParams['txt_Shimebi']))
            {
                $strShimebi = trim($arrPostParams['txt_Shimebi']);
                //  半角数字チェック
                if(!preg_match("/^[0-9]+$/", $strShimebi))
                {
                    $arrErrorList['fields']['insert']['txt_Shimebi'][] = "半角数字で入力してください";
                    $bolErrorFlg = true;
                }
                else
                {
                    if(strlen($strShimebi) > 2)
                    {
                        $arrErrorList['fields']['insert']['txt_Shimebi'][] = "2文字以下で入力してください";
                        $bolErrorFlg = true;
                    } else {
                        $arrDataParams['txt_Shimebi'] = $arrPostParams['txt_Shimebi'];
                    }
                    $intShimebi = (int)($strShimebi);
                    if($intShimebi < 1 || ($intShimebi > 31 && $intShimebi !== 99))
                    {
                        $arrErrorList['fields']['insert']['txt_Shimebi'][] = "1から31、または99を入力してください";
                        $bolErrorFlg = true;
                    } else {
                        $arrDataParams['txt_Shimebi'] = $arrPostParams['txt_Shimebi'];
                    }
                }
            }
            else
            {
                $arrErrorList['fields']['insert']['txt_Shimebi'][] = "入力してください。";
                $bolErrorFlg = true;
            }
        }

        //入金サイト sel_NyukinSiteKb
        if(isset($arrPostParams['sel_NyukinSiteKb']) || !array_key_exists($arrPostParams['sel_NyukinSiteKb'], $arrNyukinSiteKbList))
        {
            $arrDataParams['sel_NyukinSiteKb'] = $arrPostParams['sel_NyukinSiteKb'];
        }
        else
        {
            $arrErrorList['fields']['insert']['sel_NyukinSiteKb'][] = "内容が不正です。";
            $bolErrorFlg = true;
        }
        //入金日 txt_NyukinSiteDate
        if(isset($arrPostParams['txt_NyukinSiteDate']) && $arrPostParams['txt_NyukinSiteDate'] !== "")
        {
            //  半角数字チェック
            $strNyukinSiteDate = trim($arrPostParams['txt_NyukinSiteDate']);
            if(!preg_match("/^[0-9]+$/", $strNyukinSiteDate))
            {
                $arrErrorList['fields']['insert']['txt_NyukinSiteDate'][] = "半角数字で入力してください";
                $bolErrorFlg = true;
            }
            else
            {
                if(strlen($strNyukinSiteDate) > 2)
                {
                    $arrErrorList['fields']['insert']['txt_NyukinSiteDate'][] = "2文字以下で入力してください";
                    $bolErrorFlg = true;
                } else {
                    $arrDataParams['txt_NyukinSiteDate'] = $arrPostParams['txt_NyukinSiteDate'];

                }
                $intNyukinSiteDate = (int)($strNyukinSiteDate);
                if($intNyukinSiteDate < 1 || ($intNyukinSiteDate > 31 && $intNyukinSiteDate !== 99))
                {
                    $arrErrorList['fields']['insert']['txt_NyukinSiteDate'][] = "1から31、または99を入力してください";
                    $bolErrorFlg = true;
                } else {
                    $arrDataParams['txt_NyukinSiteDate'] = $arrPostParams['txt_NyukinSiteDate'];
                }
            }
        }

        // 請求書備考 txa_Bikou
        $strBikou = trim($arrPostParams['txa_Bikou']);
        if( mb_strlen($strBikou) > 500)
        {
            $arrErrorList['fields']['insert']['txa_Bikou'][] = "500文字以下で入力してください";
            $bolErrorFlg = true;
        } else {
            $arrPostParams['txa_Bikou'] = $strBikou;
            $arrDataParams['txa_Bikou'] = $arrPostParams['txa_Bikou'];
        }

        //エラーならtrueを返す
        if($bolErrorFlg)
        {
            $this->arrDataParams = $arrDataParams;
            $this->arrErrorList = $arrErrorList;
            return true;
        }

        return false;
    }

    //↓以下の３つは各画面で個別に実装する事。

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
     * @throws AspitException DBエラー発生時
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            //・発注想定日を基点日とする
        //    $thf020objDao = new Thf020Dao($this);
        //    $this->baseDate = $thf020objDao->selectHacchuSouteiDate();
            $this->baseDate = "a";
        }
        return $this->baseDate;
    }
}