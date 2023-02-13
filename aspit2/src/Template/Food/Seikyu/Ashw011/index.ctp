<?php
  //画面毎のcss、jsはここで指定
  $this->append('localCss', $this->Html->css('food/seikyu/setting_menu.css',['timestamp' => 'force']));
  $this->append('localCss', $this->Html->css('food/seikyu/ashw011.css',['timestamp' => 'force']));
  $this->append('localScripts', $this->Html->script('food/seikyu/ashw011.js',['timestamp' => 'force']));
?>

<div class="main_inner">
  <?= $this->AspitSeikyu->viewMainTab(null, App\Common\Enum\Food\Seikyu\ModuleKind::HAKKOU) ?>
  <?= $this->AspitSeikyu->viewSubTab(App\Common\Enum\Food\Seikyu\ModuleKind::HAKKOU) ?>
  <div class="contents">
    <div class="contents_inner">
      <div class="menu_area w100">
        <table class="w100">
          <colgroup>
            <col class="w33">
            <col class="w33">
            <col class="w33">
          </colgroup>
          <tr>
            <td>
              <a href="./ashw001" class="sub_menu">請求書基本設定</a>
              <div class="menu_describe">請求書フォーマット、請求書パターンごとに、請求書の基本情報を設定をします。</div>
            </td>
            <td>
              <a href="./ashw002" class="sub_menu">請求書発行設定</a>
              <div class="menu_describe">請求書パターン設定にて作成された請求書の基本情報を個別に修正します。</div>
            </td>
            <td>
              <a href="./ashw008" class="sub_menu">権限設定</a>
              <div class="menu_describe">ユーザによってアクセスできるデータや機能に一定の制限をかけておくための設定です。</div>
            </td>
          </tr>
          <tr>
            <td>
              <a href="./ashw006" class="sub_menu">承認フロー設定</a>
              <div class="menu_describe">申請された内容が、承認を経て、最終的に決裁されるまでの経路の設定及び分岐条件を設定します。</div>
            </td>
          </tr>
        </table>
      </div>
    </div>
  </div>
</div>
