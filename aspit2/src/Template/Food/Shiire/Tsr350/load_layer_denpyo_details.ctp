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
 * @var array         $settingList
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
                    <table class="criteria-table flexbox-flex-start">
                        <tr>
                            <td class="criteria-cell-label">改訂番号</td>
                            <td>999</td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">更新ユーザ</td>
                            <td>ＮＮＮＮＮ</td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">更新日時</td>
                            <td>2022/05/24 09:05:00</td>
                        </tr>
                        <tr>
                        </tr>
                    </table>
                    <table class="criteria-table flexbox-flex-end">
                        <tr>
                            <td class="criteria-cell-label">伝票番号</td>
                            <td>99999999</td>
                            <td class="criteria-cell-label">区分</td>
                            <td>返品（返品元年月：2022年4月）</td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">店舗名</td>
                            <td>店舗1</td>
                            <td class="criteria-cell-label">仕入先名</td>
                            <td>仕入先1</td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">部門名</td>
                            <td>部門1</td>
                            <td class="criteria-cell-label">営業所名</td>
                            <td>営業所1</td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">売上日</td>
                            <td>2022年5月24日（火）</td>
                            <td class="criteria-cell-label">納品日</td>
                            <td>2022年5月24日（火）</td>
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
                        <?php foreach ($settingList->data as $key => $row): ?>
                            <tr>
                                <td class="shohin-name">商品名</td>
                                <td class="kikaku">規格</td>
                                <td class="shohin-code">商品コード</td>
                                <td class="irisu">入数</td>
                                <td class="hacchu-amount">発注数量</td>
                                <td class="hacchu-unit">単位</td>
                                <td class="nouhin-amount">納品数量</td>
                                <td class="nouhin-unit">単位</td>
                                <td class="kingaku-exclude-tax">税抜単価</td>
                                <td class="kingaku">金額</td>
                                <td class="tax-rate">税率</td>
                                <td class="meisai-biko">明細備考</td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="flexbox-space-between bottom-area">
                    <div class="biko-area">
                        <span>aa</span>
                    </div>
                    <table class="criteria-table flexbox-flex-end bottom-table">
                        <tr>
                            <td class="criteria-cell-label">税別合計</td>
                            <td>999,999</td>
                            <td class="criteria-cell-label">消費税</td>
                            <td>999</td>
                            <td class="criteria-cell-label">税込合計</td>
                            <td>999,999</td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">8%対象合計</td>
                            <td>8</td>
                            <td class="criteria-cell-label">8%消費税</td>
                            <td>88</td>
                            <td class="criteria-cell-label">8%税込合計</td>
                            <td>888</td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">10%対象合計</td>
                            <td>8</td>
                            <td class="criteria-cell-label">10%消費税</td>
                            <td>88</td>
                            <td class="criteria-cell-label">10%税込合計</td>
                            <td>888</td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">非課税</td>
                            <td>9</td>
                        </tr>
                    </table>
                </div>
                <div class="flexbox-space-between bottom-area">
                    <div>
                        <div class="text-button reset-criteria-button" id="actionHistory">
                            <span id="actionHistory_loadLayerDenpyoDetails">履歴を表示</span>
                            <span id="actionToggleCriteriaSymbol_loadLayerDenpyoDetails" class="toggle-symbol">▼</span>
                        </div>
                    </div>
                    <div class="text-button request-action-button" id="actionPreview_loadLayerDenpyoDetails"
                         data-revision-no="3">
                        プレビュー
                    </div>
                </div>
            </div>
        </div>
        <div id="historyDenpyo" class="display-none">
            <?php $historyDenpyoList = [1, 2, 3] //TODO:ダミー値 ?>
            <?php foreach ($historyDenpyoList as $row): ?>
                <div id="detailArea_loadLayerDenpyoDetails_<?= $row ?>">
                    <div class="flexbox-space-between top-area">
                        <table class="criteria-table flexbox-flex-start">
                            <tr>
                                <td class="criteria-cell-label">改訂番号</td>
                                <td>999</td>
                            </tr>
                            <tr>
                                <td class="criteria-cell-label">更新ユーザ</td>
                                <td>ＮＮＮＮＮ</td>
                            </tr>
                            <tr>
                                <td class="criteria-cell-label">更新日時</td>
                                <td>2022/05/24 09:05:00</td>
                            </tr>
                            <tr>
                            </tr>
                        </table>
                        <table class="criteria-table flexbox-flex-end">
                            <tr>
                                <td class="criteria-cell-label">伝票番号</td>
                                <td>99999999</td>
                                <td class="criteria-cell-label">区分</td>
                                <td>返品（返品元年月：2022年4月）</td>
                            </tr>
                            <tr>
                                <td class="criteria-cell-label">店舗名</td>
                                <td>店舗1</td>
                                <td class="criteria-cell-label">仕入先名</td>
                                <td>仕入先1</td>
                            </tr>
                            <tr>
                                <td class="criteria-cell-label">部門名</td>
                                <td>部門1</td>
                                <td class="criteria-cell-label">営業所名</td>
                                <td>営業所1</td>
                            </tr>
                            <tr>
                                <td class="criteria-cell-label">売上日</td>
                                <td>2022年5月24日（火）</td>
                                <td class="criteria-cell-label">納品日</td>
                                <td>2022年5月24日（火）</td>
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
                            <?php foreach ($settingList->data as $key => $row): ?>
                                <tr>
                                    <td class="shohin-name">商品名</td>
                                    <td class="kikaku">規格</td>
                                    <td class="shohin-code">商品コード</td>
                                    <td class="irisu">入数</td>
                                    <td class="hacchu-amount">発注数量</td>
                                    <td class="hacchu-unit">単位</td>
                                    <td class="nouhin-amount">納品数量</td>
                                    <td class="nouhin-unit">単位</td>
                                    <td class="kingaku-exclude-tax">税抜単価</td>
                                    <td class="kingaku">金額</td>
                                    <td class="tax-rate">税率</td>
                                    <td class="meisai-biko">明細備考</td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="flexbox-space-between bottom-area">
                        <div class="biko-area">
                            <span>aa</span>
                        </div>
                        <table class="criteria-table flexbox-flex-end bottom-table">
                            <tr>
                                <td class="criteria-cell-label">税別合計</td>
                                <td>999,999</td>
                                <td class="criteria-cell-label">消費税</td>
                                <td>999</td>
                                <td class="criteria-cell-label">税込合計</td>
                                <td>999,999</td>
                            </tr>
                            <tr>
                                <td class="criteria-cell-label">8%対象合計</td>
                                <td>8</td>
                                <td class="criteria-cell-label">8%消費税</td>
                                <td>88</td>
                                <td class="criteria-cell-label">8%税込合計</td>
                                <td>888</td>
                            </tr>
                            <tr>
                                <td class="criteria-cell-label">10%対象合計</td>
                                <td>8</td>
                                <td class="criteria-cell-label">10%消費税</td>
                                <td>88</td>
                                <td class="criteria-cell-label">10%税込合計</td>
                                <td>888</td>
                            </tr>
                            <tr>
                                <td class="criteria-cell-label">非課税</td>
                                <td>9</td>
                            </tr>
                        </table>

                    </div>
                    <div class="flexbox-flex-end bottom-area">
                        <div class="text-button request-action-button" id="actionPreview_loadLayerDenpyoDetails"
                             data-revision-no="3">
                            プレビュー
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
        <input type="hidden" id="isSinglePreview" value="True">
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerDenpyoDetails" value="<?= h($resultCode) ?>"/>
