<?php
  //画面毎のcss、jsはここで指定
  $this->append('localCss', $this->Html->css('food/seikyu/ashw010.css',['timestamp' => 'force']));
  $this->append('localScripts', $this->Html->script('food/seikyu/ashw010.js',['timestamp' => 'force']));
?>

<div class="main_inner">
  <?= $this->AspitSeikyu->viewMainTab(App\Common\Enum\Food\Seikyu\ModuleKind::HAKKOU, App\Common\Enum\Food\Seikyu\ModuleKind::HAKKOU) ?>
  <div class="contents">
    <div class="contents_inner">
      <div class="side_menu">
        <dl>
          <dt>ASPIT買掛締状況<?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "1") ?></dt>
          <dd>
            <a href="./ashw012">買掛締状況一覧</a>
          </dd>

          <dt>請求データ取込/取出<?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "2") ?></dt>
          <dd>
            <a href="./ashw014">外部請求取込一覧</a>
          </dd>

          <dt>請求書確認</dt>
          <dd>
            <a href="./ashw017">請求書一覧</a>
          </dd>

          <dt>請求システム確認<?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "3") ?></dt>
          <dd>
            <a href="./ashw025">請求書発行利用件数一覧</a>
          </dd>

        </dl>
      </div>

      <div class="main_area">
        <?php if((int)$arrDataParams['Count_Error_KaikakeShime_S']===0 && (int)$arrDataParams['Count_Error_KaikakeShime_E']===0): ?>
          <div class="error_count_area w100 display-none">
        <?php else: ?>
          <div class="error_count_area w100">
        <?php endif; ?>
          <span class="error_count">
            買掛締請求の取込でエラーが発生しました。
            <?php echo substr($arrDataParams['TaishoKikan_S'],0,7); ?>：</span><a href="javascript:move_Ashw012('<?= substr($arrDataParams['TaishoKikan_S'],0,7) ?>','<?= $arrDataParams['TaishoKikan_S'] ?>','<?= $arrDataParams['TaishoKikan_E'] ?>');" class="error_count link"><?= $arrDataParams['Count_Error_KaikakeShime_S'] ?>件</a>
            &nbsp;
          <span class="error_count">
            <?php echo substr($arrDataParams['TaishoKikan_E'],0,7); ?>：</span><a href="javascript:move_Ashw012('<?= substr($arrDataParams['TaishoKikan_E'],0,7) ?>','<?= $arrDataParams['TaishoKikan_S'] ?>','<?= $arrDataParams['TaishoKikan_E'] ?>');" class="error_count link"><?= $arrDataParams['Count_Error_KaikakeShime_E'] ?>件</a>

          </div>
        <?php if((int)$arrDataParams['Count_Error_KaikakeShime_S']===0 && (int)$arrDataParams['Count_Error_KaikakeShime_E']===0): ?>
          <div class="blank display-none"></div>
        <?php else: ?>
          <div class="blank"></div>
        <?php endif; ?>
        <?php if((int)$arrDataParams['Count_Error_GaibuSeikyu']===0): ?>
          <div class="error_count_area w100 display-none">
        <?php else: ?>
          <div class="error_count_area w100">
        <?php endif; ?>
            <a href="javascript:move_Ashw014();" class="error_count link">外部請求の取込でエラーが発生しました。（<?= $arrDataParams['Count_Error_GaibuSeikyu'] ?>件）</a>
          </div>
        <?php if((int)$arrDataParams['Count_Error_GaibuSeikyu']===0): ?>
          <div class="blank display-none"></div>
        <?php else: ?>
          <div class="blank"></div>
          <?php endif; ?>

        <table class="w100 table_waku">
          <colgroup>
            <col class="w15">
            <col class="w15">
            <col class="w15">
            <col class="w15">
            <col class="w40">
            <col>
          </colgroup>
          <thead>
            <tr>
              <th class="count_main_title th_waku">請求データ取込</th>
              <th class="th_waku">買掛締請求<?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "4") ?></th>
              <th class="th_waku">外部請求<?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "5") ?></th>
              <th class="th_waku">合計</th>
              <th class="th_waku">対象期間（作成日）：<?= $arrDataParams['TaishoKikan'] ?></th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td class="count_title">請求書</td>
              <td>
                <span class="count"><?= $arrDataParams['Count_Data_SeikyuDataTorikomi_KaikakeShime'] ?></span> 件
              </td>
              <td>
                <span class="count"><?= $arrDataParams['Count_Data_SeikyuDataTorikomi_GaibuSeikyu'] ?></span> 件
              </td>
              <td>
                <a href="javascript:move_Ashw017(null,null,0,'<?= $arrDataParams['TaishoKikan_S'] ?>','<?= $arrDataParams['TaishoKikan_E'] ?>',null,null,false);" class="count link"><?= $arrDataParams['Count_Data_SeikyuDataTorikomi_KaikakeShime']+$arrDataParams['Count_Data_SeikyuDataTorikomi_GaibuSeikyu'] ?></a>件
              </td>
              <td></td>
            </tr>
          </tbody>
        </table>

        <?php if( $arrDataParams['Syounin_Area_ShowFlg'] === 0 ): ?>
          <div class='syounin_area' style="display: none;">
        <?php else: ?>
          <div class='syounin_area'>
        <?php endif; ?>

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
                <th>全量分のお知らせ件数<?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "7") ?></th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td class="count_title">承認待ち</td>
                <td>
                  <a href="javascript:move_Ashw017('<?= $arrDataParams['Search_Kinds_Shonin_Machi_NewsYou'] ?>',null,'<?= $arrDataParams['Search_Kind_NewsYou'] ?>',null,null,null,null,true);" class="count link"><?= $arrDataParams['Count_Data_Shonin_Machi_NewsYou'] ?></a> 件
                </td>
                <td>
                  <a href="javascript:move_Ashw017('<?= $arrDataParams['Search_Kinds_Shonin_Machi_NewsAll'] ?>',null,null,null,null,null,null,true);" class="count link"><?= $arrDataParams['Count_Data_Shonin_Machi_NewsAll'] ?></a> 件
                </td>
                <td></td>
              </tr>
              <tr>
                <td class="count_title">差戻</td>
                <td>
                  <a href="javascript:move_Ashw017('<?= $arrDataParams['Search_Kinds_Shonin_Modoshi_NewsYou'] ?>',null,'<?= $arrDataParams['Search_Kind_NewsYou'] ?>',null,null,null,null,true);" class="count link"><?= $arrDataParams['Count_Data_Shonin_Modoshi_NewsYou'] ?></a> 件
                </td>
                <td>
                  <a href="javascript:move_Ashw017('<?= $arrDataParams['Search_Kinds_Shonin_Modoshi_NewsAll'] ?>',null,null,null,null,null,null,true);" class="count link"><?= $arrDataParams['Count_Data_Shonin_Modoshi_NewsAll'] ?></a> 件
                </td>
                <td></td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="search_btn_area">
          <?php // あなたへのお知らせ件数が0件の場合は承認状況フォームをたたむ ?>
          <?php if( $arrDataParams['Syounin_Area_ShowFlg'] === 0 ): ?>
            <a href="javascript:void(0);" class="lnk lnk_syounin_area close no_loading">▼承認状況を表示する</a>
          <?php else: ?>
            <a href="javascript:void(0);" class="lnk lnk_syounin_area open no_loading">▲承認状況を非表示にする</a>
          <?php endif ?>
        </div>

        <table class="w100">
          <colgroup>
            <col class="w20">
            <col class="w20">
            <col class="w20">
            <col class="w40">
          </colgroup>
          <thead>
            <tr>
              <th class="count_main_title">公開状況</th>
              <th>全量分のお知らせ件数<?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "7") ?></th>
              <th></th>
              <th>対象期間（作成日）：<?= $arrDataParams['TaishoKikan'] ?></th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td class="count_title">未公開</td>
              <td>
                <a href="javascript:move_Ashw017('<?= $arrDataParams['Search_Kinds_Kokai_Mi_NewsAll'] ?>',null,0,'<?= $arrDataParams['TaishoKikan_S'] ?>','<?= $arrDataParams['TaishoKikan_E'] ?>',null,null,false);" class="count link"><?= $arrDataParams['Count_Data_Kokai_Mi_NewsAll'] ?></a> 件
              </td>
            </tr>
            <tr>
              <td class="count_title">公開待ち</td>
              <td>
                <a href="javascript:move_Ashw017('<?= $arrDataParams['Search_Kinds_Kokai_Machi_NewsAll'] ?>',null,0,'<?= $arrDataParams['TaishoKikan_S'] ?>','<?= $arrDataParams['TaishoKikan_E'] ?>',null,null,false);" class="count link"><?= $arrDataParams['Count_Data_Kokai_Machi_NewsAll'] ?></a> 件
              </td>
            </tr>
            <tr>
              <td class="count_title">公開完了済</td>
              <td>
                <a href="javascript:move_Ashw017('<?= $arrDataParams['Search_Kinds_Kokai_Kanryo_NewsAll'] ?>',null,0,'<?= $arrDataParams['TaishoKikan_S'] ?>','<?= $arrDataParams['TaishoKikan_E'] ?>',null,null,false);" class="count link"><?= $arrDataParams['Count_Data_Kokai_Kanryo_NewsAll'] ?></a> 件
              </td>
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
              <th class="count_main_title">受取側確認状況</th>
              <th>全量分のお知らせ件数<?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "7") ?></th>
              <th></th>
              <th>対象期間（公開日）：<?= $arrDataParams['TaishoKikan'] ?></th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td class="count_title">未読</td>
              <td>
                <a href="javascript:move_Ashw017(null,'<?= $arrDataParams['Search_Kinds_UketoriKakunin_Mi_NewsAll'] ?>',0,null,null,'<?= $arrDataParams['TaishoKikan_S'] ?>','<?= $arrDataParams['TaishoKikan_E'] ?>',false);" class="count link"><?= $arrDataParams['Count_Data_UketoriKakunin_Mi_NewsAll'] ?></a> 件
              </td>
            </tr>
            <tr>
              <td class="count_title">既読</td>
              <td>
                <a href="javascript:move_Ashw017(null,'<?= $arrDataParams['Search_Kinds_UketoriKakunin_Ki_NewsAll'] ?>',0,null,null,'<?= $arrDataParams['TaishoKikan_S'] ?>','<?= $arrDataParams['TaishoKikan_E'] ?>',false);" class="count link"><?= $arrDataParams['Count_Data_UketoriKakunin_Ki_NewsAll'] ?></a> 件
              </td>
            </tr>
            <tr>
              <td class="count_title">差戻<?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "6") ?></td>
              <td>
                <a href="javascript:move_Ashw017(null,'<?= $arrDataParams['Search_Kinds_UketoriKakunin_Modoshi_NewsAll'] ?>',0,null,null,'<?= $arrDataParams['TaishoKikan_S'] ?>','<?= $arrDataParams['TaishoKikan_E'] ?>',false);" class="count link"><?= $arrDataParams['Count_Data_UketoriKakunin_Modoshi_NewsAll'] ?></a> 件
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <?php //買掛締状況一覧 ?>
      <?= $this->AspitFood->formCreate(NULL, ['id'  => 'gotoAshw012Form', 'type' => 'post', 'target' => '',
                                      'url' => $this->Url->build(['controller' => 'ashw012', 'prefix' => 'food/seikyu', '_base' =>false])]); ?>
        <?= $this->AspitFood->hidden('sel_HakkoSaki', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('txt_ShimeTsuki', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('txt_TourokuDateSt', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('txt_TourokuDateEd', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('sel_ShimeSt', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('sel_InportSt', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('sel_ErrorCheckFlgSt', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('now_page', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('sel_DispNum', ['val' => ""]); ?>
      <?= $this->AspitFood->formEnd(); ?>

      <?php //外部請求取込一覧 ?>
      <?= $this->AspitFood->formCreate(NULL, ['id'  => 'gotoAshw014Form', 'type' => 'post', 'target' => '',
                                      'url' => $this->Url->build(['controller' => 'ashw014', 'prefix' => 'food/seikyu', '_base' =>false])]); ?>
        <?= $this->AspitFood->hidden('sel_InportSt', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('sel_ErrorCheckFlgSt', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('now_page', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('sel_DispNum', ['val' => ""]); ?>
      <?= $this->AspitFood->formEnd(); ?>

      <?php //請求書一覧 ?>
      <?= $this->AspitFood->formCreate(NULL, ['id'  => 'gotoAshw017Form', 'type' => 'post', 'target' => '',
                                      'url' => $this->Url->build(['controller' => 'ashw017', 'prefix' => 'food/seikyu', '_base' =>false])]); ?>
        <?= $this->AspitFood->hidden('chk_hakko_st', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('chk_uketori_st', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('sel_Tanto', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('txt_HakkouDateSt', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('txt_HakkouDateEd', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('txt_TourokuDateSt', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('txt_TourokuDateEd', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('sel_SyoninRoot', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('now_page', ['val' => ""]); ?>
        <?= $this->AspitFood->hidden('sel_DispNum', ['val' => ""]); ?>
      <?= $this->AspitFood->formEnd(); ?>

    </div>
  </div>
</div>