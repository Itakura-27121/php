<?php
//インポート
use App\View\AspitFoodView;

/**
 * Viewクラス
 * @var AspitFoodView $this
 * コントローラーで設定したView変数
 * @var mixed[]       $tenpoCheckInfo
 * @var string        $minYear
 * @var string        $maxYear
 * @var string        $defaultYear
 * @var string        $defaultMonth
 * @var string        $kigyoCode
 * @var string        $baseGetsudo
 * @var string        $resultCodeView04
 * @version  18.2.15  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 * @version  18.11.16 No.17_088 勤怠大改修PJ_2次 ページ機能追加 by 岩武
 * @version  19.1.11  No.17_089 勤怠大改修PJ_3次 明細背景色変更 by 岩武
 */
?>
<div id="view04LayerContainer">
    <div class="flexbox-space-between">
        <div class="title-main">店舗確認</div>
        <div>
            <div id="actionCloseLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="view04MessageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="view04MessageText" class="notice-message"></span>
        </div>
    </div>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'tenpoCheckForm', 'type' => 'post']); ?>
    <div id="view04Meisai">
        <input type="hidden" name="hidKigyoCode" id="hidKigyoCode" value="<?= h($kigyoCode) ?>"/>
        <input type="hidden" name="hidBaseGetsudo" id="hidBaseGetsudo" value="<?= h($baseGetsudo) ?>"/>
        <input type="hidden" name="hidCheckKubun" id="hidCheckKubun" value=""/>
        <input type="hidden" name="hidSelectedRow" id="hidSelectedRow" value=""/>
        <div id="view04MessageContainer1" class="line-space display-none">
            <span id="view04MessageText1">※確認後は勤怠入力できなくなります</span>
        </div>
        <?php if ($tenpoCheckInfo[0]['勤怠確認ｴﾗｰﾌﾗｸﾞ'] === '1'): ?>
            <div id="view04MessageContainer2" class="line-space display-none">
                <span id="view04MessageText2">※エラーデータがある店舗の確認はできません</span>
            </div>
        <?php endif; ?>
        <table id="tenpoCheckTable">
            <?php foreach ($tenpoCheckInfo as $key => $row): ?>
                <tr>
                    <?php if ($row['店舗数'] > 0): ?>
                        <td class="header-item-name base-color" rowspan="<?= $row['店舗数'] ?>"><label>対象店舗</label></td>
                    <?php endif; ?>
                    <td class="value-tenpoName">
                        <span><?= h($row['店舗名称']) ?></span>
                        <input type="hidden" name="hidTenpoCode_<?= $key ?>" id="hidTenpoCode_<?= $key ?>"
                               value="<?= h($row['店舗CD']) ?>"/>
                    </td>
                    <td class="value-getsudo">
                        <?php if ($row['月度'] === ""): ?>
                            <?= $this->AspitFood->numberselect('getsudoYear_' . $key, range($minYear, $maxYear), ['id' => 'getsudoYear_' . $key, 'val' => h($defaultYear)]); ?>年
                            <?= $this->AspitFood->numberselect('getsudoMonth_' . $key, range(1, 12), ['id' => 'getsudoMonth_' . $key, 'val' => h($defaultMonth)]); ?>月度
                        <?php else: ?>
                            <span>
                                <?= h(substr($row['月度'], 0, 4)) ?>年
                                <?= h(ltrim(substr($row['月度'], 5, 2), 0)) ?>月度
                                <input type="hidden" name="hidGetsudo_<?= $key ?>" id="hidGetsudo_<?= $key ?>"
                                       value="<?= h($row['月度']) ?>"/>
                            </span>
                        <?php endif; ?>
                    </td>
                    <?php if ($row['勤怠確認区分'] === "2"): ?>
                        <td class="value-shainCheck">
                            <?php if ($row['確認日時表示ﾌﾗｸﾞ'] === "1"): ?>
                                <span class="value-confirmed">確認済</span>
                            <?php else: ?>
                                <div class="flexbox-center">
                                    <div id="<?= $key ?>" class="text-button command-button shainCheck-button">社員確認
                                    </div>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="value-paCheck">
                            <?php if ($row['確認日時PA表示ﾌﾗｸﾞ'] === "1"): ?>
                                <span class="value-confirmed">確認済</span>
                            <?php else: ?>
                                <div class="flexbox-center">
                                    <div id="<?= $key ?>" class="text-button command-button paCheck-button">PA確認</div>
                                </div>
                            <?php endif; ?>
                        </td>
                    <?php else: ?>
                        <td class="value-employeeCheck" colspan="2">
                            <div class="flexbox-center">
                                <div id="<?= $key ?>" class="text-button command-button tenpoCheck-button">確　認</div>
                            </div>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
    <?= $this->AspitFood->formEnd(); ?>
    <input type="hidden" id="resultCodeView04" value="<?= h($resultCodeView04) ?>"/>
</div>
