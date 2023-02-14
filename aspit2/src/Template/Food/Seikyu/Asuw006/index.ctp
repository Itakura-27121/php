<?php
//画面毎のcss、jsはここで指定
$this->append('localCss', $this->Html->css('food/seikyu/asuw006.css',['timestamp' => 'force']));
$this->append('localScripts', $this->Html->script('food/seikyu/asuw006.js',['timestamp' => 'force']));
?>

<div class="main_inner">
  <?= $this->AspitSeikyu->viewMainTab(App\Common\Enum\Food\Seikyu\ModuleKind::UKETORI, App\Common\Enum\Food\Seikyu\ModuleKind::UKETORI) ?>
  <div class="contents">
    <div class="contents_inner">
      <div class="side_menu">
        <dl>
          <dt>請求書確認</dt>
          <dd>
            <a href="./asuw008">請求書一覧</a>
          </dd>

          <dt>請求システム確認</dt>
          <dd>
            <a href="./asuw010">請求書受取利用件数一覧</a>
          </dd>
        </dl>
      </div>
      <div class="main_area">
        <table class="w100">
          <colgroup>
            <col class="w20">
            <col class="w20">
            <col class="w20">
            <col class="w40">
          </colgroup>
          <thead>
            <tr>
              <th class="count_main_title">請求書状況</th>
              <th>全量分のお知らせ件数<?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "2") ?></th>
              <th></th>
              <th>対象期間（発行日）：<?= $arrDataParams['TaishoKikan'] ?></th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td class="count_title">未処理</td>
              <td>
              <a href="javascript:moveAsuw008('<?= $arrDataParams['Search_Kinds_SeikyuDataStatus_Mi_NewsAll'] ?>',null,null,'<?= $arrDataParams['TaishoKikan_S'] ?>','<?= $arrDataParams['TaishoKikan_E'] ?>',false);" class="count link"><?= $arrDataParams['Count_Data_SeikyuDataStatus_Mi_NewsAll'] ?></a> 件
              </td>
              <td></td>
              <td></td>
            </tr>
            <tr>
              <td class="count_title">確認済</td>
              <td>
              <a href="javascript:moveAsuw008('<?= $arrDataParams['Search_Kinds_SeikyuDataStatus_Kanryo_NewsAll'] ?>',null,null,'<?= $arrDataParams['TaishoKikan_S'] ?>','<?= $arrDataParams['TaishoKikan_E'] ?>',false);" class="count link"><?= $arrDataParams['Count_Data_SeikyuDataStatus_Kanryo_NewsAll'] ?></a> 件
              </td>
              <td></td>
              <td></td>
            </tr>
            <tr>
              <td class="count_title">差戻修正中</td>
              <td>
              <a href="javascript:moveAsuw008('<?= $arrDataParams['Search_Kinds_SeikyuDataStatus_Modoshi_NewsAll'] ?>',null,null,'<?= $arrDataParams['TaishoKikan_S'] ?>','<?= $arrDataParams['TaishoKikan_E'] ?>',false);" class="count link"><?= $arrDataParams['Count_Data_SeikyuDataStatus_Modoshi_NewsAll'] ?></a> 件
              </td>
              <td></td>
              <td></td>
            </tr>
          </tbody>
        </table>

        <table class="w100">
          <colgroup>
            <col class="w20">
            <col class="w20">
            <col class="w20">
            <col class="w40">
          </colgroup>
          <thead>
            <tr>
              <th class="count_main_title">承認状況</th>
              <th>あなたへのお知らせ件数</th>
              <th>全量分のお知らせ件数<?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "2") ?></th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td class="count_title">承認待ち</td>
              <td>
                <a href="javascript:moveAsuw008(null,'<?= $arrDataParams['Search_Kinds_Syounin_Machi_NewsYou'] ?>','<?= $arrDataParams['Search_Kind_NewsYou'] ?>',null,null,true);" class="count link"><?= $arrDataParams['Count_Data_Syounin_Machi_NewsYou'] ?></a> 件
              </td>
              <td>
                <a href="javascript:moveAsuw008(null,'<?= $arrDataParams['Search_Kinds_Syounin_Machi_NewsAll'] ?>',null,null,null,true);" class="count link"><?= $arrDataParams['Count_Data_Syounin_Machi_NewsAll'] ?></a> 件
              </td>
              <td></td>
            </tr>
            <tr>
              <td class="count_title">差戻</td>
              <td>
                <a href="javascript:moveAsuw008(null,'<?= $arrDataParams['Search_Kinds_Syounin_Modoshi_NewsYou'] ?>','<?= $arrDataParams['Search_Kind_NewsYou'] ?>',null,null,true);" class="count link"><?= $arrDataParams['Count_Data_Syounin_Modoshi_NewsYou'] ?></a> 件
              </td>
              <td>
                <a href="javascript:moveAsuw008(null,'<?= $arrDataParams['Search_Kinds_Syounin_Modoshi_NewsAll'] ?>',null,null,null,true);" class="count link"><?= $arrDataParams['Count_Data_Syounin_Modoshi_NewsAll'] ?></a> 件
              </td>
              <td></td>
            </tr>
          </tbody>
        </table>
      </div>

      <?php //請求書一覧 ?>
      <?= $this->AspitFood->formCreate(NULL, ['id'  => 'gotoAshw008Form', 'type' => 'post', 'target' => '',
                                      'url' => $this->Url->build(['controller' => 'asuw008', 'prefix' => 'food/seikyu', '_base' =>false])]); ?>
        <?= $this->AspitFood->hidden('chk_kakunin_st', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('chk_syonin_st', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('sel_Tanto', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('txt_HakkouDateSt', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('txt_HakkouDateEd', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('sel_SyoninUmu', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('now_page', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('sel_DispNum', ['val' => ""]); ?>
      <?= $this->AspitFood->formEnd(); ?>

    </div>
  </div>
</div>
