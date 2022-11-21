<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「日報内訳・明細入力(POS非連動)」の明細画面の小口明細の部分のCTPファイル。load_meisai.ctpからincludeされる。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・include元と共通の変数
 * @var string        $categoryId
 * @var array         $categoryData
 * @var array         $kamokuList
 * @var boolean       $koguchiFixed
 *
 * @version  Rev 22.10.12 V2A9-306 売上日報入力の機能追加 新規作成 by 吉村
 */
?>
<table class="detail-table table-category table-koguchi <?= $this->isTablet() ? 'tablet' : '' ?>"
       data-category-id="<?= $categoryId ?>"
       data-meisai-kubun="1">
    <thead>
    <tr>
        <td class="main-data">
            <?= $categoryData[0]['カテゴリ名称'] ?>
            <?php if (!$koguchiFixed): ?>
                <div class="request-action-button text-button action-add-koguchi-denpyo" data-index="0" data-kamoku-count="<?= count($kamokuList) ?>">
                    伝票追加
                </div>
            <?php endif; ?>
        </td>
        <td class="remarks">品目</td>
        <td class="delete-row">行削除</td>
    </tr>
    </thead>
    <tbody>
    <?php
    $koguchiDenpyoList = $categoryData[0]['小口伝票'];
    ?>
    <?php foreach ($koguchiDenpyoList as $denpyoNo => $koguchiDenpyo): ?>
        <?php
        $denpyoHeader = $koguchiDenpyo[0];
        ?>
        <tr class="koguchi-denpyo-row koguchi-denpyo-<?= h($denpyoNo) ?>"
            data-selector="koguchi-denpyo-<?= h($denpyoNo) ?>" data-is-add="0">
            <td colspan="3" class="table-cell-left">
                <?php if ($koguchiFixed || $denpyoHeader['確定ﾌﾗｸﾞ'] == 1): ?>
                    <span class="koguchi-buy-from"><?= h($denpyoHeader['購入先名']) ?></span>
                    <span class="label-denpyo-no">（伝票番号：<?= h($denpyoNo) ?>）</span>
                <?php else: ?>
                    <input type="hidden" name="denpyoNo[]" value="<?= h($denpyoNo) ?>"/>
                    <?= $this->AspitFood->text('koguchiBuyFrom_' . $denpyoNo, 100,
                        ['val' => h($denpyoHeader['購入先名']), 'class' => 'koguchiBuyFrom']); ?>
                    <span class="label-denpyo-no">（伝票番号：<?= h($denpyoNo) ?>）</span>
                    <div class="request-action-button text-button action-add-koguchi-meisai"
                         data-denpyo-index="<?= h($denpyoNo) ?>" data-is-add="false">
                        明細追加
                    </div>
                <?php endif; ?>
            </td>
        </tr>
        <?php foreach ($koguchiDenpyo as $denpyoMeisai): ?>
            <?php
            $rowNumber = $denpyoMeisai['行番号'];
            ?>
            <?php if ($rowNumber > 0): ?>
                <tr class="koguchi-denpyo-<?= h($denpyoNo) ?>">
                    <td class="main-data">
                        <?php if ($koguchiFixed || $denpyoHeader['確定ﾌﾗｸﾞ'] == 1): ?>
                            <div class="flexbox-space-between">
                                <span><?= h($kamokuList[$denpyoMeisai['科目CD']]) ?></span>
                                <div>
                                    <span class="meisai-count-container">
                                        <?= h(number_format($denpyoMeisai['数量'])) ?>
                                        件
                                        <input type="hidden" value="<?= h($denpyoMeisai['数量']) ?>" class="koguchiAmount" disabled/>
                                    </span>
                                    <span class="meisai-price-container">
                                        <?= h(number_format($denpyoMeisai['金額'])) ?>
                                        円
                                        <input type="hidden" value="<?= h($denpyoMeisai['金額']) ?>" class="koguchiPrice" disabled/>
                                    </span>
                                </div>
                            </div>
                        <?php else: ?>
                            <input type="hidden" name="koguchiIndex_<?= $denpyoNo ?>[]" value="<?= h($rowNumber) ?>"/>
                            <div class="flexbox-space-between">
                                <?= $this->AspitFood->select('koguchiKamoku_' . $denpyoNo . '_' . $rowNumber, $kamokuList,
                                    ['val' => $denpyoMeisai['科目CD'], 'class' => 'koguchiKamoku']); ?>
                                <div>
                                    <span class="meisai-count-container">
                                        <?php
                                        $koguchiAmountLabel = 'koguchiAmountText_' . $denpyoNo . '_' . $rowNumber;
                                        $koguchiAmountField = 'koguchiAmount_' . $denpyoNo . '_' . $rowNumber;
                                        ?>
                                        <?php if ($this->isTablet()): ?>
                                            <div id="<?= $koguchiAmountLabel ?>"
                                                 class="number-text koguchi-amount-text"><?= number_format($denpyoMeisai['数量']) ?></div>
                                            <input type="hidden" id="<?= $koguchiAmountField ?>" name="<?= $koguchiAmountField ?>"
                                                   value="<?= h($denpyoMeisai['数量']) ?>" class="koguchiAmount koguchi-amount-hidden"
                                                   data-hidden="<?= $koguchiAmountLabel ?>"/>
                                        <?php else: ?>
                                            <?= $this->AspitFood->text($koguchiAmountField, 6,
                                                ['val' => number_format($denpyoMeisai['数量']), 'class' => 'koguchiAmount numeric-9']); ?>
                                        <?php endif; ?>
                                    </span>
                                    <span class="meisai-price-container">
                                        <?php
                                        $koguchiPriceLabel = 'koguchiPriceText_' . $denpyoNo . '_' . $rowNumber;
                                        $koguchiPriceField = 'koguchiPrice_' . $denpyoNo . '_' . $rowNumber;
                                        ?>
                                        <?php if ($this->isTablet()): ?>
                                            <div id="<?= $koguchiPriceLabel ?>"
                                                 class="number-text koguchi-price-text"><?= number_format($denpyoMeisai['金額']) ?></div>
                                            <input type="hidden" id="<?= $koguchiPriceField ?>" name="<?= $koguchiPriceField ?>"
                                                   value="<?= h($denpyoMeisai['金額']) ?>" class="koguchiPrice koguchi-price-hidden"
                                                   data-hidden="<?= $koguchiPriceLabel ?>"/>
                                        <?php else: ?>
                                            <?= $this->AspitFood->text($koguchiPriceField, 8,
                                                ['val' => number_format($denpyoMeisai['金額']), 'class' => 'koguchiPrice numeric-10']); ?>
                                        <?php endif; ?>
                                        円
                                    </span>
                                </div>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td class="remarks">
                        <?php if ($koguchiFixed || $denpyoHeader['確定ﾌﾗｸﾞ'] == 1): ?>
                            <?= h($denpyoMeisai['品目']) ?>
                        <?php else: ?>
                            <?= $this->AspitFood->text('koguchiItem_' . $denpyoNo . '_' . $rowNumber, 100,
                                ['val' => $denpyoMeisai['品目'], 'class' => 'koguchiItem']); ?>
                        <?php endif; ?>
                    </td>
                    <td class="delete-row">
                        <?php if ($koguchiFixed || $denpyoHeader['確定ﾌﾗｸﾞ'] == 1): ?>
                        <?php else: ?>
                            <div class="request-action-button text-button action-delete-row">
                                行削除
                            </div>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
    <tr>
        <td colspan="3">
            <div class="flexbox-space-between total-data">
                <div></div>
                <div>
                    <span class="meisai-count-container">
                        合計 <span class="total-amount">0</span> 件
                    </span>
                    <span class="meisai-price-container">
                        <span class="total-price">0</span> 円
                    </span>
                </div>
            </div>
        </td>
    </tr>
    </tfoot>
</table>
