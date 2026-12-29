<footer class="siteInfo">
<?= $navigation['footer']?>
<?php if (! empty($site['footerLogo'])) { ?><img src="?media=<?= (int) $site['footerLogo']?>" alt="<?= e($seo['name'])?>"><?php } ?>
<div><?= e($site['company'] ?? '')?></div>
<?= $contactHtml ?>
<div><?php foreach ($accounts as $account) {
    if ($account['active']) { ?><a target="_blank" rel="noopener noreferrer" href="<?= e($account['url'])?>"><?= e($account['platform'].($account['label'] !== '' ? ' · '.$account['label'] : ''))?></a> <?php }
    } ?></div>
<?php if (! empty($site['directions']) || ! empty($site['location'])) { ?><a href="<?= e(($site['directions'] ?? '') ?: 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($site['location']))?>" target="_blank" rel="noopener">Google Maps ↗ <?= e($site['location'] ?? '')?></a><?php } ?>
<?php if (! empty($site['embed'])) { ?><iframe loading="lazy" title="Google Maps" width="100%" height="320" src="<?= e($site['embed'])?>"></iframe><?php } ?>
<div><?= e($site['copyright'] ?? '')?></div>
</footer>
