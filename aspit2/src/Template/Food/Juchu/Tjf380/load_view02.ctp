<?php

/**
 * ・Viewクラス
 * @var \App\View\AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var string                  $resultMessage
 * @var string                  $currentDateTime
 * @var mixed[][][]             $hacchuShimeDataList
 * @var string                  $resultCode
 */

use App\Common\Enum\UserType;

?>

<?php if ($resultMessage === ''): ?>
    <?= $this->Form->create(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="detailArea">
        <div class="flexbox-flex-start" id="currentTimeContainer">
            <span id="currentTime"><?= h($currentDateTime) ?></span>　現在
        </div>
        <table id="detailTableTJF380">
            <thead>
            <tr>
                <td>締時間</td>
                <?php foreach ($hacchuShimeDataList[0] as $hacchuShimeData): ?>
                    <td><?= h($hacchuShimeData['時間']) ?></td>
                <?php endforeach; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($hacchuShimeDataList as $hacchuShimeDetailDataList): ?>
                <tr>
                    <td><?= h($hacchuShimeDetailDataList[0]['発注締日']) ?></td>
                    <?php foreach ($hacchuShimeDetailDataList as $hacchuShimeDetailData): ?>
                        <td>
                            <?php if ($hacchuShimeDetailData['締処理ステータス'] === '処理中'): ?>
                                <span class="link-to-tjf390-processing">
                                    処理中
                                    <input type="hidden" class="hacchuDate" value="<?= h($hacchuShimeDetailData['発注締日']) ?>">
                                    <input type="hidden" class="shimeTime" value="<?= h($hacchuShimeDetailData['時間']) ?>">
                                    <input type="hidden" class="shimeStatus" value="<?= h($hacchuShimeDetailData['締処理フラグ']) ?>">
                                </span>
                            <?php elseif ($hacchuShimeDetailData['締処理ステータス'] === '済'): ?>
                                <span class="link-to-tjf390-processed">
                                    済
                                    <input type="hidden" class="hacchuDate" value="<?= h($hacchuShimeDetailData['発注締日']) ?>">
                                    <input type="hidden" class="shimeTime" value="<?= h($hacchuShimeDetailData['時間']) ?>">
                                    <input type="hidden" class="shimeStatus" value="<?= h($hacchuShimeDetailData['締処理フラグ']) ?>">
                                </span>
                            <?php else: ?>
                                <?= h($hacchuShimeDetailData['締処理ステータス']) ?>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td>処理時間(s)</td>
                    <?php foreach ($hacchuShimeDetailDataList as $hacchuShimeDetailData): ?>
                        <td>
                            <?php if ($hacchuShimeDetailData['締処理ステータス'] !== '処理中'): ?>
                                <?= h($hacchuShimeDetailData['経過時間']) ?>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td>伝票枚数</td>
                    <?php foreach ($hacchuShimeDetailDataList as $hacchuShimeDetailData): ?>
                        <td>
                            <?php if ($hacchuShimeDetailData['締処理ステータス'] !== '処理中'): ?>
                                <?= h($hacchuShimeDetailData['伝票枚数']) ?>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td>発行行数</td>
                    <?php foreach ($hacchuShimeDetailDataList as $hacchuShimeDetailData): ?>
                        <td>
                            <?php if ($hacchuShimeDetailData['締処理ステータス'] !== '処理中'): ?>
                                <?= h($hacchuShimeDetailData['発行行数']) ?>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= $this->Form->end(); ?>
    <?= $this->Form->create(null, ['id' => 'tjf390Form', 'target' => 'TJF390', 'url' => '/food/juchu/tjf390/index']); ?>
    <input type="hidden" name="workUserType" value="<?= UserType::ASPIT ?>">
    <input type="hidden" name="hacchuDate" id="hacchuDate" value="">
    <input type="hidden" name="shimeTime" id="shimeTime" value="">
    <input type="hidden" name="shimeStatus" id="shimeStatus" value="">
    <?= $this->Form->end(); ?>
<?php else: ?>
    <div id="resultInfoArea">
        <div class="flexbox-center">
            <span class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
        </div>
    </div>
<?php endif; ?>
<input type="hidden" id="resultCode" value="<?= h($resultCode) ?>"/>