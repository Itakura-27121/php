<?php
/**
 * Aspit
 *
 * @noinspection SpellCheckingInspection 発注入力ではASP互換の名前を使っているためスペルチェックしない
 */
declare(strict_types=1);

//インポート
use App\View\AspitFoodView;

/**
 * 「発注入力」の使用日選択レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[]       $meisaiFormData
 * @var mixed[]       $useDateList
 * @var mixed[]       $useDateExistList
 * @var DateTime      $nouhinDate
 * @var DateTime      $settingDate
 * @var string        $useDateUseKubun
 * @var string        $resultMessage
 * @version Rev 18.5.15  No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
?>
<div id="view04LayerContainer">
    <div class="flexbox-space-between">
        <div class="title-main">
            <?php if ($meisaiFormData['shoriMode'] === 'change'): ?>
                使用日選択（変更）
            <?php else: ?>
                使用日選択（追加）
            <?php endif; ?>
        </div>
        <div>
            <div id="actionCloseLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="view03MessageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="view03MessageText" class="notice-message"></span>
        </div>
    </div>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'useDateForm', 'type' => 'post']); ?>

    <?= $this->AspitFood->hidden('shoriMode', ['value' => $meisaiFormData['shoriMode'], 'id' => 'idView04ShoriMode']) ?>
    <?= $this->AspitFood->hidden('createDateTime', ['value' => $meisaiFormData['createDateTime'], 'id' => 'idView04CreateDateTime']) ?>
    <?= $this->AspitFood->hidden('tenpoCode', ['value' => $meisaiFormData['tenpoCode'], 'id' => 'idView04TenpoCode']) ?>
    <?= $this->AspitFood->hidden('bumonCode', ['value' => $meisaiFormData['bumonCode'], 'id' => 'idView04BumonCode']) ?>
    <?= $this->AspitFood->hidden('nouhinDate', ['value' => $meisaiFormData['nouhinDate'], 'id' => 'idView04NouhinDate']) ?>
    <?= $this->AspitFood->hidden('shiteiKamokuCode', ['value' => $meisaiFormData['shiteiKamokuCode'], 'id' => 'idView04ShiteiKamokuCode']) ?>
    <?= $this->AspitFood->hidden('shokuzaiCode', ['value' => $meisaiFormData['shokuzaiCode'], 'id' => 'idView04ShokuzaiCode']) ?>
    <?= $this->AspitFood->hidden('shiiresakiCode', ['value' => $meisaiFormData['shiiresakiCode'], 'id' => 'idView04ShiiresakiCode']) ?>
    <?= $this->AspitFood->hidden('haisouBumonCode', ['value' => $meisaiFormData['haisouBumonCode'], 'id' => 'idView04HaisouBumonCode']) ?>
    <?= $this->AspitFood->hidden('haisouPatternCode', ['value' => $meisaiFormData['haisouPatternCode'], 'id' => 'idView04HaisouPatternCode']) ?>
    <?= $this->AspitFood->hidden('useDate', ['value' => $meisaiFormData['useDate'], 'id' => 'idView04UseDate']) ?>
    <?= $this->AspitFood->hidden('preUseDate', ['value' => $meisaiFormData['preUseDate'], 'id' => 'idView04PreUseDate']) ?>
    <?= $this->AspitFood->hidden('hyojijunSQL', ['value' => $meisaiFormData['hyojijunSQL'], 'id' => 'idView04HyojijunSQL']) ?>
    <?= $this->AspitFood->hidden('resultMessage', ['value' => $resultMessage, 'id' => 'resultMessageUseDateLayer']) ?>

    <table id="useDateSelectTopTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                食材
            </td>
            <td>
                <?= h($meisaiFormData['shokuzaiName']) ?>
                <?= $this->AspitFood->hidden('shokuzaiName', ['value' => $meisaiFormData['shokuzaiName']]) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                納品日
            </td>
            <td>
                <?= h(date_create($meisaiFormData['nouhinDate'])->format('m/d')) ?>
                <?= $this->AspitFood->hidden('nouhinDate', ['value' => $meisaiFormData['nouhinDate']]) ?>
            </td>
        </tr>
    </table>
    <?php if ($resultMessage === ''): ?>
        <div id="useDateSelectTableArea">
            <!--suppress HtmlDeprecatedAttribute --><?php /* alignは削除しても大丈夫と確認出来たら消す */ ?>
            <table id="useDateSelectBottomTable" class="flexbox-center" align="center">
                <tr>
                    <td>日</td>
                    <td>月</td>
                    <td>火</td>
                    <td>水</td>
                    <td>木</td>
                    <td>金</td>
                    <td>土</td>
                </tr>
                <?php for ($loop = 0; $loop < count($useDateList); $loop++): ?>
                    <tr>
                        <?php while ($loop < count($useDateList) && $useDateList[$loop] !== 'return'): ?>
                            <?php if ($useDateList[$loop] === 'empty'): ?>
                                <td class="use-date-cell-empty"></td>
                            <?php else: ?>
                                <td class="use-date-cell
                            <?php if ($useDateList[$loop] == $settingDate): ?>
                            use-date-cell-setting
<?php elseif (in_array($useDateList[$loop]->format('Y/m/d'), $useDateExistList)): ?>
use-date-cell-exist
<?php else: ?>
link-text
<?php endif; ?>"
                                    id="<?= h($useDateList[$loop]->format('Y/m/d')) ?>">
                                    <?php if ($useDateList[$loop] == $nouhinDate || $useDateList[$loop]->format('j') === '1'): ?>
                                        <?= h($useDateList[$loop]->format('n/j')) ?>
                                    <?php else: ?>
                                        <?= h($useDateList[$loop]->format('j')) ?>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                            <?php $loop++; ?>
                        <?php endwhile; ?>
                    </tr>
                <?php endfor; ?>
                <?php if ($useDateUseKubun !== '2'): ?>
                    <tr>
                        <td colspan="7" id="useDateNotSelectCell" class="use-date-cell
                    <?php if ($settingDate === ''): ?>
                            use-date-cell-setting
<?php elseif (in_array('', $useDateExistList)): ?>
use-date-cell-exist
<?php else: ?>
link-text
<?php endif; ?>">
                            指定無し
                        </td>
                    </tr>
                <?php endif; ?>
            </table>
            <div class="flexbox-space-between colorDescriptionArea">
                <div class="flexbox-flex-start">
                    <div>現在設定中の使用日は背景色が</div>
                    <div id="blueBoxSpace"></div>
                    <div>になります</div>
                </div>
            </div>
            <div class="flexbox-space-between colorDescriptionArea">
                <div class="flexbox-flex-start">
                    <div>入力済みデータが存在する場合、背景色が</div>
                    <div id="pinkBoxSpace"></div>
                    <div>になります</div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?= $this->AspitFood->formEnd(); ?>
    <div id="messageContainerUseDateSelectLayer" class="display-none">
        <div class="flexbox-center">
            <span id="messageTextUseDateSelectLayer" class="notice-message"></span>
        </div>
    </div>
    <div id="resultMessageUseDateSelectLayer" class="notice-message"></div>
</div>

