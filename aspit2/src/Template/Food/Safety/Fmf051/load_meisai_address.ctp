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
 * @var array         $addressList
 * @var string        $workUserType
 * @version  Rev 23.8.10  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
<div id="detailArea_addressMeisai">
    <?php if (count($addressList) > 0 || $workUserType === UserType::SHIIRE):?>
    <table id="detailTable_addressMeisai" class="detail-table">
        <thead>
            <tr>
                <td class="<?= h($workUserType === UserType::HONBU ? 'shiiresakiCode_contactInfo' : 'makerCode_contactInfo'); ?>">
                    <?= h($workUserType === UserType::HONBU ? '仕入先コード' : 'メーカーコード'); ?>
                </td>
                <td class="<?= h($workUserType === UserType::HONBU ? 'shiiresakiName' : 'makerName'); ?>">
                    <?= h($workUserType === UserType::HONBU ? '取引先名称' : 'メーカー名称'); ?>
                </td>
                <td class="contactInformation">連絡先</td>
                <td class="mail-address">メールアドレス</td>
            </tr>
        </thead>
        <tbody id="addressMeisaiBody">
        <?php $array = [];?>
        <?php foreach ($addressList as $key => $row):?>
            <?php $array += [$row['連絡先CD'] => $row['担当者名']];?>
            <?php if ($addressList[$key + 1]['取引先CD'] !== $row['取引先CD']):?>
                <tr>
                    <td class="shiiresakiCode">
                        <label class="iraisakiCode">
                            <?= h($row['取引先CD']) ?>
                        </label>
                        <?= $this->AspitFood->hidden('iraisakiCode[]', ['value' => h($row['取引先CD'])]); ?>
                    </td>
                    <td class="shiiresakiName">
                        <?= h($row['取引先名称']) ?>
                        <?= $this->AspitFood->hidden('iraisakiName[]', ['value' => h($row['取引先名称'])]); ?>
                    </td>
                    <td class="contactInformation">
                        <?= $this->AspitFood->select('mailSelect_'.$row['取引先CD'], $array,
                            ['class' => 'width-full mailSelect', 'multiple' => false ,'data-mail'=> $row['連絡先CD']]) ?>
                        <?php $array = [];?>
                    </td>
                    <td class="contactInformation">
                        <label id="mailAddress_<?= h($row['取引先CD']) ?>" class="mailAddress">
                        </label>
                        <?= $this->AspitFood->hidden('mailAddress[]', ['id' => "postMailAddress_".$row['取引先CD']]); ?>
                    </td>
                </tr>
            <?php endif;?>
        <input type="hidden" id="hidMailAddress_<?=h($row['取引先CD'])?>_<?=h($row['連絡先CD'])?>"
               value="<?= h($row['担当者メールアドレス']) ?>">
        <?php endforeach;?>
        </tbody>
    </table>
    <?php endif;?>
</div>
<?= $this->AspitFood->formEnd(); ?>
<input type="hidden" id="resultCode_loadMeisai_address" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="resultCode_loadMeisai_shokuzai" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="resultCode_loadMeisai_mail" value="<?= h($resultCode) ?>"/>

