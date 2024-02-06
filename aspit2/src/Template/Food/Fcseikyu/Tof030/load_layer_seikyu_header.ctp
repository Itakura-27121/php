<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「FC請求処理」の請求項目設定レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 *
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $headerData ヘッダ情報
 * @var array         $detailList 明細情報リスト
 * @version  Rev 23.6.26  V2A9-72 FC請求の適格請求書対応（s-1017） 新規作成 by 吉村
 * @version  Rev 24.1.26  V2A9-862 FC請求の適格請求書対応（２次）（s-1264）by 横尾
 */
$taxCalcMethodName = $headerData['請求消費税計算方法'] === '2' ? '税込' : '税抜';
?>

<div id="layerContainer_loadLayerSeikyuHeader" <?= ($headerData['請求書区分'] === '2' ? 'class="read-only"' : '') ?>>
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
                        <?= h($headerData['請求書番号']) ?>
                    </td>
                    <td class="criteria-cell-label">請求先企業コード</td>
                    <td>
                        <?= h($headerData['FCｵｰﾅｰ企業CD']) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">請求先企業名</td>
                    <td colspan="3">
                        <?= h($headerData['企業名称']) ?>
                    </td>
                </tr>
                <?php if ($headerData['請求書出力単位'] === '1'): ?>
                    <tr>
                        <td class="criteria-cell-label">請求先店舗コード</td>
                        <td>
                            <?= h($headerData['請求先店舗CD']) ?>
                        </td>
                        <td class="criteria-cell-label">請求先店舗名称</td>
                        <td>
                            <?= h($headerData['請求先店舗名称']) ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td class="criteria-cell-label">請求書区分</td>
                    <td>
                        <?= h($headerData['請求書区分名称']) ?>
                    </td>
                    <td class="criteria-cell-label">（請求書名）</td>
                    <td>
                        <?= h($headerData['請求書名称']) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">税抜請求額</td>
                    <td id="seikyuKingaku_loadLayerSeikyuHeader">
                        <?= number_format($headerData['今回請求金額']); ?>
                    </td>
                    <td class="criteria-cell-label">消費税額</td>
                    <td id="seikyuTax_loadLayerSeikyuHeader">
                        <?= number_format($headerData['今回請求消費税額']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">税込請求額</td>
                    <td colspan="3" id="seikyuKingakuIncludeTax_loadLayerSeikyuHeader">
                        <?= number_format($headerData['今回請求額合計']); ?>
                    </td>
                </tr>
                </tbody>
            </table>

            <?php if ($headerData['請求書区分'] <> '2'): ?>
                <table id="detailTable_loadLayerSeikyuHeader" class="detail-table">
                    <thead>
                    <tr>
                        <td colspan="7">請求項目</td>
                    </tr>
                    <tr>
                        <td class="seikyu-item">請求項目</td>
                        <td class="seikyu-kingaku">請求<?= h($taxCalcMethodName) ?>金額</td>
                        <td class="target-date">日付</td>
                        <?php if ($headerData['請求書出力単位'] === '0'): ?>
                            <td class="tenpo-name">店舗名</td>
                        <?php endif; ?>
                        <td class="meisai-kubun">区分</td>
                        <td class="tax-rate-kubun">税率区分</td>
                        <td class="button">&nbsp;</td>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($detailList as $key => $row): ?>
                        <tr id="detailRow_<?= $row['行番号'] ?>_loadLayerSeikyuHeader">
                            <td class="seikyu-item">
                            <span class="link-text" data-row-number="<?= $row['行番号'] ?>">
                                <?= h($row['請求項目']) ?>
                            </span>
                            </td>
                            <td class="seikyu-kingaku">
                            <span class="link-text" data-row-number="<?= $row['行番号'] ?>">
                                <?= number_format($row['請求金額']) ?>
                            </span>
                            </td>
                            <td class="target-date">
                                <?= h(substr($row['日付'], -2) === '99' ? substr($row['日付'], 0, 7) : $row['日付']) ?>
                            </td>
                            <?php if ($headerData['請求書出力単位'] === '0'): ?>
                                <td class="tenpo-name">
                                    <?= h($row['請求先店舗名称']) ?>
                                </td>
                            <?php endif; ?>
                            <td class="meisai-kubun">
                                <?= h($row['明細区分名称']) ?>
                            </td>
                            <td class="tax-rate-kubun">
                                <?= h($row['税率区分名称']) ?>
                            </td>
                            <td class="button">
                                <div class="text-button normal-button delete-button" data-row-number="<?= $row['行番号'] ?>">削除</div>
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
            <?php endif; ?>
        </div>
        <input type="hidden" name="createDateTime" value="<?= h($headerData['作成日時']) ?>"/>
        <input type="hidden" name="headerRowNumber" value="<?= h($headerData['行番号']) ?>"/>
        <input type="hidden" id="seikyuUnit" value="<?= $headerData['請求書出力単位'] ?>"/>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerSeikyuHeader" value="<?= h($resultCode) ?>"/>
