<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「商品情報条件設定」の必須項目設定のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 23.9.26  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */
?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'selectForm', 'type' => 'post']); ?>
<table id="pitsTable" class="criteria-table">
    <tr>
        <td class="criteria-cell-label">aa</td>
        <td><?= $this->AspitFood->text('name_' . $key, 30, ['class' => 'width-full', 'val' => $row['プロトタイプ名称']]); ?></td>
    </tr>
</table>

<div id="detailArea_loadMeisaiRequired" class="flexbox-flex-start">
    <div>
        <table class="criteria-table">
            <thead>
            <tr>
                <td class="criteria-group-header">項目絞込設定</td>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td>

                    <table id="narrowTable" class="criteria-table">
                        <thead>
                        <tr>
                            <td class="criteria-cell-label">コード</td>
                        </tr>
                        <tr>
                            <td class="light-color">コード</td>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td>
                                <div>aa</div>
                            </td>
                        </tr>
                        </tbody>
                    </table>

                </td>
            </tr>
            </tbody>
        </table>
        <div>

        </div>
    </div>
    
</div>
<?= $this->AspitFood->formEnd(); ?>
<input type="hidden" id="resultCode_loadMeisaiRequired" value="<?= h($resultCode) ?>"/>

