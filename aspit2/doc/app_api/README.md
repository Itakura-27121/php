# 使い方

1. nvm-windows のインストール
    * 参考：https://learn.microsoft.com/ja-jp/windows/dev-environment/javascript/nodejs-on-windows
2. node.jsの古いバージョンである8.16.1をインストールする
    * コマンドプロンプトで
    * `nvm install 8.16.1`
    * `nvm use 8.16.1`
3. `aglio`のインストール
    * `cd c:\aspitpj\php\aspit2\doc\app_api`
    * `npm install`
    * `npm install -g aglio --unsafe-perm`
4. PhpStormでnode.jsの設定
    * 「設定」「言語＆フレームワーク」「Node.js」にNodeインタプリターを設定
    * `C:\Program Files\nodejs\node.exe`
5. PhpStorm上の`aspit2\doc\app_api\package.json`を開き、
6. `"aglio"`のところにある▶マークで実行すると`api.html`が更新される
