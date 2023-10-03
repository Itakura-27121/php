<?php
//インポート
use App\View\AspitFoodView;

/**
 * 食の安心用の「JICFSカテゴリ」検索レイヤの検索条件画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var array         $requestData
 * @var array         $breadcrumbList
 * @var array         $listData
 * @var int           $resultCode
 * @var string        $resultMessage
 * @version  Rev 23.9.11  V2A9-98 食の安心情報サービス　リニューアル（s-1162） by 吉村
 */
$single = $requestData['single'];
$level = (int)$requestData['level'];
switch ($level) {
    case 1:
        $headName = '大分類';
        $nextName = '中分類へ';
        break;
    case 2:
        $headName = '中分類';
        $nextName = '小分類へ';
        break;
    case 3:
        $headName = '小分類';
        $nextName = '細分類へ';
        break;
    default:
        $headName = '細分類';
        $nextName = '';
        break;
}
?>
<div class="layer-search">
    <div class="flexbox-flex-end">
        <div>
            <div class="layer-closer-3 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="layer-title-container flexbox-flex-start">
        <div class="title-main">JICFSカテゴリ選択</div>
    </div>
    <div id="searchSfJicfs_breadcrumbList">
        <?php if ($level === 1): ?>
            トップ
        <?php else: ?>
            <span class="link-text" data-level="1" data-code1="" data-code2="" data-code3="">トップ</span>
        <?php endif; ?>
        <?php if ($level === 2): ?>
            > <?= h($breadcrumbList['name1']) ?>
        <?php elseif ($level > 2): ?>
            > <span class="link-text" data-level="2" data-code1="<?= h($breadcrumbList['code1']) ?>" data-code2=""
                    data-code3=""><?= h($breadcrumbList['name1']) ?></span>
        <?php endif; ?>
        <?php if ($level === 3): ?>
            > <?= h($breadcrumbList['name2']) ?>
        <?php elseif ($level > 3): ?>
            > <span class="link-text" data-level="3" data-code1="<?= h($breadcrumbList['code1']) ?>" data-code2="<?= h($breadcrumbList['code2']) ?>"
                    data-code3=""><?= h($breadcrumbList['name2']) ?></span>
        <?php endif; ?>
        <?php if ($level === 4): ?>
            > <?= h($breadcrumbList['name3']) ?>
        <?php endif; ?>
    </div>
    <?php if ($resultMessage): ?>
        <div id="searchSfJicfs_messageContainer">
            <div class="flexbox-center">
                <span id="searchSfJicfs_messageText" class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
            </div>
        </div>
    <?php endif; ?>
    <?php if ($listData): ?>
        <table id="searchSfJicfs_searchLayerDetailTable" class="search-layer-detail-table">
            <thead>
            <tr>
                <?php if (!$single): ?>
                    <td></td>
                <?php endif; ?>
                <td><?= $headName ?></td>
                <?php if ($nextName): ?>
                    <td></td>
                <?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($listData as $row): ?>
                <tr>
                    <?php if (!$single): ?>
                        <td class="table-cell-center checkbox">
                            <input type="checkbox" class="checkbox" title="選択" data-code="<?= h($row['コード']) ?>"
                                   data-name="<?= h($row['パス名']) ?>"/>
                        </td>
                    <?php endif; ?>
                    <td class="table-cell-left">
                        <?php if ($single && $level === 4): ?>
                            <span class="link-text" data-code="<?= h($row['コード']) ?>"
                                  data-name="<?= h($row['パス名']) ?>"><?= h($row['名称']) ?></span>
                        <?php else: ?>
                            <span><?= h($row['名称']) ?></span>
                        <?php endif; ?>
                    </td>
                    <?php if ($nextName): ?>
                        <td class="extract">
                            <div class="text-button extract" data-level="<?= $level + 1 ?>" data-code1="<?= h($row['code1']) ?>"
                                 data-code2="<?= h($row['code2']) ?>" data-code3="<?= h($row['code3']) ?>"><?= h($nextName) ?></div>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
