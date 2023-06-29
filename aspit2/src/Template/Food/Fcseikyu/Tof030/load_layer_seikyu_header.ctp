<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「FC請求処理」の請求項目設定レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @version  Rev 23.6.26  V2A9-72 FC請求の適格請求書対応（s-1017） 新規作成 by 吉村
 */

$dataList = [
    ['請求項目' => 'ＮＮＮＮＮＮＮＮ', '請求明細金額' => '999,999', '日付' => '9999/99', '店舗名称' => '', '明細区分名称' => ' ', '税率区分名称' => '標準税率'],
    ['請求項目' => 'ＮＮＮＮＮＮＮＮ', '請求明細金額' => '999,999', '日付' => '9999/99', '店舗名称' => 'ＮＮＮＮＮＮＮＮ', '区分' => ' ', '税率区分名称' => '軽減税率'],
    ['請求項目' => 'ＮＮＮＮＮＮＮＮ', '請求明細金額' => '999,999', '日付' => '9999/99', '店舗名称' => '', '明細区分名称' => ' ', '税率区分名称' => '標準税率'],
];

?>

<div id="layerContainer_loadLayerSeikyuHeader">
    <div class="flexbox-space-between">
        <div class="title-main">請求項目設定</div>
        <div>
            <div id="actionCloseLayer_loadLayerSeikyuHeader" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerSeikyuHeader" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerSeikyuHeader" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerSeikyuHeader', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerSeikyuHeader">
            <table id="criteriaTable_loadLayerSeikyuHeader" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">請求書番号</td>
                    <td>
                        999999999
                    </td>
                    <td class="criteria-cell-label">請求先企業コード</td>
                    <td>
                        12345678
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求先企業名</td>
                    <td colspan="3">
                        企業名企業名企業名
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求書区分</td>
                    <td>
                        一括
                    </td>
                    <td class="criteria-cell-label">（請求書名）</td>
                    <td>
                        請求書名請求書名請求書名
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求額</td>
                    <td>
                        999,999,999
                    </td>
                    <td class="criteria-cell-label">消費税額</td>
                    <td>
                        999,999
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">税込請求額</td>
                    <td colspan="3">
                        999,999,999
                    </td>
                </tr>
                </tbody>
            </table>

            <table id="detailTable_loadLayerSeikyuHeader" class="detail-table">
                <thead>
                <tr>
                    <td colspan="7">請求項目</td>
                </tr>
                <tr>
                    <td class="seikyu-item">請求項目</td>
                    <td class="seikyu-kingaku">請求金額</td>
                    <td class="target-date">日付</td>
                    <td class="tenpo-name">店舗名</td>
                    <td class="meisai-kubun">区分</td>
                    <td class="tax-rate-kubun">税率区分</td>
                    <td class="button">&nbsp;</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($dataList as $key => $row): ?>
                    <tr>
                        <td class="seikyu-item">
                            <span class="link-text" data-key="<?= $key ?>"><?= h($row['請求項目']) ?></span>
                        </td>
                        <td class="seikyu-kingaku">
                            <span class="link-text" data-key="<?= $key ?>"><?= h($row['請求明細金額']) ?></span>
                        </td>
                        <td class="target-date">
                            <?= h($row['日付']) ?>
                        </td>
                        <td class="tenpo-name">
                            <?= h($row['店舗名称']) ?>
                        </td>
                        <td class="meisai-kubun">
                            <?= h($row['明細区分名称']) ?>
                        </td>
                        <td class="tax-rate-kubun">
                            <?= h($row['税率区分名称']) ?>
                        </td>
                        <td class="button">
                            <div class="text-button normal-button delete-button" data-key="<?= $key ?>">削除</div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <div id="buttonArea_loadLayerSeikyuHeader" class="flexbox-space-between">
                <div class="text-button command-button" id="actionAddDetail_loadLayerSeikyuHeader">
                    請求項目追加
                </div>
                <div class="text-button command-important command-button" id="actionUpdate_loadLayerSeikyuHeader">
                    更新
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerSeikyuHeader" value="<?= h($resultCode) ?>"/>
