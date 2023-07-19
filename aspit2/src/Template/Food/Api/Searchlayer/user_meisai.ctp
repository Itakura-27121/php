<?php
//インポート
use App\Common\Enum\UserType;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「ユーザ」検索レイヤ の明細部
 *
 * ・Viewクラス
 * @var AspitFoodView $this 本当はAjaxViewだがAspitFoodHelper＆AspitPaginatorHelperをloadしているので。
 *                          ・コントローラーで設定したView変数
 * @var mixed[]       $requestData
 * @var PagingItem    $pagingData
 * @var string[]      $currentSelected
 *
 * @version  Rev 18.12.25 No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 新規作成 by 吉村
 * @version  Rev 23.7.11  V2A9-98食の安心情報サービス　リニューアル 仕入先対応 by 徳永
 */
$this->loadHelper('AspitFood');
$this->loadHelper('AspitPaginator');
$formUrl = $this->Url->build(['controller' => 'searchlayer', 'action' => 'loadLayerMeisai', 'prefix' => 'food/api', '_base' => false]);
$aspitSession = $this->getAspitSession();

switch ($this->getAspitSession()->workUserType()) {
    case UserType::HONBU:
        $showBelongName = true;
        $nameLabel = '本部・店舗名';

        break;
    case UserType::SHIIRE:
        $showBelongName = true;
        $nameLabel = '営業所名';

        break;
    default:
        $showBelongName = false;
        $nameLabel = '';
        break;
}

?>
<?php if ($pagingData->total > 0): ?>
    <?= $this->Form->create(NULL, ['id' => 'searchUser_meisaiForm', 'type' => 'post', 'url' => $formUrl]); ?>
    <div id="searchUser_paginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->createMini($pagingData, 'searchUser_meisai_'); ?>
    </div>
    <table class="search-layer-detail-table search-layer-detail-table-single">
        <thead>
        <tr>
            <td>ユーザID</td>
            <?php if ($showBelongName): ?>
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
            $belongName = $row['所属名称'];
            $recordText = $belongName . ($userName === '' ? '' : '（' . $userName . '）');
            ?>
            <tr>
                <td class="table-cell-right">
                    <span class="link-text"><?= h($userId) ?></span>
                    <input type="hidden" class="record-value" value="<?= h($userId); ?>">
                    <input type="hidden" class="record-text" value="<?= h($recordText); ?>">
                </td>
                <?php if ($showBelongName): ?>
                    <td class="table-cell-left">
                        <span class="link-text"><?= h($belongName) ?></span>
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
