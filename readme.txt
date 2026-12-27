=== Kashiwazaki SEO Published & Last Updated Dates ===
Contributors: tsuyoshikashiwazaki
Tags: seo, published date, updated date, schema markup, structured data, last-modified
Requires at least: 5.0
Tested up to: 7.2
Stable tag: 1.0.4
Requires PHP: 7.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

記事の公開日と更新日を美しく表示し、SEO対策に貢献する構造化マークアップとLast-Modifiedヘッダーも出力するプラグイン

== Description ==

**Kashiwazaki SEO Published & Last Updated Dates** は、WordPressサイトの記事に公開日と更新日を自動的に表示するプラグインです。検索エンジン最適化（SEO）を重視し、既存テーマとの干渉を避けた独自の構造化マークアップとLast-Modifiedヘッダー出力に対応しています。

= 主な機能 =

* **自動表示機能** - 記事の前後または両方に日付を美しく横並びで表示
* **ショートコード対応** - 投稿内や任意の場所に日付を表示可能
* **PHP関数対応** - テンプレートファイルから直接呼び出し可能
* **投稿タイプ選択** - 投稿、固定ページ、カスタム投稿タイプごとに有効/無効を設定
* **表示スタイル選択** - アイコン付き、テキストのみ、アイコンのみから選択
* **干渉しない構造化マークアップ** - DigitalDocument形式で既存マークアップと競合しない
* **Last-Modifiedヘッダー** - HTTPレスポンスヘッダーに更新日を自動出力
* **レスポンシブデザイン** - デスクトップは横並び、モバイルは縦並び
* **カスタマイズ可能** - 日付フォーマット、ラベルテキスト、カスタムCSSなど

= 使用可能なショートコード =

* `[published_date]` - 公開日を表示
* `[updated_date]` - 更新日を表示
* `[publish_update_dates]` - 公開日と更新日を両方表示

= ショートコードのパラメータ =

**published_date / updated_date**
* `format` - 日付フォーマット（例: format="Y/m/d"）
* `icon` - アイコンの表示/非表示（例: icon="false"）
* `label` - ラベルテキスト（例: label="投稿日"）。label="" と書くとラベルを付けない
* `class` - 追加のCSSクラス（例: class="my-custom-date"）

**updated_date のみ**
* `hide_if_not_modified` - 公開から24時間以内の更新を表示しない（例: hide_if_not_modified="false"）。省略すると設定画面の「更新日の表示条件」に従う

**publish_update_dates**
* `separator` - 区切り文字（例: separator=" | "）
* `wrapper_class` - ラッパーのCSSクラス（例: wrapper_class="date-container"）

= PHP関数での直接呼び出し =

**HTML込みで表示**
* `KSPLUD_Display::display_published_date()` - 公開日を表示
* `KSPLUD_Display::display_updated_date()` - 更新日を表示
* `KSPLUD_Display::display_both_dates()` - 両方を表示

**テキストのみ取得**
* `KSPLUD_Display::get_published_date()` - 公開日のテキストを取得
* `KSPLUD_Display::get_updated_date()` - 更新日のテキストを取得

**使用例**
```php
<?php KSPLUD_Display::display_both_dates(); ?>
<?php echo KSPLUD_Display::get_published_date(null, 'Y年n月j日'); ?>
```

= 構造化マークアップについて =

従来のArticle、BlogPosting、WebPageタイプとは異なり、**DigitalDocument + CreateAction + UpdateAction**の組み合わせを使用しているため、既存のテーマやプラグインの構造化マークアップと競合しません。

```json
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "DigitalDocument",
      "@id": "https://example.com/post-url#doc",
      "datePublished": "2024-01-15T10:30:00+09:00",
      "dateModified": "2024-01-20T15:45:00+09:00"
    },
    {
      "@type": "CreateAction",
      "startTime": "2024-01-15T10:30:00+09:00",
      "object": {"@id": "https://example.com/post-url#doc"}
    },
    {
      "@type": "UpdateAction",
      "startTime": "2024-01-20T15:45:00+09:00",
      "object": {"@id": "https://example.com/post-url#doc"}
    }
  ]
}
```

= なぜこのプラグインを使うべきか？ =

1. **日付の明示** - 公開日と更新日を、読者にも検索エンジンにも分かる形で示します
2. **Last-Modifiedヘッダー** - HTTPレスポンスヘッダーでクローラーに正確な更新日を伝達
3. **ユーザビリティ向上** - 読者は記事がいつ書かれ、いつ更新されたかを一目で確認可能
4. **干渉しない設計** - 既存のテーマやプラグインとの競合を回避
5. **柔軟な実装** - ショートコード、PHP関数、自動表示の3つの方法で利用可能
6. **美しいデザイン** - 横並びレイアウトでモダンな表示

== Installation ==

1. プラグインファイルを `/wp-content/plugins/wp-plugin-kashiwazaki-seo-published-last-updated-dates` ディレクトリにアップロード
2. WordPressの「プラグイン」メニューからプラグインを有効化
3. 管理画面に「Kashiwazaki SEO Published & Last Updated Dates」メニューが追加される
4. 設定画面から表示方法やスタイルを設定

または

1. GitHub のページから ZIP ファイルをダウンロード
2. WordPress管理画面の「プラグイン」→「プラグインを追加」→「プラグインのアップロード」で ZIP ファイルを選択
3. 「今すぐインストール」をクリックし、有効化

== Frequently Asked Questions ==

= 更新日が表示されない場合は？ =

デフォルトでは、公開から24時間以内の更新は表示されません。設定画面の「更新日の表示条件」で変更可能です。

= 既存のテーマの構造化マークアップと競合しませんか？ =

このプラグインはDigitalDocument形式を使用しており、一般的なArticle、BlogPosting、WebPageタイプとは異なるため競合しません。

= カスタム投稿タイプでも使えますか？ =

はい、設定画面でカスタム投稿タイプを含むすべての公開投稿タイプを選択できます。

= テーマのテンプレートファイルに直接追加したい場合は？ =

PHP関数を使用してください。例：`<?php KSPLUD_Display::display_both_dates(); ?>`

= Last-Modifiedヘッダーとは何ですか？ =

HTTPレスポンスヘッダーに記事の最終更新日を追加する機能です。検索エンジンのクローラーが記事の更新状況を正確に把握できます。

= 日付のフォーマットを変更できますか？ =

はい、PHPの日付フォーマットを使用して自由にカスタマイズできます。例：`Y年n月j日`、`Y/m/d H:i`など

= モバイルでの表示はどうなりますか？ =

デスクトップでは横並び、タブレットでは必要に応じて折り返し、スマートフォンでは縦並びで表示されます。

== Screenshots ==

1. デスクトップでの横並び表示例
2. 管理画面の設定ページ
3. ショートコード使用例
4. PHP関数の実装例
5. 構造化マークアップの出力例

== Changelog ==

= 1.0.4 =
* 修正: 記事を直しても、前に見た人のブラウザに古いページが出ることがあった問題を修正。記事を開くたびに新しくなっていないかを確かめさせる (「その他」タブで切り替え可能)
* 修正: 予約投稿の更新日が公開日より前の日付になることがあった問題を修正 (表示・構造化データ・Last-Modified ヘッダー)
* 修正: 関連記事の一覧など、ページの中に並べた別の記事の本文や、本文から作る抜粋にも日付が付くことがあった問題を修正
* 修正: カスタムCSS で日付の色・太さを変えられなかった問題を修正
* 修正: カスタムCSS を `<style>` ごと貼ると中身まで消えていた問題を修正
* 修正: 絵文字を入れると、データベースの種類によって設定を保存できなかった問題を修正
* 修正: 日付の書式を空にして時刻を表示すると、時刻だけになっていた問題を修正 (既定の書式で表示する)
* 修正: ラベルを空にすると「:」だけが残っていた問題を修正。ショートコードも `label=""` と書けばラベルを付けない
* 修正: 投稿タイプを作るプラグインを止めている間に設定を保存すると、その投稿タイプの設定が消えていた問題を修正
* 追加: 設定画面に、色やデザインをその場で確かめられる見本を追加
* 追加: 設定画面に、項目ごとの説明・日付の書式の選択肢・ショートコードと PHP 関数のコピーボタン・マニュアルへのリンクを追加
* 追加: プラグインを削除したときに設定も消すかを選べるようにした (既定は残す)
* 変更: 設定画面を「表示する場所」「デザイン」「ショートコード・PHP」「その他」の 4 つのタブに分けた
* 変更: 両方の日付を表示するときの公開日の薄さをやわらげ、読みやすくした
* 変更: 日付の表示を JavaScript を使わない形にした。読み上げソフトにアイコンだけの表示でもどちらの日付かを伝える
* 変更: マニュアル (docs/) を今の画面に合わせて作り直した

= 1.0.3 =
* 修正: Last-Modified ヘッダーと日付の要素の datetime 属性が、サイトのタイムゾーンの分だけずれていた問題を修正（日本時間のサイトでは 9 時間後の時刻になっていた）
* 修正: 設定画面の「公開直後の場合は更新日を表示しない」が常に隠れていて変更できなかった問題を修正
* 修正: 一覧・検索・404 などのページで、URL の末尾が同じスラッグの記事に置き換わることがあった問題を修正（URL を書き換える処理を削除）
* 修正: カスタム CSS に「>」や引用符を書くと CSS が効かなかった問題を修正
* 修正: 公開日・更新日をどちらも表示しない設定でも日付が表示されていた問題を修正。更新日だけを表示する設定で更新日が表示条件で隠れたときは、従来どおり日付を 1 つ表示し、その値を公開日ではなく実際の最終更新日時にした
* 修正: 投稿タイプの「公開日を表示」「更新日を表示」を両方外した状態を保存できなかった問題を修正
* 修正: 更新の有無を表示用の日付の文字で判定していたため、同じ日の更新などが表示されなかった問題を修正（自動表示で、実際の時刻で判定する）
* 修正: ショートコード [updated_date]・[publish_update_dates] が「公開直後の場合は更新日を表示しない」の設定を見ていなかった問題を修正
* 修正: HTML の規格に合っていなかった日付の要素の microdata を削除（構造化データは JSON-LD で出力）
* 修正: 古いバージョンで保存した設定に項目が欠けていると、PHP の Notice の文がラベルとして保存されてしまう問題を修正

= 1.0.2 =
* Fixed: カスタム投稿タイプのアーカイブページが誤って個別記事に変換される問題を修正
* Improved: fix_query_conflicts()でアーカイブページ（投稿タイプアーカイブ、カテゴリー、タグ、タクソノミー、日付）をスキップするように改善

= 1.0.1 =
* Improved: 対象投稿タイプの設定UIを改善し、投稿タイプ別の公開日・更新日表示設定を統合
* Improved: Schema.orgマークアップ出力箇所にHTMLコメントで署名を追加
* Fixed: URL衝突時のクエリ処理を最適化

= 1.0.0 =
* 初回リリース
* 基本的な日付表示機能
* ショートコード機能（3種類）
* PHP関数での直接呼び出し機能
* 干渉しない構造化マークアップ（DigitalDocument形式）
* Last-Modifiedヘッダー自動出力
* レスポンシブ対応の横並びデザイン
* 管理画面での詳細設定
* カスタムCSS対応

== Upgrade Notice ==

= 1.0.4 =
記事を直しても古いページが表示されることがある問題などを修正し、設定画面を見本つきの使いやすい形に作り直しました。

= 1.0.3 =
Last-Modified ヘッダーと日付の時刻のずれ、設定画面で変更できなかった項目、古い設定データでラベルにエラー文が出る問題など、多数の不具合を修正しました。

= 1.0.2 =
カスタム投稿タイプのアーカイブページが正しく表示されるようになりました。アーカイブページが個別記事として表示されていた問題を修正しています。

= 1.0.1 =
設定画面のUIが改善され、より使いやすくなりました。Schema.orgマークアップの識別も容易になります。

= 1.0.0 =
初回リリース

== 開発者向け情報 ==

このプラグインは以下のクラスとメソッドを提供しています：

**メインクラス**
* `KSPLUD_Display` - 表示処理とPHP関数
* `KSPLUD_Settings` - 設定管理
* `KSPLUD_Shortcode` - ショートコード処理
* `KSPLUD_Schema` - 構造化マークアップ
* `KSPLUD_Admin` - 管理画面

**よく使用される関数**
* `KSPLUD_Display::display_both_dates($post_id, $echo)`
* `KSPLUD_Display::display_published_date($post_id, $echo)`
* `KSPLUD_Display::display_updated_date($post_id, $echo)`
* `KSPLUD_Display::get_published_date($post_id, $format)`
* `KSPLUD_Display::get_updated_date($post_id, $format)`

**パラメータ**
* `$post_id` - 投稿ID（省略時は現在の投稿）
* `$format` - 日付フォーマット（省略時はプラグイン設定）
* `$echo` - true=出力、false=戻り値として返す

詳細な使用方法は、[プラグインのウェブサイト](https://tsuyoshikashiwazaki.jp)をご覧ください。

== サポート ==

ご質問やバグ報告は、[SEO対策研究室](https://tsuyoshikashiwazaki.jp)までお願いします。

== クレジット ==

* 作者: 柏崎 剛
* ウェブサイト: [SEO対策研究室](https://tsuyoshikashiwazaki.jp)
* 開発理念: 既存環境との調和を重視した実用的なSEO対策ツール 