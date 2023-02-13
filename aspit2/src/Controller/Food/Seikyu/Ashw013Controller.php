<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu;

//インポート
use App\Controller\Food\BaseAspitSeikyuController;
use App\Controller\Food\Seikyu\Dao\Ashw013Dao;
use App\Common\Dao\Food\Seikyu\ParameterDao;
use App\Common\Utility\AspitPath;
use App\Common\Utility\Food\Seikyu\ParamsHandoverTrait;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;

/**
 * 外部請求データ取込
 *
 * @category Controller
 * @version  Rev 0.0.1   作成 by 田井中
 */
class Ashw013Controller extends BaseAspitSeikyuController
{
    //パラメータ引継ぎ処理
    use ParamsHandoverTrait;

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
        'form_type' => '',
        'sel_SeikyuShoshiki' => 0,
        'span_filename' => '　',
        'txt_FileName' => '　',
        'txt_UploadfileBase64' => '',
        'txt_UploadfileName' => '',
        'txt_UploadfileSize' => '',
        'upfile_area_class' => '',
    ];

    //引継ぎ検索条件リスト
    private $arrHandoverListSearchParams = [
        'hid_Ashw014_now_page' => ['now_page', 'ashw014', '1'],
        'hid_Ashw014_DispNum' => ['sel_DispNum', 'ashw014', ''],
        'hid_Ashw014_Seikyushoshiki' => ['sel_Seikyushoshiki', 'ashw014', ''],
        'hid_Ashw014_InportSt' => ['sel_InportSt', 'ashw014', ''],
        'hid_Ashw014_ErrorCheckFlgSt' => ['sel_ErrorCheckFlgSt', 'ashw014', ''],
    ];

    /**
     * 買掛締状況一覧表示
     */
    public function index()
    {
        //オペレーションログ　規定
        $this->logger->operation('Ashw013画面初期表示');
        
        //規定
        parent::initializeForIndexPage(10002, 0);

        //請求書書式
        $objDao = new Ashw013Dao($this);
        $arrSeikyuShoshikiList = $objDao->getSeikyukbnList();

        //エラーリスト：クラスで定義した変数をセット
        $arrErrorList = $this->arrErrorList;

        //データ項目：クラスで定義した変数をセット
        $arrDataParams = $this->arrDataParams;

        //値保持
        $intSeikyuShoshiki = $arrDataParams['sel_SeikyuShoshiki'];

        //引継ぎ検索条件リスト
        $arrHandoverListSearchParams = $this->arrHandoverListSearchParams;

        //リクエスト取得：リクエストが無い場合は初期設定としてデータを取得しない
        if ($this->request->is('post'))
        {
            $arrPostParams = $this->request->getData();

            if(!isset($arrPostParams['sel_SeikyuShoshiki'])){
                $arrPostParams['sel_SeikyuShoshiki'] = $intSeikyuShoshiki;
            }
            //引き継いだ前画面の検索状態の情報を取得
            $arrHandoverListSearchParams = $this->setParams_PostToHandover($arrPostParams, $arrHandoverListSearchParams);
            $this->arrHandoverListSearchParams = $arrHandoverListSearchParams;

            //$arrPostParams['form_type']に応じて、フォームデータ処理メソッドに飛ばしてCrud処理を行う。
            $strFormType = (empty($arrPostParams['form_type']) ? "": $arrPostParams['form_type']);
            switch($strFormType)
            {
                case 'insert': //登録
                    if($this->insertGaibuSeikyuTorikomi($arrPostParams))
                    {
                        $arrErrorList = $this->arrErrorList;
                        //View用変数を渡す
                        $arrDataParams = $this->arrDataParams;
                    }
                    break;
                default: //表示
                    $arrDataParams = $arrPostParams;
                    $arrDataParams['form_type'] = '';
                    $arrErrorList = $this->arrErrorList;
            }
        }

        //引継ぎ情報を配列にセット
        $arrHandoverListSearchParams = $this->arrHandoverListSearchParams;

        //View用変数を渡す
        $this->set(compact('arrDataParams', 'arrHandoverListSearchParams', 'arrSeikyuShoshikiList', 'arrErrorList'));
    }

    /**
     * 「T_外部請求取込」データ登録処理
     *
     * @param array $params ポストデータ配列
     * @return bool true/エラーあり、false/登録成功
     */
    private function insertGaibuSeikyuTorikomi(array $arrPostParams): bool
    {
        //オペレーションログ
        $this->logger->operation('Ashw013/insert 「T_外部請求取込」データ登録');

        //データ項目初期値
        $arrDataParams = $this->arrDataParams;

        //選択項目取得
        $objDao = new Ashw013Dao($this);
        $arrSeikyuShoshikiList = $objDao->getSeikyukbnList();

        //アップロードサイズ取得
        $objParamDao = new ParameterDao($this);
        $arrUploadSizeData = $objParamDao->getParameterData('upload_size', '1');

        //アップロードフォルダ取得
        $objParamDao = new ParameterDao($this);
        $arrUploadFolder = $objParamDao->getParameterData('uploadfolder', '1');

        //アップロード請求ファイルフォルダ取得
        $objParamDao = new ParameterDao($this);
        $arrUploadSeikyuFIleFolder = $objParamDao->getParameterData('uploadfolder_seikyu', '1');

        //エラー
        $bolErrorFlg = false;
        $arrErrorList = $this->arrErrorList;

        //データフォーム
        //請求書書式 sel_SeikyuShoshiki
        if(empty($arrPostParams['sel_SeikyuShoshiki']))
        {
            $arrErrorList['fields']['search']['sel_SeikyuShoshiki'][] = "選択してください。";
            $bolErrorFlg = true;
        }
        else
        {
            if(!array_key_exists($arrPostParams['sel_SeikyuShoshiki'], $arrSeikyuShoshikiList))
            {
                $arrErrorList['fields']['search']['sel_SeikyuShoshiki'][] = "「請求書書式」が不正です。";
                $bolErrorFlg = true;
            }
            else
            {
                $arrDataParams['sel_SeikyuShoshiki'] = (int)$arrPostParams['sel_SeikyuShoshiki'];
            }
        }
        //取込ファイル txt_UploadfileBase64
        if(empty($arrPostParams['txt_UploadfileBase64']))
        {
            $arrErrorList['fields']['search']['fil_upload'][] = "ファイルを選択してください。";
            $bolErrorFlg = true;
            $arrDataParams['txt_FileName'] = '';
        }
        else
        {
            $strUploadfileName = trim($arrPostParams['txt_UploadfileName']);
            $file_type = explode('.', $strUploadfileName);
            $intUploadfileSize = intVal($arrPostParams['txt_UploadfileSize']);

            // 拡張子チェック
            if(strtolower($file_type[ count($file_type) - 1]) != 'csv')
            {
                $arrErrorList['fields']['search']['fil_upload'][] = "取込ファイルがCSVファイルではありません。";
                $bolErrorFlg = true;
            }
            // ファイルサイズチェック
            if($intUploadfileSize > (int)$arrUploadSizeData[0]['ﾊﾟﾗﾒｰﾀ1'] )
            {
                $arrErrorList['fields']['search']['fil_upload'][] = "取込ファイルのサイズが50MBを超えています。";
                $bolErrorFlg = true;
            }
            $arrDataParams['txt_UploadfileBase64'] = $arrPostParams['txt_UploadfileBase64'];
            $arrDataParams['txt_UploadfileName'] = trim($arrPostParams['txt_UploadfileName']);
            $arrDataParams['txt_UploadfileSize'] = $arrPostParams['txt_UploadfileSize'];
            $arrDataParams['txt_FileName'] = $arrPostParams['txt_FileName'];

            //エラーがない場合、更新に必要なデータをセット
            if(!$bolErrorFlg)
            {
                $strUploadfileBase64 = trim($arrPostParams['txt_UploadfileBase64']);
                $strUploadfileBase64 = str_replace('data:text/csv;base64,', '', $strUploadfileBase64);
                $strFileBase64Decode = base64_decode($strUploadfileBase64);
                $arrDataParams['upfile_area_class'] = 'selected';
                $arrDataParams['upfile_uuid'] = $this->getRandomString();

                //各階層のフォルダパス生成
                $arrDataParams['riyoshaKBN_path'] = AspitPath::getPathOfFileServerUpload().DS.$arrUploadFolder[0]['ﾊﾟﾗﾒｰﾀ1'].DS.$arrUploadSeikyuFIleFolder[0]['ﾊﾟﾗﾒｰﾀ1'].DS.$this->getAspitSession()->workSeikyuUserType();
                $arrDataParams['kigyouCD_path'] = $arrDataParams['riyoshaKBN_path'].DS.$this->getAspitSession()->workComCode();
                $arrDataParams['uuid_path'] = $arrDataParams['kigyouCD_path'].DS.$arrDataParams['upfile_uuid'];
            }
        }

        //登録チェック
        if(!$bolErrorFlg && $objDao->checkGaibuSeikyuTorikomi(
            (int)$this->getAspitSession()->workSeikyuUserType(),
            (int)$this->getAspitSession()->workComCode(),
            $arrDataParams['upfile_uuid']
        ))
        {
            $arrErrorList['area'][] = "既に登録されているキーか、キーが不正です。";
            $bolErrorFlg = true;
        }

        //アップロード処理
        if(!$bolErrorFlg && $this->uploadFile(
            $strFileBase64Decode,
            $arrDataParams['txt_UploadfileName'],
            $arrDataParams['riyoshaKBN_path'],
            $arrDataParams['kigyouCD_path'],
            $arrDataParams['uuid_path']
        ))
        {
            $arrErrorList['area'][] = "取込ファイルのアップロードに失敗しました。";
            $bolErrorFlg = true;
        }

        //外部請求取込データ作成
        if(!$bolErrorFlg && !$objDao->insertGaibuSeikyuTorikomi($arrDataParams))
        {
            $arrErrorList['area'][] = "登録に失敗しました。";
            $bolErrorFlg = true;
        }

        //バッチ起動処理
        if(!$bolErrorFlg)
        {
            $arrBatchResult = $this->executeTorikomiBatch(
                (int)$this->getAspitSession()->workUserType(),
                (int)$this->getAspitSession()->workComCode(),
                $arrDataParams['upfile_uuid']
            );
            if($arrBatchResult['result'])
            {
                $arrErrorList['area'][] = $arrBatchResult['resultMessage'];
                $bolErrorFlg = true;
            }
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

    /**
     * ファイルアップロード処理
     *
     * @param  string $strFileBase64Decode 取込ファイルのbase64
     * @param  string $strFileName       取込ファイル名
     * @param  string $strRiyoshaKbnPath 利用者区分
     * @param  string $strKigyouCdPath   企業CD
     * @param  string $strUuidPath       UUIDﾌｫﾙﾀﾞ
     * @return bool   $bolRet            true:エラー、false:成功
     */
    public function uploadFile(string $strFileBase64Decode, string $strFileName, string $strRiyoshaKbnPath, string $strKigyouCdPath, string $strUuidPath): bool
    {
        //オペレーションログ
        $this->logger->operation('Ashw013/uploadFile ファイルアップロード処理');

        $bolRet = true;

        try {
            //利用者区分フォルダ存在チェック
            if (!file_exists($strRiyoshaKbnPath)) {
                mkdir($strRiyoshaKbnPath, 0777, true);
            }

            //階層1CDフォルダ存在チェック
            if (!file_exists($strKigyouCdPath)) {
                mkdir($strKigyouCdPath, 0777, true);
            }

            //UUIDフォルダ存在チェック
            if (!file_exists($strUuidPath)) {
                mkdir($strUuidPath, 0777, true);
            }

            //アップロードパス
            $strUploadFilepath = $strUuidPath.DS.$strFileName;

            //アップロードファイル作成
            $bolRet = file_put_contents($strUploadFilepath, $strFileBase64Decode);
            return !$bolRet;
        } catch (AspitException $e) {
            $this->logger->error('Ashw013/uploadFile：ファイルアップロード処理エラー', $e);
        }
    }

    /**
     * バッチ起動処理
     *
     * @param int $intRiyoshaKbn 利用者区分
     * @param int $intKigyouCd   企業CD
     * @param string $strUuid    UUID
     * @return array 
     */
    public function executeTorikomiBatch(int $intRiyoshaKbn, int $intKigyouCd, string $strUuid): array
    {
        //オペレーションログ
        $this->logger->operation('Ashw013/executeTorikomiBatch バッチ起動');

        $arrResult = array();

        try {
            //・取込バッチを起動： ASHB002.exe 処理ID
            $strCommand = AspitPath::getPathOfBatchSeikyu() . DS . 'ASHB002' . DS . 'ASHB002.exe ' . '{batchId}' . ' ' . $intRiyoshaKbn . ' ' . $intKigyouCd . ' ' . $strUuid;
            $this->logger->debug('Ashw013/ExecuteTorikomiBatch：バッチ起動：' . $strCommand);
            $arrResult = $this->requestBatchCommand($strCommand);
            if ($arrResult['batchId'] === '') {
                $this->logger->debug('Ashw013/ExecuteTorikomiBatch：バッチ起動：エラー');
                $strResultCode = ' (Code:' . $arrResult['resultCode'] . ')';
                $arrResult['result'] = true;
                $arrResult['resultMessage'] = $arrResult['resultMessage'].$strResultCode;
            } else {
                $arrResult['result'] = false;
                $arrResult['resultMessage'] = '';
            }
            return $arrResult;
        } catch (AspitException $e) {
            $this->logger->error('Ashw013/uploadFile：ファイルアップロード処理エラー', $e);
        }
    }

    /**
     *
     * 英数小文字のパスワードを生成する
     * @param int $length:     桁数
     * @return string $arrPwd  ランダム文字列
     */
    public function getRandomString( int $length = 10 ): string
    {
        //vars
        $arrPwd = array();
        $arrPwdStrings = array(
            "sletter" => range('a', 'z'),
            "cletter" => range('A', 'Z'),
            "number"  => range('0', '9'),
        );

        while (count($arrPwd) < $length) {
            //4種類必ず入れる
            if (count($arrPwd) < 3) {
                $key = key($arrPwdStrings);
                next($arrPwdStrings);
            } else {
            //後はランダムに取得
                $key = array_rand($arrPwdStrings);
            }
            $arrPwd[] = $arrPwdStrings[$key][array_rand($arrPwdStrings[$key])];
        }
        //生成したパスワードの順番をランダムに並び替え
        shuffle($arrPwd);

        return implode($arrPwd);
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
        //    $thf020dao = new Thf020Dao($this);
        //    $this->baseDate = $thf020dao->selectHacchuSouteiDate();
            $this->baseDate = "a";
        }
        return $this->baseDate;
    }
}
