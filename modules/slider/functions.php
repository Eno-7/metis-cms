<?php

function sliderData(array $options, array $design, string $lang): array
{
    $path = $design['directory'].'/slider.json';
    $raw = $options['slider.'.$design['id'].'.'.$lang] ?? (is_file($path) ? file_get_contents($path) : '{}');

    return json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
}

function slideImage(int $designId, string $image): string
{
    return ctype_digit($image) ? '?media='.$image : '?bundle='.$designId.'&file=images/'.rawurlencode($image);
}

function renderSlides(string $template, array $slides, int $designId, array $values): string
{
    $slides = array_values(array_filter($slides, static fn (array $slide): bool => $slide['active']));
    if (! $slides) {
        return '';
    }
    $template = str_replace('{{firstlabel}}', e($slides[0]['label']), $template);
    $template = preg_replace('~{{#multiple}}(.*?){{/multiple}}~s', count($slides) > 1 ? '$1' : '', $template);

    return preg_replace_callback('~{{#slides}}(.*?){{/slides}}~s', static function (array $match) use ($slides, $designId, $values): string {
        $output = '';
        foreach ($slides as $i => $slide) {
            $vars = [];
            foreach (['label', 'subtitle', 'alt', 'button', 'tone', 'description', 'eyebrow'] as $key) {
                $vars['{{'.$key.'}}'] = e($slide[$key]);
            }
            $link = e($slide['link']);
            if (preg_match('/^{{url:[a-z0-9-]+}}/', $link, $token)) {
                $link = ($values[$token[0]] ?? '#').preg_replace('/^&amp;/', '?', substr($link, strlen($token[0])));
            }
            $vars += ['{{index}}' => (string) $i, '{{heading}}' => $i ? 'h2' : 'h1', '{{current}}' => $i ? '' : 'is-current', '{{hidden}}' => $i ? 'hidden' : '', '{{selected}}' => $i ? '' : 'selected', '{{pressed}}' => $i ? 'false' : 'true', '{{priority}}' => $i ? '' : 'fetchpriority="high"', '{{position}}' => ['one', 'two', 'three'][$i] ?? 'one', '{{image}}' => e(slideImage($designId, $slide['image'])), '{{title}}' => nl2br(e($slide['title'])), '{{accent}}' => $slide['accent'] !== '' ? '<br><em>'.e($slide['accent']).'</em>' : '', '{{link}}' => $link];
            $piece = preg_replace('~{{#button}}(.*?){{/button}}~s', $slide['button'] !== '' && $slide['link'] !== '' ? '$1' : '', $match[1]);
            $output .= strtr($piece, $vars);
        }

        return $output;
    }, $template);
}
