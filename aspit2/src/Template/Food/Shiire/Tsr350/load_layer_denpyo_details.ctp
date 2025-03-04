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
 * @var array         $latestDenpyo
 * @var array         $historyDenpyoList
 * @var string        $showKingaku
 * @var bool          $isShiiresaki
 * @version  Rev 24.11.22 V2A9-868 納品明細書の改正電子帳簿保存法対応（s-1257） 新規作成 by 山下
 */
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
                            <td><?= h($latestDenpyo['改訂番号']) ?></td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">更新ユーザ</td>
                            <td><?= h($latestDenpyo['更新ユーザ']) ?></td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">更新日時</td>
                            <td><?= h($latestDenpyo['更新日付']) ?></td>
                        </tr>
                        <tr>
                        </tr>
                    </table>
                    <table class="criteria-table flexbox-flex-end header-table">
                        <tr>
                            <td class="criteria-cell-label">伝票番号</td>
                            <td><?= h($latestDenpyo['伝票番号']) ?></td>
                            <td class="criteria-cell-label">区分</td>
                            <td><?= ($latestDenpyo['区分'] == 0 ? '' : ('返品(返品元年月：' . h($latestDenpyo['返品元年月']) . ')')) ?></td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">店舗名</td>
                            <td><?= h($latestDenpyo['店舗名']) ?></td>
                            <td class="criteria-cell-label">仕入先名</td>
                            <td><?= h($latestDenpyo['仕入先名']) ?></td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">部門名</td>
                            <td><?= h($latestDenpyo['部門名']) ?></td>
                            <td class="criteria-cell-label">営業所名</td>
                            <td><?= h($latestDenpyo['営業所名']) ?></td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">売上日</td>
                            <td><?= h($latestDenpyo['売上日']) ?></td>
                            <td class="criteria-cell-label">納品日</td>
                            <td><?= h($latestDenpyo['納品日']) ?></td>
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
                            <?php if ($showKingaku): ?>
                                <td class="criteria-cell-label kingaku-exclude-tax">税抜単価</td>
                                <td class="criteria-cell-label kingaku">金額</td>
                            <?php endif; ?>
                            <td class="criteria-cell-label tax-rate">税率</td>
                            <td class="criteria-cell-label meisai-biko">明細備考</td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($latestDenpyo['MeisaiList'] as $row): ?>
                            <tr>
                                <td class="shohin-name"><?= $row['商品名'] ?></td>
                                <td class="kikaku"><?= $row['規格'] ?></td>
                                <td class="shohin-code"><?= $row['商品コード'] ?></td>
                                <td class="irisu"><?= number_format_trim_zero($row['入数'], 2, true) ?></td>
                                <td class="hacchu-amount"><?= number_format_trim_zero($row['発注数量'], 3) ?></td>
                                <td class="hacchu-unit"><?= $row['発注単位'] ?></td>
                                <td class="nouhin-amount"><?= number_format_trim_zero($row['納品数量'], 3) ?></td>
                                <td class="nouhin-unit"><?= $row['単位'] ?></td>
                                <?php if ($showKingaku): ?>
                                    <td class="kingaku-exclude-tax"><?= number_format_trim_zero($row['税抜単価'], 2, true) ?></td>
                                    <td class="kingaku"><?= number_format_trim_zero($row['金額'], 2, true) ?></td>
                                <?php endif; ?>
                                <td class="tax-rate"><?= number_format_trim_zero($row['税率'], 2) . '%' ?></td>
                                <td class="meisai-biko"><?= $row['明細備考'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="flexbox-space-between bottom-area">
                    <?php if ($isShiiresaki): ?>
                        <?php $bikoData = $latestDenpyo['備考'] ?>
                        <?php if ($bikoData): ?>
                            <?php foreach ($latestDenpyo['MeisaiList'] as $row): ?>
                                <?php $bikoData = $bikoData . $row['摘要文言'] ?>
                            <?php endforeach; ?>
                            <div class="biko-area">
                                <span><?= $bikoData ?></span>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                    <table class="criteria-table flexbox-flex-end bottom-table tax-table">
                        <?php if ($showKingaku): ?>
                            <tr>
                                <?php if ($latestDenpyo['合計欄_左_ラベル_1']): ?>
                                    <td class="criteria-cell-label"><?= h($latestDenpyo['合計欄_左_ラベル_1']) ?></td>
                                    <td><?= h(number_format_trim_zero($latestDenpyo['合計欄_左_金額_1'], 2, true)) ?></td>
                                <?php endif; ?>
                                <?php if ($latestDenpyo['合計欄_中_ラベル_1']): ?>
                                    <td class="criteria-cell-label"><?= h($latestDenpyo['合計欄_中_ラベル_1']) ?></td>
                                    <td><?= h(number_format_trim_zero($latestDenpyo['合計欄_中_金額_1'], 2, true)) ?></td>
                                <?php endif; ?>
                                <?php if ($latestDenpyo['合計欄_右_ラベル_1']): ?>
                                    <td class="criteria-cell-label"><?= h($latestDenpyo['合計欄_右_ラベル_1']) ?></td>
                                    <td><?= h(number_format_trim_zero($latestDenpyo['合計欄_右_金額_1'], 2, true)) ?></td>
                                <?php endif; ?>
                            </tr>
                            <tr>
                                <?php if ($latestDenpyo['合計欄_左_ラベル_2']): ?>
                                    <td class="criteria-cell-label"><?= h($latestDenpyo['合計欄_左_ラベル_2']) ?></td>
                                    <td><?= h(number_format_trim_zero($latestDenpyo['合計欄_左_金額_2'], 2, true)) ?></td>
                                <?php endif; ?>
                                <?php if ($latestDenpyo['合計欄_中_ラベル_2']): ?>
                                    <td class="criteria-cell-label"><?= h($latestDenpyo['合計欄_中_ラベル_2']) ?></td>
                                    <td><?= h(number_format_trim_zero($latestDenpyo['合計欄_中_金額_2'], 2, true)) ?></td>
                                <?php endif; ?>
                                <?php if ($latestDenpyo['合計欄_右_ラベル_2']): ?>
                                    <td class="criteria-cell-label"><?= h($latestDenpyo['合計欄_右_ラベル_2']) ?></td>
                                    <td><?= h(number_format_trim_zero($latestDenpyo['合計欄_右_金額_2'], 2, true)) ?></td>
                                <?php endif; ?>
                            </tr>
                            <tr>
                                <?php if ($latestDenpyo['合計欄_左_ラベル_3']): ?>
                                    <td class="criteria-cell-label"><?= h($latestDenpyo['合計欄_左_ラベル_3']) ?></td>
                                    <td><?= h(number_format_trim_zero($latestDenpyo['合計欄_左_金額_3'], 2, true)) ?></td>
                                <?php endif; ?>
                                <?php if ($latestDenpyo['合計欄_中_ラベル_3']): ?>
                                    <td class="criteria-cell-label"><?= h($latestDenpyo['合計欄_中_ラベル_3']) ?></td>
                                    <td><?= h(number_format_trim_zero($latestDenpyo['合計欄_中_金額_3'], 2, true)) ?></td>
                                <?php endif; ?>
                                <?php if ($latestDenpyo['合計欄_右_ラベル_3']): ?>
                                    <td class="criteria-cell-label"><?= h($latestDenpyo['合計欄_右_ラベル_3']) ?></td>
                                    <td><?= h(number_format_trim_zero($latestDenpyo['合計欄_右_金額_3'], 2, true)) ?></td>
                                <?php endif; ?>
                            </tr>
                            <tr>
                                <?php if ($latestDenpyo['合計欄_左_ラベル_4']): ?>
                                    <td class="criteria-cell-label"><?= h($latestDenpyo['合計欄_左_ラベル_4']) ?></td>
                                    <td><?= h(number_format_trim_zero($latestDenpyo['合計欄_左_金額_4'], 2, true)) ?></td>
                                <?php endif; ?>
                                <?php if ($latestDenpyo['合計欄_中_ラベル_4']): ?>
                                    <td class="criteria-cell-label"><?= h($latestDenpyo['合計欄_中_ラベル_4']) ?></td>
                                    <td><?= h(number_format_trim_zero($latestDenpyo['合計欄_中_金額_4'], 2, true)) ?></td>
                                <?php endif; ?>
                                <?php if ($latestDenpyo['合計欄_右_ラベル_4']): ?>
                                    <td class="criteria-cell-label"><?= h($latestDenpyo['合計欄_右_ラベル_4']) ?></td>
                                    <td><?= h(number_format_trim_zero($latestDenpyo['合計欄_右_金額_4'], 2, true)) ?></td>
                                <?php endif; ?>
                            </tr>
                        <?php endif; ?>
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
                         data-revision-no=<?= $latestDenpyo['改訂番号'] ?>>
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
                                <td><?= h($row['更新日付']) ?></td>
                            </tr>
                            <tr>
                            </tr>
                        </table>
                        <table class="criteria-table flexbox-flex-end header-table">
                            <tr>
                                <td class="criteria-cell-label">伝票番号</td>
                                <td><?= h($row['伝票番号']) ?></td>
                                <td class="criteria-cell-label">区分</td>
                                <td><?= ($row['区分'] == 0 ? '' : ('返品(返品元年月：' . h($row['返品元年月']) . ')')) ?></td>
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
                                <?php if ($showKingaku): ?>
                                    <td class="criteria-cell-label kingaku-exclude-tax">税抜単価</td>
                                    <td class="criteria-cell-label kingaku">金額</td>
                                <?php endif; ?>
                                <td class="criteria-cell-label tax-rate">税率</td>
                                <td class="criteria-cell-label meisai-biko">明細備考</td>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($row['MeisaiList'] as $rowDetails): ?>
                                <tr>
                                    <td class="shohin-name"><?= $rowDetails['商品名'] ?></td>
                                    <td class="kikaku"><?= $rowDetails['規格'] ?></td>
                                    <td class="shohin-code"><?= $rowDetails['商品コード'] ?></td>
                                    <td class="irisu"><?= number_format_trim_zero($rowDetails['入数'], 2, true) ?></td>
                                    <td class="hacchu-amount"><?= number_format_trim_zero($rowDetails['発注数量'], 3) ?></td>
                                    <td class="hacchu-unit"><?= $rowDetails['発注単位'] ?></td>
                                    <td class="nouhin-amount"><?= number_format_trim_zero($rowDetails['納品数量'], 3) ?></td>
                                    <td class="nouhin-unit"><?= $rowDetails['単位'] ?></td>
                                    <?php if ($showKingaku): ?>
                                        <td class="kingaku-exclude-tax"><?= number_format_trim_zero($rowDetails['税抜単価'], 2, true) ?></td>
                                        <td class="kingaku"><?= number_format_trim_zero($rowDetails['金額'], 2, true) ?></td>
                                    <?php endif; ?>
                                    <td class="tax-rate"><?= number_format_trim_zero($rowDetails['税率'], 2) . '%' ?></td>
                                    <td class="meisai-biko"><?= $rowDetails['明細備考'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="flexbox-space-between bottom-area">
                        <?php if ($isShiiresaki): ?>
                            <?php $bikoDataDetails = $row['備考'] ?>
                            <?php if ($bikoDataDetails): ?>
                                <?php foreach ($row['MeisaiList'] as $rowDetails): ?>
                                    <?php $bikoDataDetails = $bikoDataDetails . $rowDetails['摘要文言'] ?>
                                <?php endforeach; ?>
                                <div class="biko-area">
                                    <span><?= $bikoDataDetails ?></span>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                        <table class="criteria-table flexbox-flex-end bottom-table tax-table">
                            <?php if ($showKingaku): ?>
                                <tr>
                                    <?php if ($row['合計欄_左_ラベル_1']): ?>
                                        <td class="criteria-cell-label"><?= h($row['合計欄_左_ラベル_1']) ?></td>
                                        <td><?= h(number_format_trim_zero($row['合計欄_左_金額_1'], 2, true)) ?></td>
                                    <?php endif; ?>
                                    <?php if ($row['合計欄_中_ラベル_1']): ?>
                                        <td class="criteria-cell-label"><?= h($row['合計欄_中_ラベル_1']) ?></td>
                                        <td><?= h(number_format_trim_zero($row['合計欄_中_金額_1'], 2, true)) ?></td>
                                    <?php endif; ?>
                                    <td class="criteria-cell-label"><?= h($row['合計欄_右_ラベル_1']) ?></td>
                                    <td><?= h(number_format_trim_zero($row['合計欄_右_金額_1'], 2, true)) ?></td>
                                </tr>
                                <tr>
                                    <?php if ($row['合計欄_左_ラベル_2']): ?>
                                        <td class="criteria-cell-label"><?= h($row['合計欄_左_ラベル_2']) ?></td>
                                        <td><?= h(number_format_trim_zero($row['合計欄_左_金額_2'], 2, true)) ?></td>
                                    <?php endif; ?>
                                    <?php if ($row['合計欄_中_ラベル_2']): ?>
                                        <td class="criteria-cell-label"><?= h($row['合計欄_中_ラベル_2']) ?></td>
                                        <td><?= h(number_format_trim_zero($row['合計欄_中_金額_2'], 2, true)) ?></td>
                                    <?php endif; ?>
                                    <td class="criteria-cell-label"><?= h($row['合計欄_右_ラベル_2']) ?></td>
                                    <td><?= h(number_format_trim_zero($row['合計欄_右_金額_2'], 2, true)) ?></td>
                                </tr>
                                <tr>
                                    <?php if ($row['合計欄_左_ラベル_3']): ?>
                                        <td class="criteria-cell-label"><?= h($row['合計欄_左_ラベル_3']) ?></td>
                                        <td><?= h(number_format_trim_zero($row['合計欄_左_金額_3'], 2, true)) ?></td>
                                    <?php endif; ?>
                                    <?php if ($row['合計欄_中_ラベル_3']): ?>
                                        <td class="criteria-cell-label"><?= h($row['合計欄_中_ラベル_3']) ?></td>
                                        <td><?= h(number_format_trim_zero($row['合計欄_中_金額_3'], 2, true)) ?></td>
                                    <?php endif; ?>
                                    <td class="criteria-cell-label"><?= h($row['合計欄_右_ラベル_3']) ?></td>
                                    <td><?= h(number_format_trim_zero($row['合計欄_右_金額_3'], 2, true)) ?></td>
                                </tr>
                                <tr>
                                    <?php if ($row['合計欄_左_ラベル_4']): ?>
                                        <td class="criteria-cell-label"><?= h($row['合計欄_左_ラベル_4']) ?></td>
                                        <td><?= h(number_format_trim_zero($row['合計欄_左_金額_4'], 2, true)) ?></td>
                                    <?php endif; ?>
                                    <?php if ($row['合計欄_中_ラベル_4']): ?>
                                        <td class="criteria-cell-label"><?= h($row['合計欄_中_ラベル_4']) ?></td>
                                        <td><?= h(number_format_trim_zero($row['合計欄_中_金額_4'], 2, true)) ?></td>
                                    <?php endif; ?>
                                    <?php if ($row['合計欄_右_ラベル_4']): ?>
                                        <td class="criteria-cell-label"><?= h($row['合計欄_右_ラベル_4']) ?></td>
                                        <td><?= h(number_format_trim_zero($row['合計欄_右_金額_4'], 2, true)) ?></td>
                                    <?php endif; ?>
                                </tr>
                            <?php endif; ?>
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
        <input type="hidden" name="kigyo" value="<?= h($latestDenpyo['企業CD']) ?>"/>
        <input type="hidden" name="denpyoNoFrom" value="<?= h($latestDenpyo['伝票番号']) ?>"/>
        <input type="hidden" name="eigyosho" value="<?= h($latestDenpyo['営業所CD']) ?>"/>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerDenpyoDetails" value="<?= h($resultCode) ?>"/>
