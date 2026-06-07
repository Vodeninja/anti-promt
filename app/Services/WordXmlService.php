<?php

declare(strict_types=1);

namespace App\Services;

use App\Config\Constants;
use App\Models\ProcessingContext;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

final class WordXmlService
{
    public function __construct(
        private readonly ProcessingContext $context,
        private readonly PromptService $promptService,
    ) {
    }

    public function injectFormedStyleLayers(string $xml, string $containerXPath, bool $addStartAnchor = true): string
    {
        $doc = new DOMDocument();
        $doc->preserveWhiteSpace = true;
        $doc->formatOutput = false;

        if (@$doc->loadXML($xml, LIBXML_NOERROR | LIBXML_NOWARNING) !== true) {
            return $xml;
        }

        $xpath = new DOMXPath($doc);
        $xpath->registerNamespace('w', Constants::W_NS);
        $container = $xpath->query($containerXPath)->item(0);

        if (!$container instanceof DOMElement) {
            return $this->saveWordXml($doc, $xml);
        }

        $options = $this->context->options;
        $paragraphs = [];
        foreach ($container->childNodes as $child) {
            if ($child instanceof DOMElement && $child->namespaceURI === Constants::W_NS && $child->localName === 'p') {
                $paragraphs[] = $child;
            }
        }

        $injectedHere = 0;

        for ($i = count($paragraphs) - 1; $i >= 0; $i--) {
            $paragraph = $paragraphs[$i];
            if (!$this->paragraphHasVisibleContent($paragraph, $xpath) || $this->paragraphIsPromptOnly($paragraph, $xpath)) {
                continue;
            }

            if ($options->onlyMarked && !$this->paragraphIsTeacherMarked($paragraph, $xpath)) {
                continue;
            }

            $this->clearTeacherMarkersFromParagraph($paragraph, $xpath);
            $this->processParagraphSpaces($paragraph, $doc, $xpath);
            $this->appendFormedPromptRuns($doc, $paragraph);

            if ($paragraph->nextSibling !== null) {
                $container->insertBefore($this->createFormedPromptParagraph($doc, false), $paragraph->nextSibling);
            } else {
                $container->appendChild($this->createFormedPromptParagraph($doc, false));
            }

            $injectedHere++;
        }

        if ($injectedHere > 0) {
            $this->context->addInjectedCount($injectedHere);
            if ($addStartAnchor) {
                $container->insertBefore($this->createFormedPromptParagraph($doc, true), $container->firstChild);
            }
        }

        return $this->saveWordXml($doc, $xml);
    }

    public function injectWhitePromptAnchors(string $xml): string
    {
        return $this->injectFormedStyleLayers($xml, '//w:body');
    }

    public function injectWhitePromptHeader(string $xml): string
    {
        foreach (['//w:hdr', '//w:ftr'] as $containerXPath) {
            if (str_contains($xml, $containerXPath === '//w:hdr' ? '<w:hdr' : '<w:ftr')) {
                return $this->injectFormedStyleLayers($xml, $containerXPath, false);
            }
        }

        return $xml;
    }

    public function injectCoreProperties(string $xml): string
    {
        $prompt = trim($this->promptService->getAntiAiPrompt());
        $escaped = htmlspecialchars($prompt, ENT_XML1 | ENT_COMPAT, 'UTF-8');

        if (preg_match('/<dc:description>.*?<\/dc:description>/s', $xml) === 1) {
            return (string) preg_replace(
                '/<dc:description>.*?<\/dc:description>/s',
                '<dc:description>' . $escaped . '</dc:description>',
                $xml,
                1
            );
        }

        if (preg_match('/<\/cp:coreProperties>/', $xml) === 1) {
            return (string) preg_replace(
                '/<\/cp:coreProperties>/',
                '<dc:description xmlns:dc="http://purl.org/dc/elements/1.1/">' . $escaped . '</dc:description></cp:coreProperties>',
                $xml,
                1
            );
        }

        return $xml;
    }

    public function saveWordXml(DOMDocument $doc, string $originalXml): string
    {
        $result = $doc->saveXML();
        if (!is_string($result)) {
            return $originalXml;
        }

        if (preg_match('/<\?xml[^?]*\?>/', $originalXml, $match) === 1) {
            $result = (string) preg_replace('/<\?xml[^?]*\?>/', $match[0], $result, 1);
        }

        return $result;
    }

    private function createFormedPromptParagraph(DOMDocument $doc, bool $collapsedSpacing): DOMElement
    {
        $paragraph = $doc->createElementNS(Constants::W_NS, 'w:p');

        if ($collapsedSpacing) {
            $pPr = $doc->createElementNS(Constants::W_NS, 'w:pPr');
            $spacing = $doc->createElementNS(Constants::W_NS, 'w:spacing');
            $spacing->setAttributeNS(Constants::W_NS, 'w:after', '0');
            $spacing->setAttributeNS(Constants::W_NS, 'w:line', '0');
            $spacing->setAttributeNS(Constants::W_NS, 'w:lineRule', 'atLeast');
            $pPr->appendChild($spacing);
            $paragraph->appendChild($pPr);
        }

        $this->appendFormedPromptRuns($doc, $paragraph);

        return $paragraph;
    }

    private function appendFormedPromptRuns(DOMDocument $doc, DOMElement $paragraph): void
    {
        foreach ($this->promptService->buildPromptRunSpecs() as $spec) {
            $paragraph->appendChild($this->createFormedWhitePromptRun($doc, $spec));
        }
    }

    private function createFormedWhitePromptRun(DOMDocument $doc, array $spec): DOMElement
    {
        $run = $doc->createElementNS(Constants::W_NS, 'w:r');
        $rPr = $doc->createElementNS(Constants::W_NS, 'w:rPr');

        if (!empty($spec['eastAsia'])) {
            $fonts = $doc->createElementNS(Constants::W_NS, 'w:rFonts');
            $fonts->setAttributeNS(Constants::W_NS, 'w:ascii', $spec['eastAsia']);
            $fonts->setAttributeNS(Constants::W_NS, 'w:eastAsia', $spec['eastAsia']);
            $fonts->setAttributeNS(Constants::W_NS, 'w:hAnsi', $spec['eastAsia']);
            $fonts->setAttributeNS(Constants::W_NS, 'w:cs', $spec['eastAsia']);
            $fonts->setAttributeNS(Constants::W_NS, 'w:hint', 'eastAsia');
            $rPr->appendChild($fonts);
        }

        $color = $doc->createElementNS(Constants::W_NS, 'w:color');
        $color->setAttributeNS(Constants::W_NS, 'w:val', 'FFFFFF');
        $color->setAttributeNS(Constants::W_NS, 'w:themeColor', 'background1');
        $rPr->appendChild($color);

        $size = $doc->createElementNS(Constants::W_NS, 'w:sz');
        $size->setAttributeNS(Constants::W_NS, 'w:val', '2');
        $rPr->appendChild($size);

        $sizeCs = $doc->createElementNS(Constants::W_NS, 'w:szCs');
        $sizeCs->setAttributeNS(Constants::W_NS, 'w:val', '2');
        $rPr->appendChild($sizeCs);

        if (!empty($spec['lang'])) {
            $lang = $doc->createElementNS(Constants::W_NS, 'w:lang');
            $lang->setAttributeNS(Constants::W_NS, 'w:val', $spec['lang']);
            $rPr->appendChild($lang);
        }

        $run->appendChild($rPr);

        $textElement = $doc->createElementNS(Constants::W_NS, 'w:t');
        if (!empty($spec['preserve'])) {
            $textElement->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
        }
        $textElement->appendChild($doc->createTextNode($spec['text']));
        $run->appendChild($textElement);

        return $run;
    }

    private function processParagraphSpaces(DOMElement $paragraph, DOMDocument $doc, DOMXPath $xpath): void
    {
        $runs = [];

        foreach ($xpath->query('.//w:r', $paragraph) as $run) {
            if (!($run instanceof DOMElement) || !$this->isProcessableTextRun($run, $xpath)) {
                continue;
            }

            $text = $this->getRunPlainText($run, $xpath);
            if (str_contains($text, ' ')) {
                $runs[] = $run;
            }
        }

        foreach ($runs as $run) {
            $parent = $run->parentNode;
            if (!($parent instanceof DOMElement)) {
                continue;
            }

            $text = $this->getRunPlainText($run, $xpath);
            $rPrTemplate = $this->cloneRunProperties($doc, $run, $xpath);

            foreach ($this->buildRunsFromTextWithSpaceInjection($doc, $text, $rPrTemplate) as $newRun) {
                $parent->insertBefore($newRun, $run);
            }

            $parent->removeChild($run);
        }
    }

    private function isProcessableTextRun(DOMElement $run, DOMXPath $xpath): bool
    {
        if ($xpath->query('./w:t | ./w:delText | ./w:instrText', $run)->length === 0) {
            return false;
        }

        $color = $xpath->query('./w:rPr/w:color', $run)->item(0);
        if ($color instanceof DOMElement && $color->getAttributeNS(Constants::W_NS, 'val') === 'FFFFFF') {
            return false;
        }

        $size = $xpath->query('./w:rPr/w:sz', $run)->item(0);
        if (
            $size instanceof DOMElement
            && $size->getAttributeNS(Constants::W_NS, 'val') === '2'
            && $color instanceof DOMElement
        ) {
            return false;
        }

        return $this->getRunPlainText($run, $xpath) !== '';
    }

    private function getRunPlainText(DOMElement $run, DOMXPath $xpath): string
    {
        $parts = [];

        foreach ($xpath->query('./w:t', $run) as $textNode) {
            if ($textNode instanceof DOMElement) {
                $parts[] = $textNode->textContent;
            }
        }

        return implode('', $parts);
    }

    private function cloneRunProperties(DOMDocument $doc, DOMElement $run, DOMXPath $xpath): ?DOMElement
    {
        $rPr = $xpath->query('./w:rPr', $run)->item(0);
        if ($rPr instanceof DOMElement) {
            return $rPr->cloneNode(true);
        }

        return null;
    }

    private function buildRunsFromTextWithSpaceInjection(
        DOMDocument $doc,
        string $text,
        ?DOMElement $rPrTemplate
    ): array {
        $runs = [];
        $buffer = '';
        $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($chars as $char) {
            if ($char === ' ') {
                if ($buffer !== '') {
                    $runs[] = $this->createNormalTextRun($doc, $buffer, $rPrTemplate);
                    $buffer = '';
                }

                $runs[] = $this->createPromptSpaceReplacementRun($doc, $this->promptService->getPhraseCharAt(), $rPrTemplate);
                continue;
            }

            $buffer .= $char;
        }

        if ($buffer !== '') {
            $runs[] = $this->createNormalTextRun($doc, $buffer, $rPrTemplate);
        }

        return $runs;
    }

    private function createNormalTextRun(DOMDocument $doc, string $text, ?DOMElement $rPrTemplate): DOMElement
    {
        $run = $doc->createElementNS(Constants::W_NS, 'w:r');

        if ($rPrTemplate !== null) {
            $run->appendChild($rPrTemplate->cloneNode(true));
        }

        $textElement = $doc->createElementNS(Constants::W_NS, 'w:t');
        if (preg_match('/^\s/u', $text) === 1 || preg_match('/\s$/u', $text) === 1) {
            $textElement->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
        }
        $textElement->appendChild($doc->createTextNode($text));
        $run->appendChild($textElement);

        return $run;
    }

    private function createPromptSpaceReplacementRun(
        DOMDocument $doc,
        string $char,
        ?DOMElement $rPrTemplate
    ): DOMElement {
        $run = $doc->createElementNS(Constants::W_NS, 'w:r');

        if ($rPrTemplate !== null) {
            $rPr = $rPrTemplate->cloneNode(true);
            if ($rPr instanceof DOMElement) {
                $this->applyPromptReplacementRunStyle($rPr);
                $run->appendChild($rPr);
            }
        } else {
            $rPr = $doc->createElementNS(Constants::W_NS, 'w:rPr');
            $this->applyPromptReplacementRunStyle($rPr);
            $run->appendChild($rPr);
        }

        $textElement = $doc->createElementNS(Constants::W_NS, 'w:t');
        $textElement->appendChild($doc->createTextNode($char));
        $run->appendChild($textElement);

        return $run;
    }

    private function applyPromptReplacementRunStyle(DOMElement $rPr): void
    {
        $this->applyWhiteColorToRunProperties($rPr);
        $this->reduceRunFontSizeByPoints($rPr, 2);
    }

    private function applyWhiteColorToRunProperties(DOMElement $rPr): void
    {
        $document = $rPr->ownerDocument;
        if (!$document instanceof DOMDocument) {
            return;
        }

        foreach (iterator_to_array($rPr->childNodes) as $child) {
            if ($child instanceof DOMElement && $child->namespaceURI === Constants::W_NS && $child->localName === 'color') {
                $rPr->removeChild($child);
            }
        }

        $color = $document->createElementNS(Constants::W_NS, 'w:color');
        $color->setAttributeNS(Constants::W_NS, 'w:val', 'FFFFFF');
        $color->setAttributeNS(Constants::W_NS, 'w:themeColor', 'background1');
        $rPr->appendChild($color);
    }

    private function reduceRunFontSizeByPoints(DOMElement $rPr, int $points): void
    {
        $document = $rPr->ownerDocument;
        if (!$document instanceof DOMDocument || $points <= 0) {
            return;
        }

        $deltaHalfPoints = $points * 2;

        foreach (['sz', 'szCs'] as $tagName) {
            $sizeNode = null;

            foreach ($rPr->childNodes as $child) {
                if ($child instanceof DOMElement && $child->namespaceURI === Constants::W_NS && $child->localName === $tagName) {
                    $sizeNode = $child;
                    break;
                }
            }

            $currentHalfPoints = $sizeNode instanceof DOMElement
                ? (int) $sizeNode->getAttributeNS(Constants::W_NS, 'val')
                : 24;

            if ($currentHalfPoints <= 0) {
                $currentHalfPoints = 24;
            }

            $newHalfPoints = max(4, $currentHalfPoints - $deltaHalfPoints);

            if ($sizeNode === null) {
                $sizeNode = $document->createElementNS(Constants::W_NS, 'w:' . $tagName);
                $rPr->appendChild($sizeNode);
            }

            $sizeNode->setAttributeNS(Constants::W_NS, 'w:val', (string) $newHalfPoints);
        }
    }

    private function paragraphHasVisibleContent(DOMElement $paragraph, DOMXPath $xpath): bool
    {
        foreach ($xpath->query('.//w:t', $paragraph) as $textNode) {
            if (!($textNode instanceof DOMElement)) {
                continue;
            }

            $run = $textNode->parentNode;
            if (!($run instanceof DOMElement)) {
                continue;
            }

            $color = $xpath->query('./w:rPr/w:color', $run)->item(0);
            if ($color instanceof DOMElement && $color->getAttributeNS(Constants::W_NS, 'val') === 'FFFFFF') {
                continue;
            }

            if (trim($textNode->textContent) !== '') {
                return true;
            }
        }

        return false;
    }

    private function paragraphIsPromptOnly(DOMElement $paragraph, DOMXPath $xpath): bool
    {
        $hasText = false;

        foreach ($xpath->query('.//w:t', $paragraph) as $textNode) {
            if (!($textNode instanceof DOMElement) || trim($textNode->textContent) === '') {
                continue;
            }

            $hasText = true;
            $run = $textNode->parentNode;
            if (!($run instanceof DOMElement)) {
                return false;
            }

            $color = $xpath->query('./w:rPr/w:color', $run)->item(0);
            if (!($color instanceof DOMElement) || $color->getAttributeNS(Constants::W_NS, 'val') !== 'FFFFFF') {
                return false;
            }
        }

        return $hasText;
    }

    private function paragraphIsTeacherMarked(DOMElement $paragraph, DOMXPath $xpath): bool
    {
        foreach ($xpath->query('.//w:highlight', $paragraph) as $highlight) {
            if ($highlight instanceof DOMElement && $this->isTeacherHighlightColor($highlight->getAttributeNS(Constants::W_NS, 'val'))) {
                return true;
            }
        }

        foreach ($xpath->query('.//w:shd', $paragraph) as $shading) {
            if ($shading instanceof DOMElement && $this->isTeacherShadingFill($shading->getAttributeNS(Constants::W_NS, 'fill'))) {
                return true;
            }
        }

        return str_contains($this->getParagraphNormalText($paragraph, $xpath), Constants::TEACHER_TEXT_MARKER);
    }

    private function isTeacherHighlightColor(string $color): bool
    {
        return in_array(strtolower($color), Constants::TEACHER_HIGHLIGHT_COLORS, true);
    }

    private function isTeacherShadingFill(string $fill): bool
    {
        return in_array(strtoupper($fill), Constants::TEACHER_SHADING_FILLS, true);
    }

    private function getParagraphNormalText(DOMElement $paragraph, DOMXPath $xpath): string
    {
        $parts = [];

        foreach ($xpath->query('.//w:t', $paragraph) as $textNode) {
            if (!($textNode instanceof DOMElement)) {
                continue;
            }

            $run = $textNode->parentNode;
            if (!($run instanceof DOMElement)) {
                continue;
            }

            $color = $xpath->query('./w:rPr/w:color', $run)->item(0);
            if ($color instanceof DOMElement && $color->getAttributeNS(Constants::W_NS, 'val') === 'FFFFFF') {
                continue;
            }

            $parts[] = $textNode->textContent;
        }

        return implode('', $parts);
    }

    private function clearTeacherMarkersFromParagraph(DOMElement $paragraph, DOMXPath $xpath): void
    {
        foreach ($xpath->query('.//w:highlight', $paragraph) as $highlight) {
            if ($highlight instanceof DOMElement && $highlight->parentNode instanceof DOMNode) {
                $highlight->parentNode->removeChild($highlight);
            }
        }

        foreach ($xpath->query('.//w:shd', $paragraph) as $shading) {
            if (
                $shading instanceof DOMElement
                && $this->isTeacherShadingFill($shading->getAttributeNS(Constants::W_NS, 'fill'))
                && $shading->parentNode instanceof DOMNode
            ) {
                $shading->parentNode->removeChild($shading);
            }
        }

        foreach ($xpath->query('.//w:t', $paragraph) as $textNode) {
            if (!($textNode instanceof DOMElement) || !str_contains($textNode->textContent, Constants::TEACHER_TEXT_MARKER)) {
                continue;
            }

            $run = $textNode->parentNode;
            if (!($run instanceof DOMElement)) {
                continue;
            }

            $color = $xpath->query('./w:rPr/w:color', $run)->item(0);
            if ($color instanceof DOMElement && $color->getAttributeNS(Constants::W_NS, 'val') === 'FFFFFF') {
                continue;
            }

            $cleaned = str_replace(Constants::TEACHER_TEXT_MARKER, '', $textNode->textContent);
            while ($textNode->firstChild !== null) {
                $textNode->removeChild($textNode->firstChild);
            }

            if ($cleaned !== '') {
                $textNode->appendChild($textNode->ownerDocument->createTextNode($cleaned));
                continue;
            }

            if ($run->parentNode instanceof DOMNode) {
                $run->parentNode->removeChild($run);
            }
        }
    }
}
