<?php

namespace App\Services;

use HTMLPurifier;
use HTMLPurifier_Config;
use League\CommonMark\GithubFlavoredMarkdownConverter;

class MarkdownRenderer
{
    public const VERSION = 'm1-commonmark-purifier-1';

    private GithubFlavoredMarkdownConverter $markdown;

    private HTMLPurifier $purifier;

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
    }

    public function render(string $markdown): string
    {
        $html = $this->markdown->convert($markdown)->getContent();

        return $this->purifier->purify($html);
    }

    public function version(): string
    {
        return self::VERSION;
    }
}
