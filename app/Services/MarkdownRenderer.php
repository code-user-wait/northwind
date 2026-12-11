<?php

namespace App\Services;

use Highlight\Highlighter;
use HTMLPurifier;
use HTMLPurifier_Config;
use League\CommonMark\GithubFlavoredMarkdownConverter;

class MarkdownRenderer
{
    public const VERSION = 'm2-commonmark-purifier-hljs-1';

    private GithubFlavoredMarkdownConverter $markdown;

    private HTMLPurifier $purifier;

    private Highlighter $highlighter;

    public function __construct()
    {
        $this->markdown = new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]);

        $config = HTMLPurifier_Config::createDefault();
        $config->set('Cache.SerializerPath', storage_path('framework/cache'));
        $config->set('HTML.Allowed', 'p,br,strong,em,b,i,u,s,blockquote,ul,ol,li,h1,h2,h3,h4,h5,h6,pre,code,hr,a[href|title|rel],img[src|alt|title],table,thead,tbody,tr,th,td');
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
        $config->set('Attr.AllowedRel', ['nofollow', 'noopener', 'noreferrer', 'ugc']);
        $config->set('HTML.Nofollow', true);
        $config->set('AutoFormat.RemoveEmpty', true);

        $this->purifier = new HTMLPurifier($config);

        $this->highlighter = new Highlighter;
    }

    public function render(string $markdown): string
    {
        $images = [];
        $blocks = [];

        $markdown = preg_replace_callback(
            '/!\[([^\]]*)\]\(media:([0-9a-f-]{36})\)/i',
            function (array $matches) use (&$images): string {
                $token = 'MEDIA_PLACEHOLDER_'.count($images);
                $images[$token] = [
                    'uuid' => strtolower($matches[2]),
                    'alt' => $matches[1],
                ];

                return $token;
            },
            $markdown,
        );

        $html = $this->markdown->convert($markdown)->getContent();

        // Code blocks are lifted out before purification: the purifier strips
        // the `class="language-x"` attribute and every span the highlighter
        // needs, so the spans are injected afterwards, like media images.
        $html = preg_replace_callback(
            '/<pre><code class="language-([A-Za-z0-9_+#.-]+)">(.*?)<\/code><\/pre>/s',
            function (array $matches) use (&$blocks): string {
                $token = 'CODEBLOCKPLACEHOLDER'.count($blocks);
                $blocks[$token] = [
                    'language' => strtolower($matches[1]),
                    'code' => html_entity_decode($matches[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                ];

                return '<pre><code>'.$token.'</code></pre>';
            },
            $html,
        );

        $html = $this->purifier->purify($html);

        foreach ($images as $token => $image) {
            $tag = '<img src="/media/'.htmlspecialchars($image['uuid'], ENT_QUOTES | ENT_HTML5, 'UTF-8')
                .'" alt="'.htmlspecialchars($image['alt'], ENT_QUOTES | ENT_HTML5, 'UTF-8')
                .'" loading="lazy" decoding="async">';

            $html = str_replace($token, $tag, $html);
        }

        foreach ($blocks as $token => $block) {
            $html = str_replace($token, $this->highlight($block['language'], $block['code']), $html);
        }

        return $html;
    }

    public function version(): string
    {
        return self::VERSION;
    }

    /**
     * Highlight one block. Unknown languages and empty blocks fall back to
     * escaped plain text so a bad fence never breaks the page.
     */
    private function highlight(string $language, string $code): string
    {
        $code = rtrim($code, "\n");

        if ($code === '') {
            return '';
        }

        try {
            return $this->highlighter->highlight($language, $code)->value;
        } catch (\DomainException) {
            return htmlspecialchars($code, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
    }
}
