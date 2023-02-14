<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu;

//インポート
use App\Controller\Food\BaseAspitSeikyuController;
use App\Controller\Food\Seikyu\Dao\Asuw012Dao;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Dao\Food\Seikyu\roleDao;
use App\Common\Enum\Food\Seikyu\OnOff;

/**
 * 権限設定マスタ　設定一覧
 *
 * URL:/ASPIT2/food/seikyu/asuw012 と対応。
 *
 * @category Controller
 * @version  Rev 0.0.1   作成 by 村上瑞那
 */
class Asuw012Controller extends BaseAspitSeikyuController
{
    /** 画面Revision。 */
    const REVISION = '22.3.10';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    //エラー情報：他メソッドと連携用にクラスで定義
    private $arrErrorList = [
        'area' => [], //相関エラー：画面上部で出すエラー
        'fields' => [], //各項目（単項目）エラー：各項目で出すエラー '[search|insert]''[フィールド名]' => ['エラーメッセージ'[, 'エラーメッセージ']...],
    ];

    //検索項目：他メソッドと連携用にクラスで定義
    private $arrSearchParams = [
        'searched' => false, //リクエストを処理したらtrue
        // 'sel_DispNum' => 1, //ここはフォーム用にIDをセット　$arrPagingData->limitに値をセット
        'sel_RoleCd' => '0',
    ];

    //データ項目：他メソッドと連携用にクラスで定義
    private $arrDataParams = [
        'hid_rolestate' => 'select',
    ];

    private $arrTempData = [];

    /**
     * 権限設定マスタ設定　一覧表示
     */
    public function index()
    {
        //オペレーションログ　規定
        $this->logger->operation('ASUW012画面初期表示');

        //規定
        parent::initializeForIndexPage(10002, 0);

        //エラーリスト：クラスで定義した変数をセット
        $arrErrorList = $this->arrErrorList;

        //検索項目：クラスで定義した変数をセット
        $arrSearchParams = $this->arrSearchParams;

        //データ項目：クラスで定義した変数をセット
        $arrDataParams = $this->arrDataParams;

        // 初期化
        $arrRoleNameList = [];
        $bolDisabledRole = false;

        //ロール名リスト
        $objDao = new Asuw012Dao($this);
        $arrRoleData = $objDao->getRoleData();

        foreach ($arrRoleData as $array) {
            $arrRoleNameList[$array['利用者区分'] . "-" . $array['階層1CD'] . "-" . $array['ﾛｰﾙCD']] = $array['ﾛｰﾙ名'];
            $arrRoleCdList[$array['利用者区分']][$array['階層1CD']] = $array['ﾛｰﾙCD'];
        }

        if($arrRoleData) {
            //新規作成用ロールCD
            $intNewRoleCd = $objDao->getMaxRoleCd();
            $strNewRoleCd = (string)($intNewRoleCd + 1);
            // 初期表示用のデータ取得
            $arrFirstRoleData = array_shift($arrRoleData);
            $arrRoleSetteiData = $objDao->getRoleSetteiData($arrFirstRoleData);

            // 全階層閲覧フラグ
            $arrDataParams['chkKengen_all'] = (int)$arrFirstRoleData['全階層閲覧ﾌﾗｸﾞ'];
        } else {
            $arrDataParams['hid_rolestate'] = 'noRoleData';
            $arrRoleSetteiData = $objDao->getKinouData();
            $strNewRoleCd = '1';
            $arrDataParams['chkKengen_all'] = OnOff::OFF;
        }

        // 登録データ用配列
        $arrInsertData = [];

        // 機能名リスト
        $arrKinouNameList = $objDao->getKinouName();

        // M_機能マスタデータ取得
        $arrKinouData = $objDao->getKinouData();
        foreach ($arrKinouData as $array) {
            $arrKinouKengen[$array['機能ID']] = [
                '参照フラグ' => $array['参照フラグ'],
                '登録フラグ' => $array['登録フラグ'],
                '承認フラグ' => $array['承認フラグ'],
                '公開フラグ' => $array['公開フラグ'],
                'DLフラグ' => $array['DLフラグ']
            ];
        }

        // 成功リスト
        $arrSuccessList = array();

        //リクエスト取得：リクエストが無い場合は初期設定としてデータを取得しない
        if ($this->request->is('post'))
        {
            $arrPostParams = $this->request->getData();

            //$arrPostParams['strFormType']に応じて、フォームデータ処理メソッドに飛ばしてCrud処理を行う。
            $strFormType = (empty($arrPostParams['strFormType']) ? "": $arrPostParams['strFormType']);
            switch($strFormType)
            {
                case 'insert': //登録
                    if($this->insertRole($arrPostParams))
                    {
                        $arrErrorList = $this->arrErrorList;
                        //View用変数を渡す
                        $arrDataParams = $arrPostParams;
                        $arrRoleSetteiData = $this->arrTempData;
                    }
                    else
                    {
                        $arrSuccessList[] = "データを登録しました";
                        $strSelRole = $arrPostParams['sel_RoleCd'];
                        $arrSelRole = explode("-", $strSelRole);
                        $strRiyouKbn = $arrSelRole[0];
                        $strKigyoCd = $arrSelRole[1];
                        $strRoleCd = $arrSelRole[2];
                        $arrPostParams['階層1CD'] = $strKigyoCd;
                        $arrPostParams['利用者区分'] = $strRiyouKbn;
                        $arrPostParams['ﾛｰﾙCD'] = $strRoleCd;
                        $arrRoleSetteiData = $objDao->getRoleSetteiData($arrPostParams);
                    }
                    $arrRoleData = $objDao->getRoleData();
                    foreach ($arrRoleData as $array) {
                        $arrRoleNameList[$array['利用者区分'] . "-" . $array['階層1CD'] . "-" . $array['ﾛｰﾙCD']] = $array['ﾛｰﾙ名'];
                    }
                    if(!empty($arrPostParams['chkKengen_all'])){
                        $arrDataParams['chkKengen_all'] = OnOff::ON;
                    }else {
                        $arrDataParams['chkKengen_all'] = OnOff::OFF;
                    }
                    break;
                case 'new_insert': //新規登録
                    if($this->newInsertRole($arrPostParams))
                    {
                        $arrErrorList = $this->arrErrorList;
                        //View用変数を渡す
                        $arrDataParams = $arrPostParams;
                        $arrRoleSetteiData = $this->arrTempData;
                    }
                    else
                    {
                        $arrSuccessList[] = "データを登録しました";
                        $arrPostParams['ﾛｰﾙCD'] = $strNewRoleCd;
                        $arrRoleSetteiData = $objDao->getRoleSetteiData($arrPostParams);
                    }
                    $arrDataParams = $arrPostParams;
                    $arrDataParams['hid_rolestate'] = 'create';

                    if(!empty($arrPostParams['chkKengen_all'])){
                        $arrDataParams['chkKengen_all'] = OnOff::ON;
                    }else {
                        $arrDataParams['chkKengen_all'] = OnOff::OFF;
                    }
                    break;
                case 'delete': //削除
                    if($this->deleteRole($arrPostParams))
                    {
                        $arrErrorList = $this->arrErrorList;
                        //View用変数を渡す
                        $arrDataParams = $arrPostParams;
                    }
                    else
                    {
                        $arrRoleNameList = [];
                        $arrRoleData = $objDao->getRoleData();
                        foreach ($arrRoleData as $array) {
                            $arrRoleNameList[$array['利用者区分'] . "-" . $array['階層1CD'] . "-" . $array['ﾛｰﾙCD']] = $array['ﾛｰﾙ名'];
                        }
                        $arrFirstRoleData = array_shift($arrRoleData);
                        $arrRoleSetteiData = $objDao->getRoleSetteiData($arrFirstRoleData);
                        $arrSuccessList[] = "データを登録しました";
                    }
                    $arrDataParams = $arrPostParams;
                    break;
                case 'roleName': //ロール名チェンジ
                    $strSelRole = $arrPostParams['sel_RoleCd'];
                    $arrSelRole = explode("-", $strSelRole);
                    $strRiyouKbn = $arrSelRole[0];
                    $strKigyoCd = $arrSelRole[1];
                    $strRoleCd = $arrSelRole[2];
                    $arrPostParams['階層1CD'] = $strKigyoCd;
                    $arrPostParams['利用者区分'] = $strRiyouKbn;
                    $arrPostParams['ﾛｰﾙCD'] = $strRoleCd;
                    $arrRoleSetteiData = $objDao->getRoleSetteiData($arrPostParams);
                    $arrDataParams = $arrPostParams;
                    // 全階層閲覧フラグ
                    $arrRoleData = $objDao->getRoleData();
                    foreach ($arrRoleData as $array) {
                        if(
                            $array['利用者区分'] === $strRiyouKbn
                            && $array['階層1CD'] === $strKigyoCd
                            && $array['ﾛｰﾙCD'] === $strRoleCd
                        ) {
                            $arrDataParams['chkKengen_all'] = (int)$array['全階層閲覧ﾌﾗｸﾞ'];
                            break;
                        }
                    }
                    break;
                case 'createRole': //新規ロール作成
                    if($arrDataParams['hid_rolestate'] === 'noRoleData'){
                        $arrDataParams = $arrPostParams;
                        $arrDataParams['hid_rolestate'] = 'noRoleData';
                    }else {
                        $arrDataParams = $arrPostParams;
                    }
                    $arrRoleSetteiData = $objDao->getKinouData();
                    $arrDataParams['chkKengen_all'] = OnOff::OFF;
                    break;
                case 'selectRole': //セレクトロール
                    reset($arrRoleNameList);
                    $arrRoleSetteiData = $objDao->getRoleSetteiData($arrFirstRoleData);
                    // 全階層閲覧フラグ
                    $arrRoleData = $objDao->getRoleData();
                    $arrRoleData = array_shift($arrRoleData);
                    $arrDataParams['chkKengen_all'] = (int)$arrRoleData['全階層閲覧ﾌﾗｸﾞ'];
                    break;
                case 'tanto_role': //担当紐づけ
                    if($this->tanto_role($arrPostParams))
                    {
                        $arrErrorList = $this->arrErrorList;
                        //View用変数を渡す
                        $arrDataParams = $arrPostParams;
                    }
                    else
                    {
                        $arrSuccessList[] = "担当を紐づけました";
                    }
                    $strSelRole = $arrPostParams['sel_RoleCd'];
                    $arrSelRole = explode("-", $strSelRole);
                    $strRiyouKbn = $arrSelRole[0];
                    $strKigyoCd = $arrSelRole[1];
                    $strRoleCd = $arrSelRole[2];
                    $arrPostParams['階層1CD'] = $strKigyoCd;
                    $arrPostParams['利用者区分'] = $strRiyouKbn;
                    $arrPostParams['ﾛｰﾙCD'] = $strRoleCd;
                    $arrRoleSetteiData = $objDao->getRoleSetteiData($arrPostParams);
                    $arrDataParams = $arrPostParams;
                    // 全階層閲覧フラグ
                    $arrRoleData = $objDao->getRoleData();
                    foreach ($arrRoleData as $array) {
                        if(
                            $array['利用者区分'] === $strRiyouKbn
                            && $array['階層1CD'] === $strKigyoCd
                            && $array['ﾛｰﾙCD'] === $strRoleCd
                        ) {
                            $arrDataParams['chkKengen_all'] = (int)$array['全階層閲覧ﾌﾗｸﾞ'];
                            break;
                        }
                    }
                    break;
                default:
                    $arrRoleSetteiData = $objDao->getKinouData();
                    $arrErrorList = $this->arrErrorList;
            }
        }

        // 更新不可ロールかチェック
        if (
            isset($arrRoleSetteiData[0]['利用者区分'])
            && isset($arrRoleSetteiData[0]['階層1CD'])
            && (int) $arrRoleSetteiData[0]['利用者区分'] === roleDao::DISABLED_USER_TYPE
            && (int) $arrRoleSetteiData[0]['階層1CD'] === roleDao::DISABLED_HIERARCHY_1_CD
        ) {
            $bolDisabledRole = true;
        }

        // ユーザリスト
        $arrgetUserData = $objDao->getUserData();
        $arrgetUserRole = [];
        if (
            isset($arrRoleSetteiData[0]['利用者区分'])
            && isset($arrRoleSetteiData[0]['階層1CD'])
            && isset($arrRoleSetteiData[0]['ﾛｰﾙCD'])
        ) {
            $arrgetUserRole = $objDao->getUserRole([
                'ﾛｰﾙ利用者区分' => $arrRoleSetteiData[0]['利用者区分'],
                'ﾛｰﾙ階層1CD' => $arrRoleSetteiData[0]['階層1CD'],
                'ﾛｰﾙCD' => $arrRoleSetteiData[0]['ﾛｰﾙCD'],
            ]);
        }

        foreach ($arrgetUserData as $array) {
            $bolChecked = false;
            foreach ($arrgetUserRole as $data) {
                if ($array['ﾕｰｻﾞID'] === $data['ﾕｰｻﾞID']) {
                    $bolChecked = true;
                    break;
                }
            }
            $arrUserDataList[$array['ﾕｰｻﾞID']] = [
                'checked' => $bolChecked,
                'ﾕｰｻﾞ名' => $array['ﾕｰｻﾞ名']
            ];
        }

        // ソート処理
        $arrBuffRoleSetteiData = $arrRoleSetteiData;
        $arrRoleSetteiData = array();
        foreach( $arrKinouNameList as $key => $val ){
            for( $i=0; $i<count($arrBuffRoleSetteiData); $i++ ){
                if( $key === $arrBuffRoleSetteiData[$i]['機能ID'] ){
                    $arrRoleSetteiData[] = $arrBuffRoleSetteiData[$i];
                    break;
                }
            }
        }

        //View用変数を渡す
        $this->set(compact(
            'arrRoleSetteiData', 'arrSearchParams', 'arrDataParams', 'arrRoleNameList', 'arrKinouNameList',
            'arrUserDataList', 'arrSuccessList', 'arrErrorList', 'arrKinouKengen', 'bolDisabledRole'
        ));
    }

    /**
     * 「M_ﾛｰﾙ」データ 登録処理
     *
     * @param array $arrPostParams ポストデータ配列
     * @return bool true/エラーあり、false/登録成功
     */
    private function insertRole(array $arrPostParams): bool
    {
        //オペレーションログ
        $this->logger->operation('ASUW012/insert 「M_ﾛｰﾙ」データ 登録処理');

        $objDao = new Asuw012Dao($this);

        //エラー
        $bolErrorFlg = false;
        $arrErrorList = $this->arrErrorList;

        $strSelRole = $arrPostParams['sel_RoleCd'];
        $arrSelRole = explode("-", $strSelRole);
        $strRiyouKbn = $arrSelRole[0];
        $strKigyoCd = $arrSelRole[1];
        $strRoleCd = $arrSelRole[2];
        $arrPostParams['階層1CD'] = $strKigyoCd;
        $arrPostParams['利用者区分'] = $strRiyouKbn;
        $arrPostParams['ﾛｰﾙCD'] = $strRoleCd;

        // データ保持用の配列
        $this->saveTempData($arrPostParams);

        // 利用者区分=0、階層1CD=0のﾛｰﾙは変更不可
        if(($arrPostParams['階層1CD'] === "0") && ($arrPostParams['利用者区分'] === "0"))
        {
            $arrErrorList['area'][] = "このロールは変更できません";
            $this->arrErrorList = $arrErrorList;
            return true;
        }

        //ロール名　roleText
        if($arrPostParams['roleText'] === "")
        {
            $arrErrorList['fields']['insert']['roleText'][] = "入力してください。";
            $bolErrorFlg = true;
        }

        //エラーならtrueを返す
        if($bolErrorFlg)
        {
            $this->arrErrorList = $arrErrorList;
            return true;
        }
        $strRoleCd = $arrPostParams['sel_RoleCd'];
        $strInsertData = $arrPostParams['insertData'];
        // カンマ区切りのデータを配列にする
        if($strInsertData !== "") {
            $arrInsertDataNum = explode(",", $strInsertData);
        } else {
            $arrInsertDataNum = [];
        }
        $arrInsertData = [];

        foreach($arrInsertDataNum as $value) {
            if(!empty($_POST['chkSansho'.$value])){
                $strChkSansho = $arrPostParams['chkSansho'.$value];
            } else{
                $strChkSansho = "off";
            }
            if(!empty($_POST['chkTouroku'.$value])){
                $strChkTouroku = $arrPostParams['chkTouroku'.$value];
            } else {
                $strChkTouroku = "off";
            }
            if(!empty($_POST['chkShounin'.$value])){
                $strChkShounin = $arrPostParams['chkShounin'.$value];
            } else{
                $strChkShounin = "off";
            }
            if(!empty($_POST['chkKoukai'.$value])){
                $strChkKoukai = $arrPostParams['chkKoukai'.$value];
            } else{
                $strChkKoukai = "off";
            }
            if(!empty($_POST['chkDl'.$value])){
                $strChkDl = $arrPostParams['chkDl'.$value];
            } else{
                $strChkDl = "off";
            }
            $arrInsertData[$value] = [
                'kinouID' => $arrPostParams['kinouID'.$value],
                'chkSansho' => $strChkSansho,
                'chkTouroku' => $strChkTouroku,
                'chkShounin' => $strChkShounin,
                'chkKoukai' => $strChkKoukai,
                'chkDl' => $strChkDl,
            ];
        }

        // 全階層閲覧権限
        if(!empty($_POST['chkKengen_all'])){
            $arrPostParams['chkKengen_all'] = "on";
        }else {
            $arrPostParams['chkKengen_all'] = "off";
        }

        // M_ﾛｰﾙ 更新
        if(!$objDao->updateRole($arrPostParams))
        {
            $arrErrorList['area'][] = "登録に失敗しました。";
            $this->arrErrorList = $arrErrorList;
            return true;
        }

        $arrPostParams['kinouIDs'] = [];
        foreach($arrInsertData as $array) {
            $arrPostParams['kinouIDs'][] = $array['kinouID'];
        }

        // 更新データが存在しない場合、M_ﾛｰﾙ設定は操作しない
        if (!empty($arrInsertData)) {
            //M_ﾛｰﾙ設定　削除
            if(!$objDao->deleteRoleSettei($arrPostParams))
            {
                $arrErrorList['area'][] = "登録に失敗しました。";
                $this->arrErrorList = $arrErrorList;
                return true;
            }

            //M_ﾛｰﾙ設定　登録
            foreach($arrInsertData as $array) {
                if(!$objDao->insertRoleSettei($array, $arrPostParams['ﾛｰﾙCD']))
                {
                    $arrErrorList['area'][] = "登録に失敗しました。";
                    $this->arrErrorList = $arrErrorList;
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * 「M_ﾛｰﾙ」データ新規登録処理
     *
     * @param array $arrPostParams ポストデータ配列
     * @return bool true/エラーあり、false/登録成功
     */
    private function newInsertRole(array $arrPostParams): bool
    {
        //オペレーションログ
        $this->logger->operation('ASUW012/insert 「M_ﾛｰﾙ」データ新規登録処理');

        $objDao = new Asuw012Dao($this);

        //新規作成用ロールCD
        $intNewRoleCd = (int)$objDao->getMaxRoleCd();
        $strNewRoleCd = (string)($intNewRoleCd + 1);

        //エラー
        $bolErrorFlg = false;
        $arrErrorList = $this->arrErrorList;

        // データ保持用の配列
        $this->saveTempData($arrPostParams);

        //データフォーム
        //ロール名　roleText
        if($arrPostParams['roleText'] === "")
        {
            $arrErrorList['fields']['insert']['roleText'][] = "入力してください。";
            $bolErrorFlg = true;
        }

        //エラーならtrueを返す
        if($bolErrorFlg)
        {
            $this->arrErrorList = $arrErrorList;
            return true;
        }

        $strInsertData = $arrPostParams['insertData'];

        // カンマ区切りのデータを配列にする
        if($strInsertData !== "") {
            $arrInsertDataNum = explode(",", $strInsertData);
        } else {
            $arrInsertDataNum = [];
        }
        $arrInsertData = [];
        foreach($arrInsertDataNum as $value) {
            if(!empty($_POST['chkSansho'.$value])){
                $strChkSansho = $arrPostParams['chkSansho'.$value];
            }else{
                $strChkSansho = "off";
            }
            if(!empty($_POST['chkTouroku'.$value])){
                $strChkTouroku = $arrPostParams['chkTouroku'.$value];
            } else {
                $strChkTouroku = "off";
            }
            if(!empty($_POST['chkShounin'.$value])){
                $strChkShounin = $arrPostParams['chkShounin'.$value];
            }else{
                $strChkShounin = "off";
            }
            if(!empty($_POST['chkKoukai'.$value])){
                $strChkKoukai = $arrPostParams['chkKoukai'.$value];
            }else{
                $strChkKoukai = "off";
            }
            if(!empty($_POST['chkDl'.$value])){
                $strChkDl = $arrPostParams['chkDl'.$value];
            }else{
                $strChkDl = "off";
            }
            $arrInsertData[$value] = [
                'kinouID' => $arrPostParams['kinouID'.$value],
                'chkSansho' => $strChkSansho,
                'chkTouroku' => $strChkTouroku,
                'chkShounin' => $strChkShounin,
                'chkKoukai' => $strChkKoukai,
                'chkDl' => $strChkDl,
            ];
        }

        // 全階層閲覧権限
        if(!empty($_POST['chkKengen_all'])){
            $arrPostParams['chkKengen_all'] = "on";
        }else {
            $arrPostParams['chkKengen_all'] = "off";
        }

        //M_ﾛｰﾙ 登録
        if(!$objDao->insertRole($strNewRoleCd, $arrPostParams))
        {
            $arrErrorList['area'][] = "登録に失敗しました。";
            $this->arrErrorList = $arrErrorList;
            return true;
        }

        //M_ﾛｰﾙ設定　登録
        foreach($arrInsertData as $array) {
            if(!$objDao->insertRoleSettei($array, $strNewRoleCd))
            {
                $arrErrorList['area'][] = "登録に失敗しました。";
                $this->arrErrorList = $arrErrorList;
                return true;
            }
        }
        return false;
    }

    /**
     * 「M_ﾕｰｻﾞﾛｰﾙ」データ 登録処理
     *
     * @param array $arrPostParams ポストデータ配列
     * @return bool true/エラーあり、false/登録成功
     */
    private function tanto_role(array $arrPostParams): bool
    {
        //オペレーションログ
        $this->logger->operation('ASUW012/tanto_role [M_ﾕｰｻﾞﾛｰﾙ」データ 登録処理');
        $objDao = new Asuw012Dao($this);

        $strSelRole = $arrPostParams['sel_RoleCd'];
        $arrSelRole = explode("-", $strSelRole);
        $strRiyouKbn = $arrSelRole[0];
        $strKigyoCd = $arrSelRole[1];
        $strRoleCd = $arrSelRole[2];
        $arrPostParams['階層1CD'] = $strKigyoCd;
        $arrPostParams['利用者区分'] = $strRiyouKbn;
        $arrPostParams['ﾛｰﾙCD'] = $strRoleCd;
        $strInsertTantoData = $arrPostParams['insertTantoData'];

        // カンマ区切りのデータを配列にする
        if($strInsertTantoData !== "") {
            $arrInsertTantoDataNum = explode(",", $strInsertTantoData);
        } else {
            $arrInsertTantoDataNum = [];
        }

        $arrInsertTantoData = [];
        foreach($arrInsertTantoDataNum as $value) {
            $arrInsertTantoData[$value] = [
                'userId' => $arrPostParams['User'.$value],
            ];
        }

        // M_ﾕｰｻﾞ×ﾛｰﾙ設定　削除
        if($arrInsertTantoData){
            $arrPostParams['ﾛｰﾙ階層1CD'] = $strKigyoCd;
            $arrPostParams['ﾛｰﾙ利用者区分'] = $strRiyouKbn;
            if($objDao->getUserRole($arrPostParams))
            {
                if(!$objDao->deleteUserRole($arrPostParams))
                {
                    $arrErrorList['area'][] = "削除に失敗しました。";
                    $this->arrErrorList = $arrErrorList;
                    return true;
                }
            }
        } else {
            $arrErrorList['area'][] = "紐づけユーザを選択してください";
            $this->arrErrorList = $arrErrorList;
            return true;
        }

        //M_ﾕｰｻﾞ×ﾛｰﾙ設定　登録
        foreach($arrInsertTantoData as $array) {
            if(!$objDao->insertUserRole($array, $arrPostParams))
            {
                $arrErrorList['area'][] = "登録に失敗しました。";
                $this->arrErrorList = $arrErrorList;
                return true;
            }
        }
        return false;
    }

    /**
     * 「M_ﾛｰﾙ」データ 削除処理
     *
     * @param array $arrPostParams ポストデータ配列
     * @return bool true/エラーあり、false/登録成功
     */
    private function deleteRole(array $arrPostParams): bool
    {
        //オペレーションログ
        $this->logger->operation('ASUW012/delete 「M_ﾛｰﾙ」データ 削除処理');
        $objDao = new Asuw012Dao($this);
        //エラー
        $arrErrorList = $this->arrErrorList;

        $strSelRole = $arrPostParams['sel_RoleCd'];
        $arrSelRole = explode("-", $strSelRole);
        $strRiyouKbn = $arrSelRole[0];
        $strKigyoCd = $arrSelRole[1];
        $strRoleCd = $arrSelRole[2];
        $arrPostParams['階層1CD'] = $strKigyoCd;
        $arrPostParams['利用者区分'] = $strRiyouKbn;
        $arrPostParams['ﾛｰﾙCD'] = $strRoleCd;

        // 利用者区分=0、階層1CD=0のﾛｰﾙは削除不可
        if(($arrPostParams['階層1CD'] === "0") && ($arrPostParams['利用者区分'] === "0"))
        {
            $arrErrorList['area'][] = "このロールは削除できません";
            $this->arrErrorList = $arrErrorList;
            return true;
        }

        //M_ﾛｰﾙ　削除
        if(!$objDao->deleteRole($arrPostParams))
        {
            $arrErrorList['area'][] = "削除に失敗しました。";
            $this->arrErrorList = $arrErrorList;
            return true;
        }

        if($objDao->getRoleSetteiData($arrPostParams))
        {
            //M_ﾛｰﾙ設定　削除
            if(!$objDao->deleteRoleSettei($arrPostParams))
            {
                $arrErrorList['area'][] = "削除に失敗しました。";
                $this->arrErrorList = $arrErrorList;
                return true;
            }
        }

        // M_ﾕｰｻﾞ×ﾛｰﾙ設定　削除
        $arrPostParams['ﾛｰﾙ階層1CD'] = $arrPostParams['階層1CD'];
        $arrPostParams['ﾛｰﾙ利用者区分'] = $arrPostParams['利用者区分'];
        if($objDao->getUserRole($arrPostParams))
        {
            if(!$objDao->deleteUserRole($arrPostParams))
            {
                $arrErrorList['area'][] = "削除に失敗しました。";
                $this->arrErrorList = $arrErrorList;
                return true;
            }
        }
        return false;
    }

    /**
     * バリデーションエラー時のデータ一時保持用配列作成
     *
     * @param array $arrPostParams ポストデータ配列
     */
    private function saveTempData(array $arrPostParams)
    {
        $strInsertData = $arrPostParams['insertData'];
        if($strInsertData !== "") {
            $arrInsertDataNum = explode(",", $strInsertData);
        } else {
            $arrInsertDataNum = [];
        }
        $arrRoleSetteiData = [];
        foreach($arrInsertDataNum as $value) {
            if(!empty($arrPostParams['chkSansho'.$value])){
                $strChkSansho = "1";
            }else{
                $strChkSansho = "0";
            }
            if(!empty($arrPostParams['chkTouroku'.$value])){
                $strChkTouroku = "1";
            } else {
                $strChkTouroku = "0";
            }
            if(!empty($arrPostParams['chkShounin'.$value])){
                $strChkShounin = "1";
            }else{
                $strChkShounin = "0";
            }
            if(!empty($arrPostParams['chkKoukai'.$value])){
                $strChkKoukai = "1";
            }else{
                $strChkKoukai = "0";
            }
            if(!empty($arrPostParams['chkDl'.$value])){
                $strChkDl = "1";
            }else{
                $strChkDl = "0";
            }
            $arrRoleSetteiData[$value] = [
                '機能ID' => $arrPostParams['kinouID'.$value],
                '参照フラグ' => $strChkSansho,
                '登録フラグ' => $strChkTouroku,
                '承認フラグ' => $strChkShounin,
                '公開フラグ' => $strChkKoukai,
                'DLフラグ' => $strChkDl,
            ];
        }
        $this->arrTempData = $arrRoleSetteiData;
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
