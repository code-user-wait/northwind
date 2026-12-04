<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;

class ArticleHtml
{
    /**
     * Add stable heading ids and return a table of contents.
     *
     * @return array{html: string, headings: array<int, array{level: int, id: string, text: string}>}
     */
    public function withAnchors(string $html): array
    {
        if (trim($html) === '') {
            return ['html' => '', 'headings' => []];
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);

        $document->loadHTML(
            '<?xml encoding="UTF-8"><div id="article-root">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($document);
        $headings = [];
        $index = 0;

        /** @var DOMElement $heading */
        foreach ($xpath->query('//h2|//h3') ?: [] as $heading) {
            $index++;
            $id = $heading->getAttribute('id');

            if ($id === '') {
                $id = 'section-'.$index;
                $heading->setAttribute('id', $id);
            }

            $headings[] = [
                'level' => (int) substr($heading->nodeName, 1),
                'id' => $id,
                'text' => trim($heading->textContent),
            ];
        }

        $root = $xpath->query('//*[@id="article-root"]')->item(0);
        $output = '';

        if ($root instanceof DOMElement) {
            foreach ($root->childNodes as $child) {
                $output .= $document->saveHTML($child);
            }
        }

        return ['html' => $output, 'headings' => $headings];
    }
}
