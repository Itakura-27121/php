<?php
//インポート
use App\Common\Item\PagingItem;
use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
 * 「商品情報登録依頼」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 23.8.10  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm_mail', 'type' => 'post']); ?>

    <div id="divLoadMeisai_mail">
        <div id="mailListContainer">
            <label class="cell_field">メール送信待ちリスト</label>
        </div>
        <table id="" class="detail-table">
            <thead>
            <tr>
                <?php if ($this->getAspitSession()->workUserType() === UserType::HONBU): ?>
                    <td class="shiiresakiName_mail">
                        仕入先名称
                    </td>
                <?php endif; ?>
                <td class="shiiresakiCode_mail">仕入先食材コード</td>
                <td class="shiiresakiShokuzaiName_mail">仕入先食材名称</td>
                <td class="operation_mail">操作</td>
            </tr>
            </thead>
            <tbody>
            <?php if ($this->getAspitSession()->workUserType() === UserType::HONBU): ?>
                <tr>
                    <td id="shiiresakiLabel" class="criteria-cell-label-search">
                        <?= $this->AspitFood->select('shiiresaki', ['仕入先1', '仕入先2'],
                            ['class' => 'width-full', 'multiple' => false]) ?>
                    </td>

                    <td class="shiiresakiCode_mail">
                        <?= $this->AspitFood->text('shiiresakiShokuzaiCodeForm', 13, ['class' => 'width-full']); ?>
                    </td>
                    <td class="shiiresakiShokuzaiName_mail">
                        <?= $this->AspitFood->text('shiiresakiShokuzaiNameForm', 13, ['class' => 'width-full']); ?>
                    </td>
                    <td class="operation_mail">
                        <div id="addNewShokuzai" class="text-button input-button normal-color-button">新規食材追加</div>
                    </td>
                </tr>
            <?php endif; ?>
            <tr>
                <?php if ($this->getAspitSession()->workUserType() === UserType::HONBU): ?>
                    <td class="shiiresakiName_mail">
                        仕入先名1
                    </td>
                <?php endif; ?>
                <td class="shiiresakiCode_mail">1</td>
                <td class="shiiresakiShokuzaiName_mail">仕入先食材</td>
                <td class="operation_mail">
                    <div id="deleteEmailList" class="text-button input-button normal-color-button">削除</div>
                </td>
            </tr>
            </tbody>
        </table>
    </div>

    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_mail" value="<?= h($resultCode) ?>"/>

