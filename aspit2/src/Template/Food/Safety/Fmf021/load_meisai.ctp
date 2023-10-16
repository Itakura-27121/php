<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「商品情報変更履歴（商品情報登録）」のサンプル明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $masterColumnList
 * @var array         $historyList
 * @var array         $currentData
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */
switch ($requestData['masterIdCode']) {
    case 0:
    case 1:
        $rowspan = 2;
        break;
    default:
        $rowspan = 1;
        break;
}
$categorizedColumnList = array_reduce($masterColumnList, function (array $carry, array $item) {
    $categoryCode = $item['ｶﾃｺﾞﾘｰCD'] ?? '';
    if (!array_key_exists($categoryCode, $carry)) {
        $carry[$categoryCode] = [];
    }
    $carry[$categoryCode][] = $item;
    return $carry;
}, [])
?>
<?php if ($resultCode === CODE_SUCCESSFUL): ?>
    <div>
        <div class="sample-changed"></div>
        ：変更時に内容が変わった項目
        <div class="sample-current"></div>
        ：現在の設定内容
        <span class="show-count">現在の表示件数：<?= count($historyList) ?>件</span>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="changed-date" rowspan="<?= $rowspan ?>">変更日付</td>
                <td class="changed-user" rowspan="<?= $rowspan ?>">変更ユーザ</td>
                <?php foreach ($categorizedColumnList as $key => $list): ?>
                    <?php if ($list[0]['ｶﾃｺﾞﾘｰ名称']): ?>
                        <td colspan="<?= count($list) ?>"><?= h($list[0]['ｶﾃｺﾞﾘｰ名称']) ?></td>
                    <?php else: ?>
                        <?php foreach ($list as $item): ?>
                            <td rowspan="<?= $rowspan ?>"><?= h($item['表示用項目名']) ?></td>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tr>
            <tr>
                <?php foreach ($categorizedColumnList as $key => $list): ?>
                    <?php if ($list[0]['ｶﾃｺﾞﾘｰ名称']): ?>
                        <?php foreach ($list as $item): ?>
                            <td rowspan="<?= $rowspan ?>"><?= h($item['表示用項目名']) ?></td>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tr>
            </thead>
            <tbody>
            <tr class="current">
                <td class="changed-date"><?= h($currentData['更新日付']) ?></td>
                <td class="changed-user"><?= h($currentData['ﾕｰｻﾞID']) ?></td>
                <?php foreach ($categorizedColumnList as $list): ?>
                    <?php foreach ($list as $item): ?>
                        <td class="cell-type-<?= h($item['型区分']) ?>"><?= h($currentData[$item['項目名']]) ?></td>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </tr>
            <?php foreach ($historyList as $key => $history): ?>
                <tr id="historyRow_<?= $key ?>" class="history-row" data-date="<?= $history['変更日付'] ?>" data-user="<?= $history['ﾕｰｻﾞID'] ?>">
                    <td class="changed-date"><?= h($history['変更日付']) ?></td>
                    <td class="changed-user"><?= h($history['ﾕｰｻﾞID']) ?></td>
                    <?php foreach ($categorizedColumnList as $list): ?>
                        <?php foreach ($list as $item): ?>
                            <td id="history_<?= $key ?>_<?= $item['項目連番'] ?>"
                                class="cell-type-<?= h($item['型区分']) ?>"><?= $this->AspitFood->loadingWaitIcon() ?></td>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div>
        <div class="sample-changed"></div>
        ：変更時に内容が変わった項目
        <div class="sample-current"></div>
        ：現在の設定内容
        <span class="show-count">現在の表示件数：<?= count($historyList) ?>件</span>
    </div>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

