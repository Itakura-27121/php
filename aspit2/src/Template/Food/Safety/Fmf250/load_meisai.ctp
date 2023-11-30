<?php
//インポート
use App\Common\Enum\UserType;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「商品情報承認ルートマスタ」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var PagingItem    $pagingData
 * @var array         $requestData
 * @version  Rev 23.6.28  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="shonin-route-code">承認ルートコード</td>
                <td class="shonin-route-name">承認ルート名</td>
                <td class="shonintanto-user-info">承認担当ユーザ情報</td>
                <?php if ($this->getAspitSession()->workUserType() !== UserType::HONBU): ?>
                    <td class="shoninOrder-user-name">
                        <?php if ($this->getAspitSession()->workUserType() === UserType::SHIIRE): ?>承認依頼先企業名
                        <?php elseif ($this->getAspitSession()->workUserType() === UserType::MAKER): ?>承認依頼先仕入先名
                        <?php endif; ?>
                    </td>
                    <td class="shoninOrder-user-info">承認依頼先ユーザ情報</td>
                <?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td class="shonin-route-code">
                        <span><?= h($row['承認ルートCD']) ?></span>
                        <?= $this->AspitFood->hidden('meisaiShoninRouteCode' . $key, ['val' => $row['承認ルートCD']]); ?>
                    </td>
                    <td class="shonin-route-name">
                        <span class="link-text link-to-fmf251 code-link" id="codeLink<?= h($key) ?>">
                            <?= h($row['承認ルート名称']) ?>
                        </span>
                    </td>
                    <td class="shonintanto-user-info">
                        <?php if ($row['1段階目']): ?>
                            <div>1段階目：<?= h($row['1段階目']) ?></div>
                        <?php endif; ?>
                        <?php if ($row['2段階目']): ?>
                            <div>2段階目：<?= h($row['2段階目']) ?></div>
                        <?php endif; ?>
                        <?php if ($row['3段階目']): ?>
                            <div>3段階目：<?= h($row['3段階目']) ?></div>
                        <?php endif; ?>
                        <?php if ($row['4段階目']): ?>
                            <div>4段階目：<?= h($row['4段階目']) ?></div>
                        <?php endif; ?>
                        <?php if ($row['5段階目']): ?>
                            <div>5段階目：<?= h($row['5段階目']) ?></div>
                        <?php endif; ?>
                    </td>
                    <?php if ($this->getAspitSession()->workUserType() !== UserType::HONBU): ?>
                        <td class="shoninOrder-user-name">
                            <span><?= h($row['承認依頼先名称']) ?></span>
                        </td>
                        <td class="shoninOrder-user-info">
                            <span><?= h($row['承認依頼先ユーザ情報']) ?></span>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <input type="hidden" name="createDateTime" value="<?= h($requestData['createDateTime']) ?>"/>
    <?= $this->AspitFood->formEnd(); ?>
    <div id="paginationArea_loadMeisai_bottom" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_bottom_'); ?>
    </div>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>
