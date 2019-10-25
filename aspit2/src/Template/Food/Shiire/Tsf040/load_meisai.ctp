<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「仕入伝票一覧」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var array         $settingList
 * @var string        $fcmode
 * @version Rev 19.4.5   No.18_015 軽減税率対応(s-57) 新規作成 by 白水
 * @version Rev 19.4.5   No.18_015 軽減税率対応(s-57) ロジック追加 by 村井
 */

$fixedHead = "rows: 1; body-header-id:commandContainer; box-shadow:0 0 0 0;";

$kenpinKubun = [0 => '', 1 => '委任', 2 => '初回', 3 => '発注分', 4 => '変更無'];
// 金額表示選択
$kingakuDisplay = [
    '税込'  => ($requestData['display_taxIncluded'] === '1'),
    '内税込' => ($requestData['display_uchizeiIncluded'] === '1'),
    '税抜'  => ($requestData['display_taxExcluded'] === '1'),
];

/**
 * 発注書兼納品書番号表示（0→空文字）
 *
 * @param string $value 値
 * @return string 表示用文字列
 */
$hacchuNouhinNoFormatFunc = function ($value): string {
    if ($value !== '0') {
        return $value;
    } else {
        return '';
    }
};

/**
 * 金額表示（nullを考慮）
 *
 * @param string $value 値
 * @return string 表示用文字列
 */
$numberFormatFunc = function ($value): string {
    if ($value !== null) {
        return number_format($value);
    } else {
        return '';
    }
};
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <!--suppress HtmlUnknownAttribute : ヘッダ固定の為 -->
        <table id="detailTable_loadMeisai" class="detail-table" _fixedhead="<?= $fixedHead; ?>">
            <thead>
            <tr>
                <td class="kubun">自動</td>
                <td class="kubun">発注<br>差異</td>
                <td class="kubun">伝票<br>起票</td>
                <?php if ($fcmode === FcMode::FC_SER): ?>
                    <td class="name">企業名</td>
                <?php endif; ?>
                <td class="kubun">摘要</td>
                <?php if ($settingList['発注書兼納品書No表示可否']): ?>
                    <td class="denpyo-number">発注書兼<br>納品書番号</td>
                <?php endif; ?>
                <td class="denpyo-number">伝票番号</td>
                <?php if ($kingakuDisplay['税抜']): ?>
                    <td class="price">仕入金額<br>(税抜)</td>
                <?php endif; ?>
                <?php if ($kingakuDisplay['内税込']): ?>
                    <td class="price">仕入金額<br>(内税込)</td>
                <?php endif; ?>
                <?php if ($kingakuDisplay['税込']): ?>
                    <td class="price">仕入金額<br>(税込)</td>
                <?php endif; ?>
                <td class="date">仕入日</td>
                <td class="name-long">店舗名</td>
                <td class="name-long">部門名</td>
                <td class="name">仕入先名</td>
                <td class="name">配送ﾊﾟﾀｰﾝ名</td>
                <td class="denpyo-number">仕入先<br/>伝票番号</td>
                <?php if ($settingList['備考表示可否']): ?>
                    <td class="remarks">備考</td>
                <?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td class="table-cell-center">
                        <span><?= $kenpinKubun[$row['検品区分']]; ?></span>
                    </td>
                    <td class="table-cell-center">
                        <span><?= h($row['差異ﾌﾗｸﾞ'] > 0 ? '有' : ''); ?></span>
                    </td>
                    <td class="table-cell-center">
                        <span><?= h($row['伝票起票区分']); ?></span>
                    </td>
                    <?php if ($fcmode === FcMode::FC_SER): ?>
                        <td>
                            <span><?= h($row['企業略称']); ?></span>
                        </td>
                    <?php endif; ?>
                    <td class="table-cell-center">
                        <span><?= h($row['摘要設定'] > 0 ? '有' : ''); ?></span>
                    </td>
                    <?php if ($settingList['発注書兼納品書No表示可否']): ?>
                        <td class="table-cell-right">
                            <span><?= h($hacchuNouhinNoFormatFunc($row['発注書兼納品書番号'])); ?></span>
                        </td>
                    <?php endif; ?>
                    <td class="table-cell-right">
                        <span class="link-text action-goto-tsf050"
                              data-kigyo="<?= h($row['企業CD']); ?>" data-number="<?= h($row['企業伝票番号']); ?>">
                            <?= h($row['企業伝票番号']); ?>
                        </span>
                    </td>
                    <?php if ($kingakuDisplay['税抜']): ?>
                        <td class="table-cell-right">
                            <span><?= h($numberFormatFunc($row['仕入金額_税抜'])); ?></span>
                        </td>
                    <?php endif; ?>
                    <?php if ($kingakuDisplay['内税込']): ?>
                        <td class="table-cell-right">
                            <span><?= h($numberFormatFunc($row['仕入金額_内税込'])); ?></span>
                        </td>
                    <?php endif; ?>
                    <?php if ($kingakuDisplay['税込']): ?>
                        <td class="table-cell-right">
                            <span><?= h(number_format($row['仕入金額_税込'])); ?></span>
                        </td>
                    <?php endif; ?>
                    <td class="table-cell-center">
                        <span><?= h(date_create($row['仕入日'])->format('m/d')); ?></span>
                    </td>
                    <td>
                        <span><?= h($row['店舗名称']); ?></span>
                    </td>
                    <td>
                        <span><?= h($row['部門名称']); ?></span>
                    </td>
                    <td>
                        <span><?= h($row['仕入先略称']); ?></span>
                    </td>
                    <td>
                        <span><?= h($row['配送ﾊﾟﾀｰﾝ名称']); ?></span>
                    </td>
                    <td class="table-cell-right">
                        <span><?= h($row['仕入先伝票番号']); ?></span>
                    </td>
                    <?php if ($settingList['備考表示可否']): ?>
                        <?php
                        if ($row['備考_売上伝票'] !== '') {
                            $remarks = '仕)&nbsp;' . h($row['備考_売上伝票']);
                        } else {
                            if ($row['備考_仕入伝票'] !== '') {
                                $remarks = '企)&nbsp;' . h($row['備考_仕入伝票']);
                            } else {
                                $remarks = '&nbsp;';
                            }
                        }
                        ?>
                        <td>
                            <span><?= $remarks; ?></span>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?php
    /**
     * meisaiFormに含まれる名称かどうか判定
     *
     * @param string $name 名称
     * @return bool meisaiFormに含まれる名称の場合true
     */
    $includeFormName = function (string $name) {
        $nameList = ['page', 'limit', 'aspitDummy', 'key', 'detailCount'];
        if (in_array($name, $nameList)) {
            return true;
        }
        return false;
    };
    ?>
    <?php foreach ($requestData as $name => $value): ?>
        <?php if (!$includeFormName($name)): ?>
            <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>

    <div id="paginationArea_loadMeisai_bottom" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_bottom_'); ?>
    </div>

<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

