<?php
//インポート
use App\Common\Enum\UserType;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「ユーザ」検索レイヤ(他社検索) の明細部
 *
 * ・Viewクラス
 * @var AspitFoodView $this 本当はAjaxViewだがAspitFoodHelper＆AspitPaginatorHelperをloadしているので。
 *                          ・コントローラーで設定したView変数
 * @var array[]       $requestData
 * @var PagingItem    $pagingData
 * @var string[]      $currentSelected
 *
 * @version  Rev 23.7.11  V2A9-98食の安心情報サービス　リニューアル 仕入先対応 by 徳永
 * @version  Rev 25.3.10  V2A9-1156 食の安心情報サービス機能拡張の件 (s-1371) by 伊藤
 */
$this->loadHelper('AspitFood');
$this->loadHelper('AspitPaginator');
$formUrl = $this->Url->build(['controller' => 'searchlayer', 'action' => 'loadLayerMeisai', 'prefix' => 'food/api', '_base' => false]);
$workUserType = $this->getAspitSession()->workUserType();

switch ($workUserType) {
    case UserType::MAKER:
        $showName = true;
        $nameLabel = '仕入先名';

        break;
    case UserType::SHIIRE:
        $showName = true;
        $nameLabel = '企業名';
        break;
    default:
        $showName = false;
        $nameLabel = '';
        break;
}

?>
<?php if ($pagingData->total > 0): ?>
    <?= $this->Form->create(NULL, ['id' => 'searchOtherUser_meisaiForm', 'type' => 'post', 'url' => $formUrl]); ?>
    <div id="searchOtherUser_paginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->createMini($pagingData, 'searchOtherUser_meisai_'); ?>
    </div>
    <table class="search-layer-detail-table search-layer-detail-table-single">
        <thead>
        <tr>
            <td>ユーザID</td>
            <?php if ($showName): ?>
                <td><?= $nameLabel ?></td>
            <?php endif; ?>
            <td>ユーザ名</td>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($pagingData->data as $key => $row): ?>
            <?php
            $userId = $row['ﾕｰｻﾞID'];
            $userName = trim($row['ﾕｰｻﾞ名']);
            $comCode = $row['企業CD'];
            $comName = $row['所属名称'];
            $recordText = $comName . ($userName === '' ? '' : '（' . $userName . '）');
            ?>
            <tr>
                <td class="table-cell-right">
                    <span class="link-text"><?= h($userId) ?></span>
                    <input type="hidden" class="record-value" value="<?= h($userId); ?>">
                    <input type="hidden" class="record-text" value="<?= h($recordText); ?>">
                    <input type="hidden" class="record-code" value="<?= h($comCode); ?>">
                </td>
                <?php if ($showName): ?>
                    <td class="table-cell-left">
                        <span class="link-text"><?= h($comName) ?></span>
                    </td>
                <?php endif; ?>
                <td class="table-cell-left table-cell-search-user-name">
                    <span class="link-text"><?= h($userName) ?></span>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php foreach ($requestData as $name => $value): ?>
        <?php if ($name != 'page' && $name != 'limit'): ?>
            <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
        <?php endif; ?>
    <?php endforeach; ?>
    <?= $this->Form->end(); ?>
<?php endif; ?>
