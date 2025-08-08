<?php
//インポート
use App\Common\Enum\ExtJsLib;
use App\Common\Enum\Food\FcMode;
use App\Controller\Food\Master\Tmf431Controller;
use App\View\AspitFoodView;

/**
 * 「食材変更履歴（企業食材マスタ）」画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 *                                       ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var string        $module
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isPopup
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * @var bool          $isChoai
 *                                       ・コントローラーで設定したView変数
 * @var array         $kigyoShokuzaiData
 * @var int           $historyCount      履歴件数
 * @var int           $currentCount      (初期)表示件数
 * @var string        $historyTableWidth 履歴テーブルの幅
 * @var array         $columnInfoList    履歴テーブルの列情報リスト
 * @var array         $historyDataList   履歴データリスト
 * @var array         $changedDataList   変更情報リスト
 *
 * @version Rev 19.1.17  No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 新規作成 by 吉村
 * @version Rev 25.8.7  V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324） by 藤原
 */

$maxLevel = array_reduce($columnInfoList, function (int $carry, array $item) {
    if ($carry < $item['level']) {
        $carry = $item['level'];
    }
    return $carry;
}, 0);

$fixedCols = array_reduce($columnInfoList, function (int $carry, array $item) {
    switch ($item['level1Name']) {
        case '管理項目':
        case '食材基本情報':
            $carry++;
            break;
    }
    return $carry;
}, 0);

$columnInfoLevel1List = array_reduce($columnInfoList, function (array $carry, array $item) {
    $key = $item['level1Name'];
    if (!array_key_exists($key, $carry)) {
        $carry[$key] = [
            'name'  => $item['level1Name'],
            'col'   => 1,
            'row'   => 1,
            'class' => '',
        ];
    } else {
        $carry[$key]['col'] += 1;
    }
    return $carry;
}, []);

if ($maxLevel >= 2) {
    $columnInfoLevel2List = array_reduce($columnInfoList, function (array $carry, array $item) use ($maxLevel) {
        if ($item['level'] >= 2) {
            $key = $item['level1Name'] . '_' . $item['level2Name'];
            if (!array_key_exists($key, $carry)) {
                if ($item['level'] > 2) {
                    $row = 1;
                } else {
                    $row = $maxLevel - 1;
                }
                $carry[$key] = [
                    'name'  => $item['level2Name'],
                    'col'   => 1,
                    'row'   => $row,
                    'class' => $item['class'],
                ];
            } else {
                $carry[$key]['col'] += 1;
            }
        }
        return $carry;
    }, []);
} else {
    $columnInfoLevel2List = [];
}
if ($maxLevel >= 3) {
    $columnInfoLevel3List = array_reduce($columnInfoList, function (array $carry, array $item) use ($maxLevel) {
        if ($item['level'] >= 3) {
            $key = $item['level1Name'] . '_' . $item['level2Name'] . '_' . $item['level3Name'];
            if (!array_key_exists($key, $carry)) {
                if ($item['level'] > 3) {
                    $row = 1;
                } else {
                    $row = $maxLevel - 2;
                }
                $carry[$key] = [
                    'name'  => $item['level3Name'],
                    'col'   => 1,
                    'row'   => $row,
                    'class' => $item['class'],
                ];
            } else {
                $carry[$key]['col'] += 1;
            }
        }
        return $carry;
    }, []);
} else {
    $columnInfoLevel3List = [];
}

//テーブルの縦横固定が必要なため、fixed_midashi.jsを利用
$this->addExtJsLib(ExtJsLib::FIXED_MIDASHI);
$fixedHead = 'rows: ' . $maxLevel . '; cols: ' . $fixedCols . '; body-header-id:commandContainer; box-shadow:0 0 0 0;';
?>
<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div>
    <div class="title-main"><?= h($mainTitle); ?></div>
    <div class="title-sub"><?= lfToBr(h($subTitle)); ?></div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="resultContainer">
    <table id="shokuzaiTable" class="detail-table">
        <thead>
        <tr>
            <?php if ($fcmode === FcMode::SVR): ?>
                <td>企業コード</td>
                <td>企業名称</td>
            <?php endif; ?>
            <td>企業食材コード</td>
            <td>企業食材名称</td>
            <td>履歴件数</td>
        </tr>
        </thead>
        <tbody>
        <tr>
            <?php if ($fcmode === FcMode::SVR): ?>
                <td class="table-cell-center"><?= h($kigyoShokuzaiData['kigyoCode']); ?></td>
                <td class="table-cell-center"><?= h($kigyoShokuzaiData['kigyoName']); ?></td>
            <?php endif; ?>
            <td class="table-cell-center"><?= h($kigyoShokuzaiData['kigyoShokuzaiCode']); ?></td>
            <td class="table-cell-left"><?= h($kigyoShokuzaiData['kigyoShokuzaiName']); ?></td>
            <td class="table-cell-center">
                <?= h($historyCount); ?>件
                <?php if ($currentCount < $historyCount): ?>
                    <div id="actionShowAll" class="text-button request-action-button">全件表示</div>
                <?php endif; ?>
            </td>
        </tr>
        </tbody>
    </table>

    <div class="color-legend">
        <div class="color-legend-cell changed"></div>
        ：変更時に内容が変わった項目
        <div class="color-legend-cell current"></div>
        ：現在の設定内容
        <span class="current-count">表示件数：<?= h($currentCount); ?>件</span>
    </div>

    <div id="historyTableContainer">
        <!--suppress HtmlUnknownAttribute : ヘッダ固定の為 -->
        <table class="detail-table" style="width: <?= $historyTableWidth; ?>;" _fixedhead="<?= $fixedHead; ?>">
            <thead>
            <tr>
                <?php foreach ($columnInfoLevel1List as $columnInfoLevel1): ?>
                    <td colspan="<?= h($columnInfoLevel1['col']); ?>"
                        rowspan="<?= h($columnInfoLevel1['row']); ?>"
                        class="<?= h($columnInfoLevel1['class']); ?>">
                        <?= lfToBr(h($columnInfoLevel1['name'])); ?>
                    </td>
                <?php endforeach; ?>
            </tr>
            <?php if ($columnInfoLevel2List): ?>
                <tr>
                    <?php foreach ($columnInfoLevel2List as $columnInfoLevel2): ?>
                        <td colspan="<?= h($columnInfoLevel2['col']); ?>"
                            rowspan="<?= h($columnInfoLevel2['row']); ?>"
                            class="<?= h($columnInfoLevel2['class']); ?>">
                            <?= lfToBr(h($columnInfoLevel2['name'])); ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endif; ?>
            <?php if ($columnInfoLevel3List): ?>
                <tr>
                    <?php foreach ($columnInfoLevel3List as $columnInfoLevel3): ?>
                        <td colspan="<?= h($columnInfoLevel3['col']); ?>"
                            rowspan="<?= h($columnInfoLevel3['row']); ?>"
                            class="<?= h($columnInfoLevel3['class']); ?>">
                            <?= lfToBr(h($columnInfoLevel3['name'])); ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endif; ?>
            </thead>
            <tbody>
            <?php
            $displayCount = 0;
            ?>
            <?php foreach ($historyDataList as $idx => $historyData): ?>
                <?php
                $historyData = $historyDataList[$idx];
                $changedData = $changedDataList[$idx];
                $trClass = ($displayCount < 10) ? '' : 'display-none';
                $displayCount++;
                ?>
                <tr class="<?= $trClass ?>">
                    <?php foreach ($columnInfoList as $columnInfo): ?>
                        <?php
                        $key = $columnInfo['key'];
                        ?>
                        <?php if (array_key_exists($key, $historyData)): ?>
                            <td class="table-cell-<?= $columnInfo['align']; ?> <?= $changedData[$key]; ?>">
                                <?= Tmf431Controller::formatValue($historyData[$key], $columnInfo['class']); ?>
                            </td>
                        <?php else: ?>
                            <td class=""></td>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="color-legend">
        <div class="color-legend-cell changed"></div>
        ：変更時に内容が変わった項目
        <div class="color-legend-cell current"></div>
        ：現在の設定内容
        <span class="current-count">表示件数：<?= h($currentCount); ?>件</span>
    </div>
</div>
