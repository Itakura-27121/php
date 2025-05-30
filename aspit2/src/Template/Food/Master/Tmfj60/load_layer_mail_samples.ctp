<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「パターン設定」のメール本文サンプルレイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $meisaiFormData
 * @version  Rev 25.2.5   V2A9-1011 売上報告メールの機能追加（s-1302） 新規作成 by 川上
 * @version  Rev 25.4.25   V2A9-1011 売上報告メールの機能追加（s-1302） by 中間
 */
?>

<div id="layerContainer_loadLayerMailSamples">
    <div class="flexbox-space-between">
        <div class="title-main">メール本文送信サンプル</div>
        <div>
            <div id="actionCloseLayer_loadLayerMailSamples" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerMailSamples" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerMailSamples" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ 本体ブロック ▼▼▼*/ ?>
        <div id="detailArea_loadLayerMailSamples">
            <div class="mail-samples-notes">
                <div class="cell_field"></div>
                <div>:固定出力分につき、編集不可</div>
            </div>
            <div class="mail-samples-endFix">
                9999年99月99日 99:99時点の最新の売上情報です。
            </div>
            <?php /*▼▼▼店舗単位出力の場合の固定部▼▼▼*/ ?>
            <?php if ($meisaiFormData['hidOutputUnitKubun'] === "1"): ?>
                <div class="mail-samples-fix">
                    <div>■月度総累計</div>
                    <div> 純売(税抜)：9,999,999</div>
                    <div> 客数：9,999,999</div>
                    <div> 客単価：9,999</div>
                    <div> 予算比：999.99</div>
                    <div> 月度期間の予算比</div>
                    ====================================
                </div>
            <?php endif; ?>
            <?php /*▲▲▲ここまで店舗単位出力の場合の固定部▲▲▲*/ ?>
            <?php /*▼▼▼総合計出力部▼▼▼*/ ?>
            <?php if ($meisaiFormData['totalOutput'] === "1"): ?>
                <div id="pattern-setting-area">
                    <div>■総合計</div>
                    <?php for ($i = 0; $i < $meisaiFormData['meisaiCount']; $i++): ?>
                        <div>
                            <?php if ($meisaiFormData['hidItemType_' . $i] === "2"): ?>
                                <?php /*複数行文字列*/ ?>
                                【<?= $meisaiFormData['itemName_' . $i] ?>】
                            <?php elseif ($meisaiFormData['hidItemType_' . $i] === "3"): ?>
                                <?php /*固定文字列*/ ?>
                                <?= ($meisaiFormData['outputItemName_' . $i] ?: '<br>') ?>
                            <?php else: ?>
                                <?php /*その他*/ ?>
                                <?= $meisaiFormData['outputItemName_' . $i] ?
                                    $meisaiFormData['outputItemName_' . $i] . '：【' . $meisaiFormData['itemName_' . $i] . '】' . $meisaiFormData['suffix_' . $i] :
                                    '【' . $meisaiFormData['itemName_' . $i] . '】' . $meisaiFormData['suffix_' . $i]
                                ?>
                            <?php endif; ?>
                        </div>
                    <?php endfor; ?>
                    <div>-------------------------------------------------</div>
                </div>
            <?php endif; ?>
            <?php /*▲▲▲ここまで総合計出力部▲▲▲*/ ?>
            <?php /*▼▼▼小計出力部▼▼▼*/ ?>
            <?php if ($meisaiFormData['subtotalOutput'] === "1"): ?>
                <div class="mail-samples-fix">
                    <?php if ($meisaiFormData['sort'] === "1"): ?>
                        <div>■業態：（【業態CD】）【業態名称】　計</div>
                    <?php else: ?>
                        <div>■地区：（【地区CD】）【地区名称】　計</div>
                    <?php endif; ?>
                    <div>月度累計</div>
                    <div>&nbsp;&nbsp;純売上(税抜)：9,999,999</div>
                    <div>&nbsp;&nbsp;客数：9,999,999</div>
                    <div>&nbsp;&nbsp;客単価：9,999,999</div>
                    <div>&nbsp;&nbsp;予算比：9,999,999</div>
                    <div>&nbsp;&nbsp;月度期間の予算比</div>
                </div>
                <div id="pattern-setting-area">
                    <?php for ($i = 0; $i < $meisaiFormData['meisaiCount']; $i++): ?>
                        <div>
                            <?php if ($meisaiFormData['hidItemType_' . $i] === "2"): ?>
                                <?php /*複数行文字列*/ ?>
                                【<?= $meisaiFormData['itemName_' . $i] ?>】
                            <?php elseif ($meisaiFormData['hidItemType_' . $i] === "3"): ?>
                                <?php /*固定文字列*/ ?>
                                <?= ($meisaiFormData['outputItemName_' . $i] ?: '<br>') ?>
                            <?php else: ?>
                                <?php /*その他*/ ?>
                                <?= $meisaiFormData['outputItemName_' . $i] ?
                                    $meisaiFormData['outputItemName_' . $i] . '：【' . $meisaiFormData['itemName_' . $i] . '】' . $meisaiFormData['suffix_' . $i] :
                                    '【' . $meisaiFormData['itemName_' . $i] . '】' . $meisaiFormData['suffix_' . $i]
                                ?>
                            <?php endif; ?>
                        </div>
                    <?php endfor; ?>
                    <div>-------------------------------------------------</div>
                </div>
            <?php endif; ?>
            <?php /*▲▲▲ここまで小計出力部▲▲▲*/ ?>
            <?php /*▼▼▼店舗単位出力の場合の固定部▼▼▼*/ ?>
            <?php if ($meisaiFormData['hidOutputUnitKubun'] === "1"): ?>
                <div class="mail-samples-fix">
                    <div>●【店舗CD】：【店舗名称】</div>
                    <div>月度累計</div>
                    <div>&nbsp;&nbsp;純売上(税抜)：9,999,999</div>
                    <div>&nbsp;&nbsp;客数：9,999,999</div>
                    <div>&nbsp;&nbsp;客単価：9,999,999</div>
                    <div>&nbsp;&nbsp;予算比：9,999,999</div>
                    <div>&nbsp;&nbsp;月度期間の予算比</div>
                </div>
            <?php endif; ?>
            <?php /*▲▲▲ここまで店舗単位出力の場合の固定部▲▲▲*/ ?>
            <?php /*▼▼▼パターン設定内容出力部▼▼▼*/ ?>
            <div id="pattern-setting-area">
                <?php for ($i = 0; $i < $meisaiFormData['meisaiCount']; $i++): ?>
                    <div>
                        <?php if ($meisaiFormData['hidItemType_' . $i] === "2"): ?>
                            <?php /*複数行文字列*/ ?>
                            【<?= $meisaiFormData['itemName_' . $i] ?>】
                        <?php elseif ($meisaiFormData['hidItemType_' . $i] === "3"): ?>
                            <?php /*固定文字列*/ ?>
                            <?= ($meisaiFormData['outputItemName_' . $i] ?: '<br>') ?>
                        <?php else: ?>
                            <?php /*その他*/ ?>
                            <?= $meisaiFormData['outputItemName_' . $i] ?
                                $meisaiFormData['outputItemName_' . $i] . '：【' . $meisaiFormData['itemName_' . $i] . '】' . $meisaiFormData['suffix_' . $i] :
                                '【' . $meisaiFormData['itemName_' . $i] . '】' . $meisaiFormData['suffix_' . $i]
                            ?>
                        <?php endif; ?>
                    </div>
                <?php endfor; ?>
            </div>
            <div id="ranking-area">
                <?php if ($meisaiFormData['salesRanking_1day'] === "1" || $meisaiFormData['salesRanking_total'] === "1"): ?>
                    <div>====================================</div>
                    <?php if ($meisaiFormData['salesRanking_1day'] === "1"): ?>
                        <div><br>
                            【ランキング出力(単日売上金額順)】
                        </div>
                    <?php endif; ?>
                    <?php if ($meisaiFormData['salesRanking_total'] === "1"): ?>
                        <div><br>
                            【ランキング出力(累計売上金額順)】
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <?php /*▲▲▲ここまでパターン設定内容出力部▲▲▲*/ ?>
            <?php /*▼▼▼店舗単位出力の場合の固定部▼▼▼*/ ?>
            <div class="mail-samples-fix">
                ====================================<br>
                ※99:99時点の内容となります。通信環境やデータ取込有無によりデータが<br>反映されていない場合があります。
            </div>
            <div class="mail-samples-endFix">
                ご利用ありがとうございました<br>
                *************************************<br>
                ** お問い合わせにつきましては、<br>
                ** 株式会社アスピット<br>
                ** aspit.ml@f-aspit.com　までお問い合わせ下さい<br>
                *************************************
            </div>
            <?php /*▲▲▲ここまで店舗単位出力の場合の固定部▲▲▲*/ ?>
        </div>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerMailSamples" value="<?= h($resultCode) ?>"/>
