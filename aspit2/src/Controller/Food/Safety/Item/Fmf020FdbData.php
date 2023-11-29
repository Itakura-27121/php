<?php

namespace App\Controller\Food\Safety\Item;

use App\Common\Enum\Food\Safety\MasterKeyCode;
use App\Common\Utility\DateTimeUtility;

/**
 * 「商品情報登録」画面用のFDB関連情報のアイテムクラス。
 *
 * @category Item
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */
class Fmf020FdbData
{
    //region フィールド
    /** @var array 制御パラメータリスト */
    private $paramList;

    /** @var string ﾏｽﾀ識別CD */
    private $masterKeyCode;
    /** @var string 固定項目のヘッダタイトル */
    private $fixedHeaderLabel;
    /** @var array [M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理]リスト */
    private $categoryList = [];
    /** @var array [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ]リスト */
    private $codeList = [];
    /** @var array [M_FDBﾏｽﾀ項目名管理]リスト（固定項目） */
    private $fdbFixedList = [];
    /** @var array [M_FDBﾏｽﾀ項目名管理]リスト（タブ項目） */
    private $fdbTabList = [];

    /** @var array FDB情報リスト */
    private $fdbDataList = [];
    /** @var array FDB情報リスト（マスタ） */
    private $fdbMasterDataList = [];
    /** @var array 添付ファイルリスト */
    private $fileList = [];
    /** @var array 添付ファイルリスト（マスタ） */
    private $fdbMasterFileList = [];

    /** @var array 差異フラグリスト */
    private $diffFlgList = [];
    /** @var array FDB情報リスト存在フラグ */
    private $existFdbData = false;
    //endregion

    //region コンストラクタ
    /**
     * コンストラクタ。
     *
     * @param array  $requestData   画面からのリクエストデータ
     * @param string $masterKeyCode ﾏｽﾀ識別CD
     * @param array  $makerInfo     メーカー情報
     */
    public function __construct(array $requestData, string $masterKeyCode, array $makerInfo)
    {
        $this->paramList = [
            'isUpdate'    => $requestData['isUpdate'],
            'isMaker'     => $requestData['isMaker'],
            'hideQuality' => $requestData['hideQualityFlg'],
            'hidePrice'   => $requestData['hidePriceFlg'],
            'moduleKubun' => $requestData['moduleKubun'],
        ];

        $this->masterKeyCode = $masterKeyCode;
        switch ($masterKeyCode) {
            case MasterKeyCode::SHOHIN:
                $this->fixedHeaderLabel = '商品情報';
                break;
            case MasterKeyCode::ITF:
                $this->fixedHeaderLabel = 'ITF情報';
                break;
            case MasterKeyCode::UCHIWAKE:
                $this->fixedHeaderLabel = '内訳情報';
                break;
            case MasterKeyCode::IMAGE:
                $this->fixedHeaderLabel = '画像・添付ファイル情報';
                break;
            default:
                $this->fixedHeaderLabel = '';
        }

        //・デフォルト値を設定
        if (!empty($makerInfo)) {
            switch ($masterKeyCode) {
                case MasterKeyCode::SHOHIN:
                    $this->fdbDataList += [
                        "{$masterKeyCode}_0_1" => $makerInfo['ﾒｰｶｰｺｰﾄﾞ区分'],
                        "{$masterKeyCode}_0_2" => $makerInfo['ﾒｰｶｰCD'],
                    ];
                    if ($this->paramList['moduleKubun'] > '') {
                        $this->fdbDataList += [
                            "{$masterKeyCode}_1_51" => $this->paramList['moduleKubun'],
                        ];
                    }
                    break;
                case MasterKeyCode::ITF:
                    $this->fdbDataList = [
                        "{$masterKeyCode}_0_2" => $makerInfo['ﾒｰｶｰｺｰﾄﾞ区分'],
                        "{$masterKeyCode}_0_3" => $makerInfo['ﾒｰｶｰCD'],
                    ];
                    break;
                case MasterKeyCode::UCHIWAKE:
                case MasterKeyCode::IMAGE:
                    $this->fdbDataList = [
                        "{$masterKeyCode}_0_1" => $makerInfo['ﾒｰｶｰｺｰﾄﾞ区分'],
                        "{$masterKeyCode}_0_2" => $makerInfo['ﾒｰｶｰCD'],
                    ];
                    break;
                default:
                    break;
            }
        }
    }
    //endregion

    //region setter
    /**
     * [M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理]リストを設定
     *
     * @param array $list [M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理]リスト
     */
    public function setCategoryList(array $list)
    {
        $newList = [];
        if ($this->masterKeyCode === MasterKeyCode::IMAGE) {
            //画像情報は固定
            foreach (Fmf020FdbData::getCategoryInImage() as $category => $name) {
                $newList[$category] = [
                    'categoryKey' => "{$this->masterKeyCode}_$category",
                    'ﾏｽﾀ識別CD'   => $this->masterKeyCode,
                    'ｶﾃｺﾞﾘｰCD'    => $category,
                    'ｶﾃｺﾞﾘｰ名称'  => "$name",
                ];
            }
        } else {
            //一意のキーを設定（カテゴリCD）
            foreach ($list as $item) {
                $newList[$item['ｶﾃｺﾞﾘｰCD']] = $item + [
                        'categoryKey' => "{$item['ﾏｽﾀ識別CD']}_{$item['ｶﾃｺﾞﾘｰCD']}"
                    ];
            }
        }
        $this->categoryList = $newList;
    }

    /**
     * [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ]リストを設定
     *
     * @param array $list [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ]リスト
     */
    public function setCodeList(array $list)
    {
        $this->codeList = $list;
    }

    /**
     * [M_FDBﾏｽﾀ項目名管理]リストを設定
     *
     * @param array $list [M_FDBﾏｽﾀ項目名管理]リスト
     */
    public function setColumnList(array $list)
    {
        $newList = [];
        //一意のキーを設定（項目連番、カテゴリCD）
        foreach ($list as $item) {
            $newList[$item['項目連番']] = $item + [
                    'numberKey'   => "{$item['ﾏｽﾀ識別CD']}_{$item['ｶﾃｺﾞﾘｰCD']}_{$item['項目連番']}",
                    'categoryKey' => "{$item['ﾏｽﾀ識別CD']}_{$item['ｶﾃｺﾞﾘｰCD']}",
                ];
        }

        switch ($this->masterKeyCode) {
            case MasterKeyCode::SHOHIN:
            case MasterKeyCode::ITF:
            case MasterKeyCode::UCHIWAKE:
                //固定項目とタブ項目に振り分け
                $this->fdbFixedList = array_filter($newList, function ($column) {
                    return $column['ｶﾃｺﾞﾘｰCD'] == 0;
                });
                $this->fdbTabList = array_filter($newList, function ($column) {
                    return $column['ｶﾃｺﾞﾘｰCD'] != 0;
                });
                break;
            case MasterKeyCode::IMAGE:
                //・画像情報はカテゴリCDで分けられない -> 固定の項目連番
                $this->fdbFixedList = array_filter($newList, function ($column) {
                    return in_array($column['項目連番'], [1, 2, 3, 4]);
                });
                //・画像情報のカテゴリCDは getCategoryInImage() 参照。
                $tempList = array_filter($newList, function ($column) {
                    return !in_array($column['項目連番'], [1, 2, 3, 4, 5]);
                });

                //・画面に表示する画像情報の項目は以下の通り。
                //-- G09：画像ファイルのみ
                //-- G10：画像ファイルのみ
                //-- G99：添付ファイル１～３のみ
                //-- 上記以外：画像ファイル + FDB画像情報の登録値
                foreach (array_keys(Fmf020FdbData::getCategoryInImage()) as $category) {
                    if ($category === 'G99') {
                        for ($idx = 1; $idx <= 3; $idx++) {
                            $this->fdbTabList[] = [
                                'numberKey'   => "{$this->masterKeyCode}_{$category}_$idx",
                                'categoryKey' => "{$this->masterKeyCode}_$category",
                                '項目連番'    => "$idx",
                                'ｶﾃｺﾞﾘｰCD'    => $category,
                                '項目名'      => '添付ファイル' . mb_convert_kana($idx, 'N'),
                            ];
                        }
                    } else {
                        $this->fdbTabList[] = [
                            'numberKey'   => "{$this->masterKeyCode}_{$category}_1",
                            'categoryKey' => "{$this->masterKeyCode}_$category",
                            '項目連番'    => '1',
                            'ｶﾃｺﾞﾘｰCD'    => $category,
                            '項目名'      => '画像ファイル',
                        ];
                        if ($category !== 'G09' && $category !== 'G10') {
                            foreach ($tempList as $item) {
                                //ｶﾃｺﾞﾘｰCDを画像区分で上書きする
                                $this->fdbTabList[] = array_merge($item, [
                                    'numberKey'   => "{$this->masterKeyCode}_{$category}_{$item['項目連番']}",
                                    'categoryKey' => "{$this->masterKeyCode}_$category",
                                    'ｶﾃｺﾞﾘｰCD'    => $category
                                ]);
                            }
                        }
                    }
                }
                break;
            default:
                break;
        }
    }

    /**
     * FDB情報リストを設定
     *
     * @param array $leftList  FDB情報リスト（左側）
     * @param array $rightList FDB情報リスト（右側）
     */
    public function setDataList(array $leftList, array $rightList)
    {
        //・存在判定
        $this->existFdbData = !empty($leftList) || !empty($rightList);

        //・左側データ設定（デフォルト値とマージ）
        $this->fdbDataList = array_map(function ($value) {
            // TODO: 小数点第4位まで表示されて、JS入力チェックで桁オーバーが発生している。
            // TODO: "数値項目"をフォーマットする方法を考える
            //小数の0から整数部分が消える事に対応したフォーマット
            if ($value === '.0000') {
                return '0.0000';
            }
            if ($value === '.000') {
                return '0.000';
            }
            if ($value === '.00') {
                return '0.00';
            }
            if ($value === '.0') {
                return '0.0';
            }
            return $value;
        }, array_merge($this->fdbDataList, $leftList));

        //・右側データ設定
        $this->fdbMasterDataList = $rightList;

        //・差異有りの場合フラグを保持
        if (!empty($leftList) && !empty($rightList)) {
            foreach (array_merge(array_keys($leftList), array_keys($rightList)) as $key) {
                $this->diffFlgList[$key] = $leftList[$key] !== $rightList[$key] ? 1 : 0;
            }
        }
    }

    /**
     * FDB画像リストを設定
     *
     * @param array $leftList  FDB画像リスト（左側）
     * @param array $rightList FDB画像リスト（右側）
     */
    public function setFileList(array $leftList, array $rightList)
    {
        $this->fileList = $leftList;
        $this->fdbMasterFileList = $rightList;
    }
    //endregion

    //region getter
    /**
     * ﾏｽﾀ識別CDを取得
     *
     * @return string ﾏｽﾀ識別CD
     */
    public function getMasterKeyCode(): string
    {
        return $this->masterKeyCode;
    }

    /**
     * 固定項目のヘッダタイトルを取得
     *
     * @return string 固定項目のヘッダタイトル
     */
    public function getFixedHeaderTitle(): string
    {
        return $this->fixedHeaderLabel;
    }

    /**
     * FDB情報の表示判定
     *
     * @return bool FDB情報が登録済み
     */
    public function isShowFdbData(): bool
    {
        return $this->existFdbData;
    }

    /**
     * [M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理]リストを取得
     *
     * @return array [M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理]リスト
     */
    public function getCategoryList(): array
    {
        return $this->categoryList;
    }

    /**
     * 固定項目リストを取得
     *
     * @return array 固定項目リスト
     */
    public function getFixedColumnList(): array
    {
        return $this->fdbFixedList;
    }

    /**
     * [M_FDBﾏｽﾀ項目名管理]リストを取得
     *
     * @param string $category 指定カテゴリCD
     * @return array [M_FDBﾏｽﾀ項目名管理]リスト
     */
    public function getTabColumnListByCategory(string $category): array
    {
        return array_filter($this->fdbTabList, function ($item) use ($category) {
            return $item['ｶﾃｺﾞﾘｰCD'] === $category;
        });
    }

    /**
     * 項目名を取得
     *
     * @param string $number 指定項目連番
     * @return string 項目名
     */
    public function getColumnName(string $number): string
    {
        return $this->fdbTabList[$number]['項目名'];
    }

    /**
     * FDB情報（右側）の存在チェック
     *
     * @return bool 存在する場合true
     */
    public function isExistMaster(): bool
    {
        return !empty($this->fdbMasterDataList);
    }

    /**
     * カテゴリヘッダの colspan の取得処理
     *
     * @return int 存在する場合true
     */
    public function getColspanOfCategory(): int
    {
        return $this->isExistMaster() ? 3 : 2;
    }

    /**
     * 差異あり判定処理
     *
     * @param string $key 'numberKey'
     * @return bool true:活性／false:非活性
     */
    public function isDiff(string $key): bool
    {
        return $this->diffFlgList[$key] ?: false;
    }

    /**
     * 差異があるセルの class の取得処理
     *
     * @param array $column [M_FDBﾏｽﾀ項目名管理]
     * @return string 差異有り class
     */
    public function getClassForDiffData(array $column): string
    {
        return $this->isDiff($column['numberKey']) ? 'fdb-cell-different' : '';
    }

    /**
     * FDB情報（通常）を取得
     *
     * @param string $key      'numberKey'
     * @param bool   $isMaster マスタデータを取得
     * @return string 項目名のFDB情報
     */
    public function getData(string $key, bool $isMaster = false): string
    {
        if ($isMaster) {
            $value = $this->fdbMasterDataList[$key];
        } else {
            $value = $this->fdbDataList[$key];
        }
        return $value !== null ? $value : '';
    }

    /**
     * FDB情報（セレクト）を取得
     *
     * @param array $column [M_FDBﾏｽﾀ項目名管理]
     * @return string 項目名のFDB情報
     */
    public function getDataAsSelect(array $column): string
    {
        $data = $this->getData($column['numberKey']);
        //空で必須項目の場合、リストの先頭を返す
        if (empty($data)) {
            if ($column['必須項目'] === '1') {
                $keys = array_keys($this->getCodeList($column));
                if (count($keys) > 0) {
                    $data = array_keys($this->getCodeList($column))[0];
                }
            }
        }
        return $data;
    }

    /**
     * FDB情報（日付）を取得
     *
     * @param array $column [M_FDBﾏｽﾀ項目名管理]
     * @return string 項目名のFDB情報（日付）
     */
    public function getDataAsDate(array $column): string
    {
        $data = $this->getData($column['numberKey']);
        //置換
        if ($data === '9999/99/99') {
            return '';
        }
        //空で必須項目の場合、現在日時を返す
        if (empty($data)) {
            if ($column['必須項目'] === '1') {
                return date_create_immutable()->format(DateTimeUtility::DATE);
            } else {
                return '';
            }
        }
        return date_create_immutable($data)->format(DateTimeUtility::DATE);
    }

    /**
     * 項目連番の非活性判定処理
     *
     * @param array $column [M_FDBﾏｽﾀ項目名管理]
     * @return bool true:活性／false:非活性
     */
    public function isDisabled(array $column): bool
    {
        $disabled = false;
        $number = $column['項目連番'];

        //・必ず非活性になる項目
        switch ($this->masterKeyCode) {
            case MasterKeyCode::SHOHIN:
                $disabled = in_array($number, [15, 54, 66, 69, 70, 91, 92, 93, 109, 133, 340, 354]);
                break;
            case MasterKeyCode::ITF:
                $disabled = in_array($number, [8, 86, 87, 92]);
                break;
            case MasterKeyCode::IMAGE:
                $disabled = $number == 27;
                break;
            default:
                break;
        }
        //非活性が確定したので以降の処理は不要。
        if ($disabled) {
            return true;
        }

        //・更新の場合、キー項目が非活性
        if ($this->paramList['isUpdate']) {
            if ($this->masterKeyCode === MasterKeyCode::ITF) {
                $disabled = in_array($number, [2, 3, 4, 5]);
            } else {
                $disabled = in_array($number, [1, 2, 3, 4]);
            }
            //非活性が確定したので以降の処理は不要。
            if ($disabled) {
                return true;
            }
        }

        //・メーカーログインの場合、メーカー情報が非活性
        if ($this->paramList['isMaker']) {
            switch ($this->masterKeyCode) {
                case MasterKeyCode::SHOHIN:
                    $disabled = in_array($number, [1, 2, 73, 74]);
                    break;
                case MasterKeyCode::ITF:
                    $disabled = in_array($number, [2, 3]);
                    break;
                default:
                    $disabled = in_array($number, [1, 2]);
                    break;
            }
            //非活性が確定したので以降の処理は不要。
            if ($disabled) {
                return true;
            }
        }

        //・モジュール区分有りの場合、PB/NB分類コードが非活性
        if ($this->paramList['moduleKubun'] > '') {
            if ($this->masterKeyCode === MasterKeyCode::SHOHIN) {
                $disabled = $number == 51;
            }
            //非活性が確定したので以降の処理は不要。
            if ($disabled) {
                return true;
            }
        }

        return false;
    }

    /**
     * 入力項目の追加パラメータ取得
     *
     * ・「テキスト + セレクト」は、セレクトボックスの入力チェックを実施
     *
     * @return array 入力項目の追加パラメータ
     */
    public function getFdbInputParams(): array
    {
        return array_reduce($this->fdbFixedList + $this->fdbTabList, function ($carry, $item) {
            $type = '';
            $length = '';
            $value = '';
            switch ($item['要素']) {
                case '1': //セレクトボックス
                    $type = 'select';
                    $value = $this->getDataAsSelect($item);
                    break;
                case '2': //テキストエリア
                    $type = 'text';
                    $length = $item['ﾁｪｯｸ用桁数'];
                    $value = $this->getData($item['numberKey']);
                    break;
                default:  //テキスト
                    if ($this->isExistCodeList($item)) {
                        //テキスト + セレクトボックス
                        $type = 'select';
                        $value = $this->getDataAsSelect($item);
                    } else {
                        switch ($item['型区分']) {
                            case '0': //数値
                                $type = 'numeric';
                                $length = $item['ﾁｪｯｸ用桁数'];
                                $value = $this->getData($item['numberKey']);
                                break;
                            case '1': //文字列
                                $type = 'text';
                                $length = $item['ﾁｪｯｸ用桁数'];
                                $value = $this->getData($item['numberKey']);
                                break;
                            case '2': //日付
                                $type = 'date';
                                $value = $this->getDataAsDate($item);
                                break;
                            default:  //テキスト
                                break;
                        }
                    }
                    break;
            }
            $carry[$item['numberKey']] = [
                'masterKeyCode' => $item['ﾏｽﾀ識別CD'],
                'categoryCode'  => $item['ｶﾃｺﾞﾘｰCD'],
                'name'          => $item['項目名'],
                'type'          => $type,
                'maxLength'     => $length,
                'defaultValue'  => $value,
            ];
            return $carry;
        }, []);
    }

    /**
     * FDB情報（表示用）を取得
     *
     * @param array $column   [M_FDBﾏｽﾀ項目名管理]
     * @param bool  $isMaster マスタデータを取得
     * @return string 項目名のFDB情報
     */
    public function getDataLabel(array $column, bool $isMaster = false): string
    {
        //・非公開フラグによる表示
        if ($this->paramList['hideQuality'] && $column['品質公開項目'] === '1'
            || $this->paramList['hidePrice'] && $column['価格公開項目'] === '1') {
            if ($column['非公開項目'] === '1') {
                return '非公開';
            } else {
                return '';
            }
        }
        //・データ取得
        $data = $this->getData($column['numberKey'], $isMaster);
        if ($data === '') {
            return '';
        }
        //・セレクトボックスは置き替え
        if ($column['要素'] === '1') {
            $codeList = $this->getCodeList($column);
            if (array_key_exists($data, $codeList)) {
                return $codeList[$data];
            }
        }
        return $data;
    }

    /**
     * FDB情報（画像）を取得
     *
     * @param string $key      'numberKey'
     * @param bool   $isMaster マスタデータを取得
     * @return array 画像のキー項目
     */
    public function getDataAsImageInfo(string $key, bool $isMaster = false): array
    {
        if ($isMaster) {
            return $this->fdbMasterFileList[$key] ?: [];
        } else {
            return $this->fileList[$key] ?: [];
        }
    }

    /**
     * カテゴリの存在チェック
     *
     * @param string $category 指定カテゴリCD
     * @return bool true:存在する／false:存在しない
     */
    public function isExistCategory(string $category): bool
    {
        $data = array_filter(array_keys($this->fdbDataList), function ($key) use ($category) {
            return strpos($key, "{$this->masterKeyCode}_$category") === 0;
        });
        return count($data) > 0;
    }

    /**
     * [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ]の存在チェック
     *
     * @param array $column [M_FDBﾏｽﾀ項目名管理]
     * @return bool [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ]が存在する場合true
     */
    public function isExistCodeList(array $column): bool
    {
        $numberList = array_map(function ($row) {
            return $row['項目連番'];
        }, $this->codeList);
        return in_array($column['項目連番'], array_values($numberList));
    }

    /**
     * セレクトボックス用リストを取得
     *
     * @param array $column [M_FDBﾏｽﾀ項目名管理]
     * @return array セレクトボックス用リスト
     */
    public function getCodeList(array $column): array
    {
        //必須項目でない場合、空欄あり
        if ($column['必須項目'] !== '1') {
            $list = ['' => ''];
        } else {
            $list = [];
        }
        foreach ($this->codeList as $item) {
            if ($item['項目連番'] === $column['項目連番']) {
                $list += [$item['ｺｰﾄﾞ値'] => $item['ｺｰﾄﾞ名称']];
            }
        }
        return $list;
    }

    /**
     * 表入力レイヤに必要なデータの取得処理
     *
     * @param array $column [M_FDBﾏｽﾀ項目名管理]
     * @return array 表入力パラメータ
     */
    public function getDataAsTableLayer(array $column): array
    {
        $number = $column['項目連番'];

        if ($this->masterKeyCode === MasterKeyCode::SHOHIN) {
            if (in_array($number, [309, 310])) {
                //使用資材
                return [
                    'title'   => '使用資材',
                    'name1'   => $this->getColumnName('309'),
                    'name2'   => $this->getColumnName('310'),
                    'name3'   => '',
                    'number1' => '309',
                    'number2' => '310',
                    'number3' => '',
                    'isSum'   => 0,
                ];
            } else if (in_array($number, [336, 337, 338])) {
                //産地表示
                return [
                    'title'   => '産地表示',
                    'name1'   => $this->getColumnName('336'),
                    'name2'   => $this->getColumnName('337'),
                    'name3'   => $this->getColumnName('338'),
                    'number1' => '336',
                    'number2' => '337',
                    'number3' => '338',
                    'isSum'   => 1,
                ];
            } else if (in_array($number, [351, 352])) {
                //原材料
                return [
                    'title'   => '原材料',
                    'name1'   => $this->getColumnName('351'),
                    'name2'   => $this->getColumnName('352'),
                    'name3'   => '',
                    'number1' => '351',
                    'number2' => '352',
                    'number3' => '',
                    'isSum'   => 1,
                ];
            } else if (in_array($number, [366, 367, 368])) {
                //品質規格
                return [
                    'title'   => '品質規格',
                    'name1'   => $this->getColumnName('366'),
                    'name2'   => $this->getColumnName('367'),
                    'name3'   => $this->getColumnName('368'),
                    'number1' => '366',
                    'number2' => '367',
                    'number3' => '368',
                    'isSum'   => 0,
                ];
            }
        }
        return [];
    }

    /**
     * FDB情報リストの取得処理
     *
     * - key   :{ﾏｽﾀ識別CD}_{ｶﾃｺﾞﾘｰCD}_{項目連番}
     * - value :登録値
     *
     * @return array
     */
    public function getFdbDataList(): array
    {
        //・メーカーコード,メーカープライベートコード,共通商品コード以外を取得
        if ($this->masterKeyCode === MasterKeyCode::ITF) {
            $exclude = [3, 4, 5];
        } else {
            $exclude = [2, 3, 4];
        }
        $data = [];
        foreach (($this->fdbFixedList + $this->fdbTabList) as $item) {
            if (!in_array($item['項目連番'], $exclude)) {
                $data[] = [
                    'key'   => $item['numberKey'],
                    'value' => $this->getData($item['numberKey']),
                ];
            }
        }
        return $data;
    }

    /**
     * FDB情報リスト（ラベル）の取得処理
     *
     * - key   :{ﾏｽﾀ識別CD}_{ｶﾃｺﾞﾘｰCD}_{項目連番}
     * - value :登録値（ラベル）
     *
     * @return array
     */
    public function getFdbDataLabelList(): array
    {
        $data = [];
        foreach (($this->fdbFixedList + $this->fdbTabList) as $item) {
            $data[] = [
                'key'   => $item['numberKey'],
                'value' => $this->getDataLabel($item),
            ];
        }
        return $data;
    }
    //endregion

    //region staticメソッド
    /**
     * 画像情報のタブ内カテゴリCDリストの取得処理
     *
     * @return array 画像情報カテゴリCDリスト
     */
    public static function getCategoryInImage(): array
    {
        return [
            'G01' => 'G01　外観情報',
            'G02' => 'G02　棚割画像(正面)',
            'G03' => 'G03　棚割画像(上面)',
            'G04' => 'G04　棚割画像(右側面)',
            'G05' => 'G05　棚割画像(左側面)',
            'G06' => 'G06　棚割画像(裏面)',
            'G07' => 'G07　棚割画像(底面)',
            'G08' => 'G08　高精細画像',
            'G09' => 'G09　製造工程図',
            'G10' => 'G10　品質規格と管理基準',
            'G11' => 'G11　ケース外観画像',
            'G12' => 'G12　調理済み外観画像',
            'G13' => 'G13　原型バラ画像',
            'G99' => 'その他添付ファイル',
        ];
    }
    //endregion
}
