このフォルダはPhpstormの設定フォルダなので、リリース対象外です！！！

※メモ
cosmic内環境の場合、aspit2.imlがおおよそで以下のようになっていると、Portalをinspection処理である程度弾けるので楽になります。
ポイントは<excludeFolder>の部分でその他は各自の環境に合わせてかもしれません。

<?xml version="1.0" encoding="UTF-8"?>
<module type="WEB_MODULE" version="4">
  <component name="NewModuleRootManager">
    <content url="file://$MODULE_DIR$">
      <sourceFolder url="file://$MODULE_DIR$/src" isTestSource="false" packagePrefix="App" />
      <excludeFolder url="file://$MODULE_DIR$/bin/base" />
      <excludeFolder url="file://$MODULE_DIR$/bin/template" />
      <excludeFolder url="file://$MODULE_DIR$/plugins/Smartphone/src/Template/Element/Portal" />
      <excludeFolder url="file://$MODULE_DIR$/plugins/Smartphone/src/Template/Portal" />
      <excludeFolder url="file://$MODULE_DIR$/plugins/Smartphone/webroot/css/Portal" />
      <excludeFolder url="file://$MODULE_DIR$/plugins/Smartphone/webroot/js/Portal" />
      <excludeFolder url="file://$MODULE_DIR$/src/Common/Dao/Portal" />
      <excludeFolder url="file://$MODULE_DIR$/src/Common/Enum/Portal" />
      <excludeFolder url="file://$MODULE_DIR$/src/Common/Utility/Portal" />
      <excludeFolder url="file://$MODULE_DIR$/src/Controller/Portal" />
      <excludeFolder url="file://$MODULE_DIR$/src/Template/Element/Portal" />
      <excludeFolder url="file://$MODULE_DIR$/src/Template/Logon" />
      <excludeFolder url="file://$MODULE_DIR$/src/Template/Portal" />
      <excludeFolder url="file://$MODULE_DIR$/tests" />
      <excludeFolder url="file://$MODULE_DIR$/vendor" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/aura/intl" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/cakephp/bake" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/cakephp/cakephp" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/cakephp/chronos" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/cakephp/debug_kit" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/cakephp/migrations" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/cakephp/plugin-installer" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/composer" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/dnoegel/php-xdg-base-dir" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/jakub-onderka/php-console-color" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/jakub-onderka/php-console-highlighter" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/jdorn/sql-formatter" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/justinrainbow/json-schema" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/mobiledetect/mobiledetectlib" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/nikic/php-parser" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/psr/http-message" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/psr/log" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/psy/psysh" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/robmorgan/phinx" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/seld/cli-prompt" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/seld/jsonlint" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/seld/phar-utils" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/symfony/config" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/symfony/console" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/symfony/filesystem" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/symfony/finder" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/symfony/polyfill-mbstring" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/symfony/process" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/symfony/var-dumper" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/symfony/yaml" />
      <excludeFolder url="file://$MODULE_DIR$/vendor/zendframework/zend-diactoros" />
      <excludeFolder url="file://$MODULE_DIR$/webroot/css/Logon" />
      <excludeFolder url="file://$MODULE_DIR$/webroot/css/Portal" />
      <excludeFolder url="file://$MODULE_DIR$/webroot/img/Portal" />
      <excludeFolder url="file://$MODULE_DIR$/webroot/js/Logon" />
      <excludeFolder url="file://$MODULE_DIR$/webroot/js/Portal" />
    </content>
    <orderEntry type="inheritedJdk" />
    <orderEntry type="sourceFolder" forTests="false" />
    <orderEntry type="library" name="lib" level="project" />
    <orderEntry type="library" name="jQuery" level="project" />
    <orderEntry type="library" name="jQuery-2.0.0" level="project" />
  </component>
</module>
