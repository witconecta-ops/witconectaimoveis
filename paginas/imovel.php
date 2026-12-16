<?php
$i = imovel_por_slug((string)($_GET['slug'] ?? ''));
if (!$i) { fwrite(STDERR, "imóvel não encontrado\n"); exit(1); }

$titulo = titulo_imovel($i);
$link = url_absoluta('imovel/' . $i['slug'] . '/');
$fotos = $i['fotos'];
// Vídeo: arquivo próprio em /videos/ (mp4) ou link do YouTube
$video_arquivo = preg_match('~^/?videos/[\\w.-]+\\.(mp4|webm)$~i', $i['video']) ? '/' . ltrim($i['video'], '/') : '';
$video_yt = !$video_arquivo && $i['video'] && preg_match('~(?:youtu\\.be/|v=|shorts/|embed/)([\\w-]{11})~', $i['video'], $yt) ? $yt[1] : '';
$em_predio = in_array($i['tipo'], ['Apartamento', 'Cobertura', 'Sala comercial'], true);
$area_c = (float)$i['area_construida']; $area_t = (float)$i['area_total'];
$fmt_area = function ($v) { return rtrim(rtrim(number_format((float)$v, 2, ',', '.'), '0'), ','); };
$fechado = in_array($i['status'], ['vendido', 'alugado'], true);
$msg_whats = 'Olá! Tenho interesse no imóvel ' . $i['codigo'] . ' (' . $titulo . '). ' . $link;
$partes_local = $i['mostrar_endereco'] && $i['endereco'] ? [$i['endereco'], $i['bairro']] : [$i['condominio'], $i['bairro']];
$local = implode(', ', array_filter(array_merge($partes_local, [$i['cidade'] . ' - ' . cfg('uf')]), 'strlen'));

// Dados estruturados (schema.org) para o Google entender o anúncio
$residencia = in_array($i['tipo'], ['Apartamento', 'Cobertura'], true) ? 'Apartment' : (preg_match('/^Casa/u', $i['tipo']) ? 'SingleFamilyResidence' : 'Place');
$ld = [
  '@context' => 'https://schema.org', '@type' => 'RealEstateListing',
  'name' => $titulo, 'url' => $link, 'description' => resumo($i['descricao'], 500),
  'datePosted' => substr($i['criado'], 0, 10), 'image' => array_map(function ($f) { return url_absoluta($f['src']); }, array_slice($fotos, 0, 8)),
  'about' => array_filter([
    '@type' => $residencia,
    'numberOfRooms' => (int)$i['quartos'] ?: null, 'numberOfBedrooms' => (int)$i['quartos'] ?: null, 'numberOfBathroomsTotal' => (int)$i['banheiros'] ?: null,
    'floorSize' => ($area_c ?: $area_t) ? ['@type' => 'QuantitativeValue', 'value' => ($area_c ?: $area_t), 'unitCode' => 'MTK'] : null,
    'address' => ['@type' => 'PostalAddress', 'addressLocality' => $i['cidade'], 'addressRegion' => cfg('uf'), 'addressCountry' => 'BR', 'streetAddress' => $i['bairro']],
  ]),
];
if ($i['mostrar_preco'] && (float)$i['preco'] > 0 && !$fechado) {
  $ld['offers'] = ['@type' => 'Offer', 'price' => (float)$i['preco'], 'priceCurrency' => 'BRL', 'availability' => 'https://schema.org/InStock',
    'businessFunction' => $i['finalidade'] === 'aluguel' ? 'http://purl.org/goodrelations/v1#LeaseOut' : 'http://purl.org/goodrelations/v1#Sell'];
}

$desc_seo = $titulo . '. ' . ($i['mostrar_preco'] && $i['preco'] > 0 ? moeda_curta($i['preco']) . '. ' : '') . resumo($i['descricao'], 110);
topo([
  'titulo' => $titulo . ' - ' . $i['codigo'],
  'descricao' => resumo($desc_seo, 158),
  'canonical' => $link,
  'imagem' => $fotos ? url_absoluta($fotos[0]['src']) : null,
  'og_tipo' => 'article',
  'pagina' => $i['finalidade'] === 'aluguel' ? 'aluguel' : 'venda',
  'robots' => $i['status'] === 'ativo' || $fechado ? 'index, follow' : 'noindex, nofollow',
  'jsonld' => [$ld],
]);
migalhas(array_filter([
  'Início' => '',
  ($i['finalidade'] === 'aluguel' ? 'Alugar' : 'Comprar') => 'imoveis/' . $i['finalidade'] . '/',
  $i['tipo'] => 'imoveis/' . $i['finalidade'] . '/' . slugify($i['tipo']) . '/',
  $i['codigo'] => null,
], function ($v) { return $v !== false; }));
?>
<article class="imovel">
  <div class="wrap">
    <header class="imovel-cabecalho">
      <div>
        <p class="sobretitulo"><?= e($i['tipo']) ?> · <?= e(rotulo_finalidade($i['finalidade'])) ?> · Cód. <?= e($i['codigo']) ?></p>
        <h1><?= e($titulo) ?></h1>
        <p class="imovel-local"><?= e(($i['condominio'] ? $i['condominio'] . ' · ' : '') . $i['bairro'] . ($i['bairro'] ? ', ' : '') . $i['cidade'] . '-' . cfg('uf')) ?></p>
      </div>
      <div class="compartilhar">
        <a href="https://wa.me/?text=<?= rawurlencode($titulo . ' ' . $link) ?>" target="_blank" rel="noopener">Compartilhar</a>
        <button type="button" data-copiar="<?= e($link) ?>">Copiar link</button>
      </div>
    </header>

    <?php if ($fotos): ?>
    <div class="galeria galeria-<?= min(5, count($fotos)) ?>" data-galeria>
      <?php foreach (array_slice($fotos, 0, 5) as $n => $f): ?>
        <a href="<?= e(url_foto($i, $f)) ?>" data-indice="<?= $n ?>"<?= $n === 0 ? ' class="galeria-principal"' : '' ?>>
          <img src="<?= e(url_foto($i, $f, $n > 0)) ?>" alt="<?= e($f['legenda'] ?: alt_foto($i, $n + 1)) ?>" <?= $n === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
          <?php if ($n === 4 && count($fotos) > 5): ?><span class="galeria-mais">+<?= count($fotos) - 5 ?> fotos</span><?php endif; ?>
        </a>
      <?php endforeach; ?>
      <?php if ($video_arquivo || $video_yt): ?><button type="button" class="galeria-video" onclick="document.getElementById('video').scrollIntoView({behavior:'smooth'})">&#9654; Ver vídeo</button><?php endif; ?>
      <?php if ($fechado): ?><span class="selo selo-fechado selo-grande"><?= e(rotulo_status($i['status'])) ?></span><?php endif; ?>
    </div>
    <script type="application/json" id="fotos-json"><?= json_encode(array_map(function ($f, $n) use ($i) { return ['src' => url_foto($i, $f), 'alt' => $f['legenda'] ?: alt_foto($i, $n + 1)]; }, $fotos, array_keys($fotos)), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
    <?php else: ?><div class="galeria-vazia">Fotos em breve. Peça mais informações pelo WhatsApp.</div><?php endif; ?>

    <div class="imovel-layout">
      <div class="imovel-principal">
        <ul class="specs">
          <?php if ($area_c > 0): ?><li><b><?= $fmt_area($area_c) ?> m²</b><span><?= $em_predio ? 'Área privativa' : 'Área construída' ?></span></li><?php endif; ?>
          <?php if ($area_t > 0): ?><li><b><?= $fmt_area($area_t) ?> m²</b><span><?= ($area_c > 0 && !$em_predio) ? 'Área do terreno' : 'Área total' ?></span></li><?php endif; ?>
          <?php if ($i['quartos'] > 0): ?><li><b><?= (int)$i['quartos'] ?></b><span><?= plural($i['quartos'], 'Quarto', 'Quartos') ?></span></li><?php endif; ?>
          <?php if ($i['suites'] > 0): ?><li><b><?= (int)$i['suites'] ?></b><span><?= plural($i['suites'], 'Suíte', 'Suítes') ?></span></li><?php endif; ?>
          <?php if ($i['banheiros'] > 0): ?><li><b><?= (int)$i['banheiros'] ?></b><span><?= plural($i['banheiros'], 'Banheiro', 'Banheiros') ?></span></li><?php endif; ?>
          <?php if ($i['vagas'] > 0): ?><li><b><?= (int)$i['vagas'] ?></b><span><?= plural($i['vagas'], 'Vaga', 'Vagas') ?></span></li><?php endif; ?>
        </ul>

        <?php if (trim($i['descricao']) !== ''): ?>
        <section class="bloco"><h2>Sobre o imóvel</h2><div class="texto"><?= paragrafos($i['descricao']) ?></div></section>
        <?php endif; ?>

        <?php if ($i['caracteristicas']): ?>
        <section class="bloco"><h2>Características</h2>
          <ul class="caracteristicas"><?php foreach ($i['caracteristicas'] as $c): ?><li><?= e($c) ?></li><?php endforeach; ?></ul>
        </section>
        <?php endif; ?>

        <?php if ($video_arquivo): ?>
        <section class="bloco" id="video"><h2>Vídeo</h2>
          <div class="video"><video src="<?= e(url(ltrim($video_arquivo, '/'))) ?>" controls preload="metadata" playsinline<?= $fotos ? ' poster="' . e(url_foto($i, $fotos[0])) . '"' : '' ?>></video></div>
        </section>
        <?php elseif ($video_yt): ?>
        <section class="bloco" id="video"><h2>Vídeo</h2>
          <div class="video"><iframe src="https://www.youtube-nocookie.com/embed/<?= e($video_yt) ?>" title="Vídeo do imóvel" loading="lazy" allowfullscreen></iframe></div>
        </section>
        <?php endif; ?>

        <section class="bloco"><h2>Localização</h2>
          <p class="imovel-local"><?= e($local) ?><?= !$i['mostrar_endereco'] ? ' (localização aproximada)' : '' ?></p>
          <div class="mapa"><iframe src="https://maps.google.com/maps?q=<?= rawurlencode($i['mostrar_endereco'] && $i['endereco'] ? $local : implode(', ', array_filter([$i['bairro'] ?: $i['condominio'], $i['cidade'] . ' - ' . cfg('uf')], 'strlen'))) ?>&z=<?= $i['mostrar_endereco'] ? 16 : 14 ?>&output=embed" title="Mapa da região do imóvel" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe></div>
        </section>
      </div>

      <aside class="imovel-lateral">
        <div class="caixa-preco" id="contato">
          <p class="caixa-rotulo"><?= $i['finalidade'] === 'aluguel' ? 'Aluguel' : 'Valor de venda' ?></p>
          <p class="caixa-valor"><?= $fechado ? e(rotulo_status($i['status'])) : e($i['mostrar_preco'] ? moeda_curta($i['preco']) : 'Consulte') ?><?= !$fechado && $i['finalidade'] === 'aluguel' && $i['mostrar_preco'] && $i['preco'] > 0 ? '<small>/mês</small>' : '' ?></p>
          <?php if ($i['condominio_valor'] > 0 || $i['iptu'] > 0): ?>
          <dl class="caixa-taxas">
            <?php if ($i['condominio_valor'] > 0): ?><div><dt>Condomínio</dt><dd><?= e(moeda_curta($i['condominio_valor'])) ?>/mês</dd></div><?php endif; ?>
            <?php if ($i['iptu'] > 0): ?><div><dt>IPTU</dt><dd><?= e(moeda_curta($i['iptu'])) ?>/ano</dd></div><?php endif; ?>
          </dl>
          <?php endif; ?>
          <a class="botao botao-whats" href="<?= e(whatsapp_link($msg_whats)) ?>" target="_blank" rel="noopener">Quero saber mais pelo WhatsApp</a>
          <a class="botao botao-contorno" href="<?= e(whatsapp_link('Olá! Gostaria de agendar uma visita ao imóvel ' . $i['codigo'] . '. ' . $link)) ?>" target="_blank" rel="noopener">Agendar visita</a>

          <p class="caixa-rotulo caixa-ou">Ou escreva sua mensagem</p>
          <?php form_whats('Interesse no imóvel ' . $i['codigo'] . ' - ' . $link, '', 'Olá! Tenho interesse no imóvel ' . $i['codigo'] . '.', 'form-caixa'); ?>
          <p class="caixa-corretor"><?= e(cfg('corretor')) ?> · <?= e(cfg('creci')) ?></p>
        </div>
      </aside>
    </div>

    <?php
    $similares = array_values(array_filter(imoveis_ativos(), function ($x) use ($i) {
      return $x['id'] !== $i['id'] && $x['finalidade'] === $i['finalidade'] && ($x['tipo'] === $i['tipo'] || ($i['bairro'] && $x['bairro'] === $i['bairro']));
    }));
    usort($similares, function ($a, $b) use ($i) { return abs((float)$a['preco'] - (float)$i['preco']) <=> abs((float)$b['preco'] - (float)$i['preco']); });
    if ($similares): ?>
    <section class="secao-similares">
      <h2>Imóveis parecidos</h2>
      <?php grade_imoveis(array_slice($similares, 0, 3)); ?>
    </section>
    <?php endif; ?>
  </div>
</article>
<div class="lightbox" hidden aria-modal="true" role="dialog" aria-label="Fotos do imóvel">
  <button class="lb-fechar" aria-label="Fechar">×</button>
  <button class="lb-ant" aria-label="Foto anterior">‹</button>
  <figure><img alt=""><figcaption></figcaption></figure>
  <button class="lb-prox" aria-label="Próxima foto">›</button>
</div>
<?php rodape();
