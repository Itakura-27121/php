<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「訂正伝票・削除履歴画面」の伝票詳細履歴レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $newDenpyoList
 * @var array         $historyDenpyoList
 * @version  Rev 24.11.22 V2A9-868 納品明細書の改正電子帳簿保存法対応（s-1257） 新規作成 by 山下
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<div id="layerContainer_loadLayerDenpyoDetails">
    <div class="flexbox-space-between">
        <div class="title-main">伝票詳細履歴</div>
        <div>
            <div id="actionCloseLayer_loadLayerDenpyoDetails" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerDenpyoDetails" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerDenpyoDetails" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerDenpyoDetails', 'type' => 'post']); ?>
        <div id="newDenpyo">
            <div id="detailArea_loadLayerDenpyoDetails_new">
                <div class="flexbox-space-between top-area-new-denpyo">
                    <table class="criteria-table flexbox-flex-start header-table">
                        <tr>
                            <td class="criteria-cell-label">改訂番号</td>
                            <td><?= h($newDenpyoList['改訂番号']) ?></td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">更新ユーザ</td>
                            <td><?= h($newDenpyoList['更新ユーザ']) ?></td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">更新日時</td>
                            <td><?= h($newDenpyoList['更新日時']) ?></td>
                        </tr>
                        <tr>
                        </tr>
                    </table>
                    <table class="criteria-table flexbox-flex-end header-table">
                        <tr>
                            <td class="criteria-cell-label">伝票番号</td>
                            <td><?= h($newDenpyoList['伝票番号']) ?></td>
                            <input type="hidden" name="denpyoNo" value="<?= h($newDenpyoList['伝票番号']) ?>"/>
                            <td class="criteria-cell-label">区分</td>
                            <td><?= ($newDenpyoList['区分'] == 0 ? '' : ('返品(返品元年月：' . h($newDenpyoList['返品年月日']) . ')')) ?></td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">店舗名</td>
                            <td><?= h($newDenpyoList['店舗名']) ?></td>
                            <td class="criteria-cell-label">仕入先名</td>
                            <td><?= h($newDenpyoList['仕入先名']) ?></td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">部門名</td>
                            <td><?= h($newDenpyoList['部門名']) ?></td>
                            <td class="criteria-cell-label">営業所名</td>
                            <td><?= h($newDenpyoList['営業所名']) ?></td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">売上日</td>
                            <td><?= h($newDenpyoList['売上日']) ?></td>
                            <td class="criteria-cell-label">納品日</td>
                            <td><?= h($newDenpyoList['納品日']) ?></td>
                        </tr>
                    </table>
                </div>
                <div class="middle-area">
                    <table id="criteriaTable_loadLayerDenpyoDetails_new" class="criteria-table">
                        <thead>
                        <tr>
                            <td colspan="12">
                                伝票食材情報
                            </td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label shohin-name">商品名</td>
                            <td class="criteria-cell-label kikaku">規格</td>
                            <td class="criteria-cell-label shohin-code">商品コード</td>
                            <td class="criteria-cell-label irisu">入数</td>
                            <td class="criteria-cell-label hacchu-amount">発注数量</td>
                            <td class="criteria-cell-label hacchu-unit">単位</td>
                            <td class="criteria-cell-label nouhin-amount">納品数量</td>
                            <td class="criteria-cell-label nouhin-unit">単位</td>
                            <td class="criteria-cell-label kingaku-exclude-tax">税抜単価</td>
                            <td class="criteria-cell-label kingaku">金額</td>
                            <td class="criteria-cell-label tax-rate">税率</td>
                            <td class="criteria-cell-label meisai-biko">明細備考</td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($newDenpyoList['data'] as $row): ?>
                            <tr>
                                <td class="shohin-name"><?= $row['商品名'] ?></td>
                                <td class="kikaku"><?= $row['規格'] ?></td>
                                <td class="shohin-code"><?= $row['商品コード'] ?></td>
                                <td class="irisu"><?= $row['入数'] ?></td>
                                <td class="hacchu-amount"><?= $row['発注数量'] ?></td>
                                <td class="hacchu-unit"><?= $row['発注単位'] ?></td>
                                <td class="nouhin-amount"><?= $row['納品数量'] ?></td>
                                <td class="nouhin-unit"><?= $row['総品単位'] ?></td>
                                <td class="kingaku-exclude-tax"><?= $row['税抜単価'] ?></td>
                                <td class="kingaku"><?= $row['金額'] ?></td>
                                <td class="tax-rate"><?= $row['税率'] ?></td>
                                <td class="meisai-biko"><?= $row['明細備考'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="flexbox-space-between bottom-area">
                    <div class="biko-area">
                        <span>
                            <?php foreach ($newDenpyoList['data'] as $row): ?>
                                <?= h($row['摘要文言']) ?>
                                <br>
                            <?php endforeach; ?>
                        </span>
                    </div>
                    <table class="criteria-table flexbox-flex-end bottom-table tax-table">
                        <tr>
                            <td class="criteria-cell-label">税別合計</td>
                            <td><?= h($newDenpyoList['税別合計']) ?></td>
                            <td class="criteria-cell-label">消費税</td>
                            <td><?= h($newDenpyoList['消費税']) ?></td>
                            <td class="criteria-cell-label">税込合計</td>
                            <td><?= h($newDenpyoList['税込合計']) ?></td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">8%対象合計</td>
                            <td><?= h($newDenpyoList['8%対象合計']) ?></td>
                            <td class="criteria-cell-label">8%消費税</td>
                            <td><?= h($newDenpyoList['8%消費税']) ?></td>
                            <td class="criteria-cell-label">8%税込合計</td>
                            <td><?= h($newDenpyoList['8%税込合計']) ?></td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">10%対象合計</td>
                            <td><?= h($newDenpyoList['10%対象合計']) ?></td>
                            <td class="criteria-cell-label">10%消費税</td>
                            <td><?= h($newDenpyoList['10%消費税']) ?></td>
                            <td class="criteria-cell-label">10%税込合計</td>
                            <td><?= h($newDenpyoList['10%税込合計']) ?></td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">非課税</td>
                            <td><?= h($newDenpyoList['非課税']) ?></td>
                        </tr>
                    </table>
                </div>
                <div class="flexbox-space-between bottom-area">
                    <div>
                        <?php if ($historyDenpyoList): ?>
                            <div class="text-button reset-criteria-button" id="actionHistory">
                                <span id="actionHistory_loadLayerDenpyoDetails">履歴を表示</span>
                                <span id="actionToggleCriteriaSymbol_loadLayerDenpyoDetails" class="toggle-symbol">▼</span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="text-button request-action-button" id="actionPreview_loadLayerDenpyoDetails_new"
                         data-revision-no=<?= $newDenpyoList['改訂番号'] ?>>
                        プレビュー
                    </div>
                </div>
            </div>
        </div>
        <div id="historyDenpyo" class="display-none">
            <?php foreach ($historyDenpyoList as $row): ?>
                <div id="detailArea_loadLayerDenpyoDetails_<?= $row ?>">
                    <div class="flexbox-space-between top-area">
                        <table class="criteria-table flexbox-flex-start header-table">
                            <tr>
                                <td class="criteria-cell-label">改訂番号</td>
                                <td><?= h($row['改訂番号']) ?></td>
                            </tr>
                            <tr>
                                <td class="criteria-cell-label">更新ユーザ</td>
                                <td><?= h($row['更新ユーザ']) ?></td>
                            </tr>
                            <tr>
                                <td class="criteria-cell-label">更新日時</td>
                                <td><?= h($row['更新日時']) ?></td>
                            </tr>
                            <tr>
                            </tr>
                        </table>
                        <table class="criteria-table flexbox-flex-end header-table">
                            <tr>
                                <td class="criteria-cell-label">伝票番号</td>
                                <td><?= h($row['企業伝票番号']) ?></td>
                                <td class="criteria-cell-label">区分</td>
                                <td><?= ($row['伝票区分'] == 0 ? '' : ('返品(返品元年月：' . h($row['返品年月日']) . ')')) ?></td>
                            </tr>
                            <tr>
                                <td class="criteria-cell-label">店舗名</td>
                                <td><?= h($row['店舗名']) ?></td>
                                <td class="criteria-cell-label">仕入先名</td>
                                <td><?= h($row['仕入先名']) ?></td>
                            </tr>
                            <tr>
                                <td class="criteria-cell-label">部門名</td>
                                <td><?= h($row['部門名']) ?></td>
                                <td class="criteria-cell-label">営業所名</td>
                                <td><?= h($row['営業所名']) ?></td>
                            </tr>
                            <tr>
                                <td class="criteria-cell-label">売上日</td>
                                <td><?= h($row['売上日']) ?></td>
                                <td class="criteria-cell-label">納品日</td>
                                <td><?= h($row['納品日']) ?></td>
                            </tr>
                        </table>
                    </div>
                    <div class="middle-area">
                        <table id="criteriaTable_loadLayerDenpyoDetails" class="criteria-table">
                            <thead>
                            <tr>
                                <td colspan="12">
                                    伝票食材情報
                                </td>
                            </tr>
                            <tr>
                                <td class="criteria-cell-label shohin-name">商品名</td>
                                <td class="criteria-cell-label kikaku">規格</td>
                                <td class="criteria-cell-label shohin-code">商品コード</td>
                                <td class="criteria-cell-label irisu">入数</td>
                                <td class="criteria-cell-label hacchu-amount">発注数量</td>
                                <td class="criteria-cell-label hacchu-unit">単位</td>
                                <td class="criteria-cell-label nouhin-amount">納品数量</td>
                                <td class="criteria-cell-label nouhin-unit">単位</td>
                                <td class="criteria-cell-label kingaku-exclude-tax">税抜単価</td>
                                <td class="criteria-cell-label kingaku">金額</td>
                                <td class="criteria-cell-label tax-rate">税率</td>
                                <td class="criteria-cell-label meisai-biko">明細備考</td>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($row['data'] as $rowDetails): ?>
                                <tr>
                                    <td class="shohin-name"><?= $rowDetails['商品名'] ?></td>
                                    <td class="kikaku"><?= $rowDetails['規格'] ?></td>
                                    <td class="shohin-code"><?= $rowDetails['商品コード'] ?></td>
                                    <td class="irisu"><?= $rowDetails['入数'] ?></td>
                                    <td class="hacchu-amount"><?= $rowDetails['発注数量'] ?></td>
                                    <td class="hacchu-unit"><?= $rowDetails['発注単位'] ?></td>
                                    <td class="nouhin-amount"><?= $rowDetails['納品数量'] ?></td>
                                    <td class="nouhin-unit"><?= $rowDetails['総品単位'] ?></td>
                                    <td class="kingaku-exclude-tax"><?= $rowDetails['税抜単価'] ?></td>
                                    <td class="kingaku"><?= $rowDetails['金額'] ?></td>
                                    <td class="tax-rate"><?= $rowDetails['税率'] ?></td>
                                    <td class="meisai-biko"><?= $rowDetails['明細備考'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="flexbox-space-between bottom-area">
                        <div class="biko-area">
                            <span>
                            <?php foreach ($row['data'] as $rowDetails): ?>
                                <?= h($rowDetails['摘要文言']) ?>
                                <br>
                            <?php endforeach; ?>
                            </span>
                        </div>
                        <table class="criteria-table flexbox-flex-end bottom-table tax-table">
                            <tr>
                                <td class="criteria-cell-label">税別合計</td>
                                <td><?= h($row['税別合計']) ?></td>
                                <td class="criteria-cell-label">消費税</td>
                                <td><?= h($row['消費税']) ?></td>
                                <td class="criteria-cell-label">税込合計</td>
                                <td><?= h($row['税込合計']) ?></td>
                            </tr>
                            <tr>
                                <td class="criteria-cell-label">8%対象合計</td>
                                <td><?= h($row['8%対象合計']) ?></td>
                                <td class="criteria-cell-label">8%消費税</td>
                                <td><?= h($row['8%消費税']) ?></td>
                                <td class="criteria-cell-label">8%税込合計</td>
                                <td><?= h($row['8%税込合計']) ?></td>
                            </tr>
                            <tr>
                                <td class="criteria-cell-label">10%対象合計</td>
                                <td><?= h($row['10%対象合計']) ?></td>
                                <td class="criteria-cell-label">10%消費税</td>
                                <td><?= h($row['10%消費税']) ?></td>
                                <td class="criteria-cell-label">10%税込合計</td>
                                <td><?= h($row['10%税込合計']) ?></td>
                            </tr>
                            <tr>
                                <td class="criteria-cell-label">非課税</td>
                                <td><?= h($row['非課税']) ?></td>
                            </tr>
                        </table>

                    </div>
                    <div class="flexbox-flex-end bottom-area">
                        <div class="text-button request-action-button" id="actionPreview_loadLayerDenpyoDetails"
                             data-revision-no=<?= $row['改訂番号'] ?>>
                            プレビュー
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <input type="hidden" name="kigyo" value="<?= h($newDenpyoList['企業CD']) ?>"/>
        <input type="hidden" name="eigyosho" value="<?= h($newDenpyoList['営業所CD']) ?>"/>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<?= $this->Form->create(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false])]); ?>
<input type="hidden" name="fileName" id="fileName">
<input type="hidden" name="isFileServer" id="isFileServer">
<?= $this->Form->end(); ?>
<input type="hidden" id="resultCode_loadLayerDenpyoDetails" value="<?= h($resultCode) ?>"/>
